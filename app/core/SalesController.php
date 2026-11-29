<?php

abstract class SalesController extends Controller
{
    protected string $route;
    protected string $title;
    protected string $singular;
    protected string $modelClass;
    protected string $dateField;
    protected string $dueField;
    protected string $histType;
    protected int $defaultDays = 30;
    /** value => label */
    protected array $statuses = [];
    /** Filtre de liste => statuts regroupés (ex. impayée = envoyée, partielle ou impayée). */
    protected array $filterGroups = [];
    protected array $filterLabels = [];
    /** Statut appliqué après un envoi par email depuis le brouillon. */
    protected string $sentStatus = 'brouillon';
    /** Filtres de liste supplémentaires : clé => [libellé, condition SQL]. */
    protected array $extraFilters = [];
    /** statuses selectable by hand */
    protected array $manualStatuses = [];

    protected function model(): SalesDoc
    {
        return new $this->modelClass();
    }

    protected function vars(): array
    {
        return [
            'route' => $this->route, 'title' => $this->title, 'singular' => $this->singular,
            'statuses' => $this->statuses, 'filterLabels' => $this->filterLabels, 'extraFilters' => $this->extraFilters, 'manualStatuses' => $this->manualStatuses,
            'dateField' => $this->dateField, 'dueField' => $this->dueField,
        ];
    }

    protected function editBlockedReason(array $doc): ?string
    {
        return null;
    }

    public function indexAction(): void
    {
        $where = [];
        $params = [];
        if (($q = trim((string) $this->get('q', ''))) !== '') {
            $where[] = "(t.numero LIKE ? OR c.societe LIKE ? OR c.nom LIKE ? OR c.prenom LIKE ?)";
            array_push($params, ...array_fill(0, 4, "%$q%"));
        }
        $status = (string) $this->get('statut', '');
        if ($status !== '' && isset($this->statuses[$status])) {
            $group = $this->filterGroups[$status] ?? [$status];
            $where[] = 't.statut IN (' . implode(',', array_fill(0, count($group), '?')) . ')';
            array_push($params, ...$group);
        }
        if (isset($this->extraFilters[$status])) {
            $where[] = $this->extraFilters[$status][1];
        }
        if ($cid = (int) $this->get('client_id')) {
            $where[] = 't.client_id = ?';
            $params[] = $cid;
        }
        $res = $this->model()->paginate(implode(' AND ', $where), $params, $this->page());
        $this->render('sales/index', $this->vars() + ['res' => $res, 'q' => $q ?? '']);
    }

    public function showAction(): void
    {
        $doc = $this->found($this->model()->find((int) $this->get('id')));
        $this->render('sales/show', $this->vars() + $this->showData($doc));
    }

    protected function showData(array $doc): array
    {
        return [
            'doc' => $doc, 'lines' => $this->model()->lines($doc['id']),
            'client' => (new Client())->find($doc['client_id'], true),
            'history' => Database::all('SELECT h.*, CONCAT_WS(" ", u.prenom, u.nom) AS user_label FROM historique_statuts h LEFT JOIN users u ON u.id = h.user_id WHERE h.type_objet = ? AND h.objet_id = ? ORDER BY h.id DESC', [$this->histType, $doc['id']]),
        ];
    }

    public function printAction(): void
    {
        $doc = $this->found($this->model()->find((int) $this->get('id')));
        $this->render('sales/print', $this->vars() + $this->showData($doc), 'print');
    }

    public function sendAction(): void
    {
        $doc = $this->found($this->model()->find((int) ($this->isPost() ? $this->post('id') : $this->get('id'))));
        $data = $this->vars() + $this->showData($doc);
        $isF = $this->route === 'factures';
        $label = $isF ? 'Facture' : 'Devis';
        $form = [
            'to' => (string) ($data['client']['email'] ?? ''),
            'subject' => "$label {$doc['numero']} – " . setting('societe_nom'),
            'message' => "Bonjour,\n\nVeuillez trouver en pièce jointe " . ($isF ? 'la facture' : 'le devis') . " {$doc['numero']}"
                . ($isF && $doc['date_echeance'] ? ', à régler avant le ' . dfr($doc['date_echeance']) : '')
                . ".\n\nN'hésitez pas à me contacter pour toute question.\n\nCordialement,\n" . setting('societe_nom'),
        ];
        $template = DocumentTemplate::decode($doc['template_snapshot'] ?? null);
        if ($template) {
            if ($template['sujet'] !== '') {
                $form['subject'] = DocumentTemplate::text($template['sujet'], $doc, $data['client']);
            }
            if ($template['message'] !== '') {
                $form['message'] = DocumentTemplate::text($template['message'], $doc, $data['client']);
            }
        }
        $canMark = $doc['statut'] === 'brouillon' && $this->sentStatus !== 'brouillon';
        if ($this->isPost()) {
            $form = ['to' => trim((string) $this->post('to')), 'subject' => trim((string) $this->post('subject')), 'message' => trim((string) $this->post('message'))];
            $to = array_values(array_filter(array_map('trim', preg_split('/[,;]/', $form['to']))));
            $invalid = array_filter($to, fn($a) => !filter_var($a, FILTER_VALIDATE_EMAIL));
            if (!$to || $invalid) {
                flash('danger', 'Adresse email invalide : ' . ($invalid ? implode(', ', $invalid) : 'aucun destinataire.'));
            } elseif ($form['subject'] === '') {
                flash('danger', 'L\'objet est obligatoire.');
            } elseif (!Mailer::configured()) {
                flash('danger', 'L\'envoi d\'emails n\'est pas configuré.');
            } else {
                ob_start();
                extract($data + ['message' => $form['message']], EXTR_SKIP);
                require ROOT . '/app/views/sales/mail.php';
                $html = ob_get_clean();
                try {
                    $pdf = PdfService::salesDocument($data);
                } catch (Exception $e) {
                    error_log('Génération PDF : ' . $e->getMessage());
                    flash('danger', 'Impossible de générer le PDF : ' . $e->getMessage());
                    $this->render('sales/send', $data + ['form' => $form, 'mailReady' => true, 'canMark' => $canMark, 'sentStatus' => $this->sentStatus]);
                    return;
                }
                $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $doc['numero']) . '.pdf';
                try {
                    Mailer::send($to, $form['subject'], $html, [[$pdf, $filename]], setting('societe_email'));
                } catch (Exception $e) {
                    flash('danger', 'Échec de l\'envoi : ' . $e->getMessage());
                    $this->render('sales/send', $data + ['form' => $form, 'mailReady' => true, 'canMark' => $canMark, 'sentStatus' => $this->sentStatus]);
                    return;
                }
                $note = 'Envoyé par email à ' . implode(', ', $to);
                Logger::log($this->route, 'email', "{$doc['numero']} → " . implode(', ', $to));
                if ($canMark && $this->post('mark')) {
                    $this->model()->update($doc['id'], ['statut' => $this->sentStatus]);
                    Logger::status($this->histType, $doc['id'], $doc['statut'], $this->sentStatus, $note);
                    $this->afterStatus($doc['id']);
                } else {
                    Logger::status($this->histType, $doc['id'], $doc['statut'], $doc['statut'], $note);
                }
                flash('success', $label . ' envoyé' . ($isF ? 'e' : '') . ' par email.');
                $this->redirect($this->route . '/show', ['id' => $doc['id']]);
            }
        }
        $this->render('sales/send', $data + ['form' => $form, 'mailReady' => Mailer::configured(), 'canMark' => $canMark, 'sentStatus' => $this->sentStatus]);
    }

    public function createAction(): void
    {
        $this->form(null);
    }

    public function editAction(): void
    {
        $id = (int) $this->get('id');
        $doc = $this->found($this->model()->find($id));
        if ($msg = $this->editBlockedReason($doc)) {
            flash('warning', $msg);
            $this->redirect($this->route . '/show', ['id' => $id]);
        }
        $this->form($id);
    }

    protected function form(?int $id): void
    {
        $model = $this->model();
        $doc = $id ? $model->find($id) : [
            'client_id' => (int) $this->get('client_id') ?: '', $this->dateField => date('Y-m-d'),
            $this->dueField => date('Y-m-d', strtotime("+{$this->defaultDays} days")), 'statut' => 'brouillon', 'type_operation' => 'national',
        ];
        $lines = $id ? $model->lines($id) : [];
        $errors = [];

        if ($this->isPost()) {
            [$head, $lines] = $this->collect($errors);
            $selection = (string) $this->post('template_choice', $id ? 'keep' : '');
            if ($selection !== 'keep' || !$id) {
                try {
                    $head['template_snapshot'] = DocumentTemplate::selected($selection, $this->route);
                } catch (InvalidArgumentException $e) {
                    $errors[] = $e->getMessage();
                }
            }
            if (!$errors) {
                $isNew = !$id;
                $id = $model->saveWithLines($id, $head, $lines);
                Logger::log($this->route, $isNew ? 'création' : 'modification', "#$id");
                if ($isNew) {
                    Logger::status($this->histType, $id, null, $head['statut'] ?? 'brouillon', 'Création');
                }
                $this->afterSave($id);
                flash('success', 'Document enregistré.');
                $this->redirect($this->route . '/show', ['id' => $id]);
            }
            $doc = array_merge($doc ?: [], $_POST);
        }
        $products = (new Product())->all('t.actif = 1', [], 't.nom');
        $this->render('sales/form', $this->vars() + [
            'doc' => $doc, 'id' => $id, 'lines' => $lines, 'errors' => $errors,
            'clients' => (new Client())->choices(), 'products' => $products,
            'templates' => DocumentTemplate::choices($this->route),
        ]);
    }

    protected function afterSave(int $id): void
    {
    }

    protected function collect(array &$errors): array
    {
        $clientId = (int) $this->post('client_id');
        if (!$clientId || !(new Client())->find($clientId)) {
            $errors[] = 'Veuillez choisir un client.';
        }
        $date = (string) $this->post($this->dateField);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $errors[] = 'Date invalide.';
        }
        $due = (string) $this->post($this->dueField);
        if ($due !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
            $errors[] = 'Date de validité/échéance invalide.';
        }
        $statut = (string) $this->post('statut', 'brouillon');
        if (!in_array($statut, $this->manualStatuses, true)) {
            $statut = 'brouillon';
        }
        $lines = [];
        foreach ((array) $this->post('lines', []) as $l) {
            $desc = trim((string) ($l['description'] ?? ''));
            if ($desc === '') {
                continue;
            }
            $qty = (float) str_replace(',', '.', (string) ($l['quantite'] ?? 0));
            $pu = (float) str_replace(',', '.', (string) ($l['prix_unitaire'] ?? 0));
            $tva = (float) str_replace(',', '.', (string) ($l['taux_tva'] ?? 0));
            $discountRate = (float) str_replace(',', '.', (string) ($l['remise_taux'] ?? 0));
            $discountNet = ($l['remise_source'] ?? 'rate') === 'net'
                ? (float) str_replace(',', '.', (string) ($l['remise_net'] ?? 0))
                : null;
            if ($qty <= 0) {
                $errors[] = "Quantité invalide pour « $desc ».";
            }
            if ($pu < 0) {
                $errors[] = "Prix unitaire invalide pour « $desc ».";
            }
            if ($tva < 0 || $tva > 100) {
                $errors[] = "TVA invalide pour « $desc ».";
            }
            $pid = (int) ($l['product_id'] ?? 0);
            $line = ['product_id' => $pid ?: null, 'description' => $desc, 'quantite' => $qty, 'prix_unitaire' => $pu, 'taux_tva' => $tva, 'remise_taux' => $discountRate];
            if ($discountNet !== null) {
                $line['remise_net'] = $discountNet;
            }
            $line = SalesDoc::lineWithDiscount($line);
            $line['remise_net'] = $line['montant_ht'];
            $lines[] = $line;
        }
        if (!$lines) {
            $errors[] = 'Ajoutez au moins une ligne.';
        }
        $head = [
            'client_id' => $clientId, $this->dateField => $date, $this->dueField => $due ?: null, 'statut' => $statut,
            'type_operation' => in_array($this->post('type_operation'), ['national', 'intracom_goods', 'intracom_services', 'export_goods', 'other_exempt'], true)
                ? $this->post('type_operation') : 'national',
        ];
        $head['remise_taux'] = (float) str_replace(',', '.', (string) $this->post('remise_taux', 0));
        if ($this->post('remise_source', 'rate') === 'net') {
            $head['remise_net'] = (float) str_replace(',', '.', (string) $this->post('remise_net', 0));
        }
        return [$head, $lines];
    }

    public function statusAction(): void
    {
        $id = (int) $this->post('id');
        $doc = $this->found($this->model()->find($id));
        $new = (string) $this->post('statut');
        if (!in_array($new, $this->manualStatuses, true)) {
            $this->abort(403, 'Statut non modifiable manuellement.');
        }
        if ($new !== $doc['statut']) {
            $this->model()->update($id, ['statut' => $new]);
            Logger::status($this->histType, $id, $doc['statut'], $new, trim((string) $this->post('commentaire')) ?: null);
            Logger::log($this->route, 'statut', "{$doc['numero']} : {$doc['statut']} → $new");
            $this->afterStatus($id);
            flash('success', 'Statut mis à jour.');
        }
        $this->redirect($this->route . '/show', ['id' => $id]);
    }

    protected function afterStatus(int $id): void
    {
    }

    public function deleteAction(): void
    {
        $this->requireManager();
        $id = (int) $this->post('id');
        $doc = $this->found($this->model()->find($id));
        $this->model()->delete($id);
        Logger::log($this->route, 'suppression', $doc['numero']);
        flash('success', 'Document déplacé dans la corbeille.');
        $this->redirect($this->route);
    }
}
