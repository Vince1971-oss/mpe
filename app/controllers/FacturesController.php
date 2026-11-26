<?php

class FacturesController extends SalesController
{
    protected string $route = 'factures';
    protected string $title = 'Factures';
    protected string $singular = 'facture';
    protected string $modelClass = Facture::class;
    protected string $dateField = 'date_facture';
    protected string $dueField = 'date_echeance';
    protected string $histType = 'facture';
    protected array $statuses = ['brouillon' => 'Brouillon', 'envoyee' => 'Envoyée', 'payee' => 'Payée', 'partielle' => 'Partielle', 'impayee' => 'Impayée'];
    protected array $filterGroups = ['impayee' => ['envoyee', 'partielle', 'impayee']];
    protected array $filterLabels = ['impayee' => 'Impayées (à encaisser)'];
    protected array $extraFilters = ['en_retard' => ['En retard', "t.statut IN ('envoyee','partielle','impayee') AND t.date_echeance IS NOT NULL AND t.date_echeance < CURDATE()"]];
    protected string $sentStatus = 'envoyee';
    protected array $manualStatuses = ['brouillon', 'envoyee', 'impayee'];

    protected function editBlockedReason(array $doc): ?string
    {
        return $doc['statut'] === 'payee' || (float) $doc['paye'] > 0
            ? 'Une facture avec paiements ne peut plus être modifiée.' : null;
    }

    protected function afterStatus(int $id): void
    {
        $this->model()->refreshStatus($id);
    }

    protected function showData(array $doc): array
    {
        $paymentQr = null;
        $paymentQrError = null;
        try {
            $paymentQr = PaymentQrService::forInvoice($doc, payment_beneficiary(), setting('societe_iban'));
        } catch (InvalidArgumentException $e) {
            $paymentQrError = $e->getMessage();
        } catch (RuntimeException $e) {
            error_log('QR de paiement : ' . $e->getMessage());
            $paymentQrError = 'Le QR de paiement ne peut pas être généré. Vérifiez la configuration du serveur.';
        }
        return parent::showData($doc) + [
            'paiements' => (new Paiement())->forFacture($doc['id']),
            'devis' => $doc['devis_id'] ? Database::one('SELECT id, numero FROM devis WHERE id = ?', [$doc['devis_id']]) : null,
            'paymentQr' => $paymentQr,
            'paymentQrError' => $paymentQrError,
            'canRemind' => InvoiceReminder::eligible($doc),
            'reminderArchives' => Database::all('SELECT id, sujet, destinataires, created_at FROM reminder_archive WHERE facture_id = ? ORDER BY id DESC', [$doc['id']]),
        ];
    }

    public function rappelAction(): void
    {
        $id = (int) ($this->isPost() ? $this->post('id') : $this->get('id'));
        $doc = $this->found($this->model()->find($id));
        if (!InvoiceReminder::eligible($doc)) {
            flash('warning', 'Cette facture ne peut plus faire l’objet d’un rappel : vérifiez son échéance et son solde.');
            $this->redirect('factures/show', ['id' => $id]);
        }
        $data = $this->vars() + $this->showData($doc);
        $templateId = (string) ($this->isPost() ? $this->post('template_id', '') : $this->get('template_id', ''));
        try {
            $reminderSnapshot = DocumentTemplate::selected($templateId, 'rappel');
        } catch (InvalidArgumentException $e) {
            flash('danger', $e->getMessage());
            $this->redirect('factures/rappel', ['id' => $id]);
        }
        $reminderTemplate = DocumentTemplate::decode($reminderSnapshot);
        $data += ['reminderTemplate' => $reminderTemplate, 'reminderSnapshot' => $reminderSnapshot, 'templateId' => $templateId, 'reminderTemplates' => DocumentTemplate::choices('rappel')];
        $form = [
            'to' => (string) ($data['client']['email'] ?? ''),
            'subject' => 'Rappel de paiement – facture ' . $doc['numero'],
            'message' => "Bonjour,\n\nSauf erreur de notre part, la facture ci-dessous reste en attente de règlement. Si votre paiement a déjà été effectué, veuillez ne pas tenir compte de ce rappel.\n\nNous vous remercions de procéder au règlement ou de nous contacter pour toute question.\n\nCordialement,\n" . setting('societe_nom'),
            'fee' => false,
        ];
        if ($reminderTemplate) {
            if ($reminderTemplate['sujet'] !== '') {
                $form['subject'] = DocumentTemplate::text($reminderTemplate['sujet'], $doc, $data['client']);
            }
            if ($reminderTemplate['message'] !== '') {
                $form['message'] = DocumentTemplate::text($reminderTemplate['message'], $doc, $data['client']);
            }
        }
        if ($this->isPost()) {
            if (!hash_equals(hash('sha256', $reminderSnapshot ?? ''), (string) $this->post('template_hash', ''))) {
                flash('warning', 'Le modèle ou le logo a changé. Veuillez préparer à nouveau le rappel.');
                $this->redirect('factures/rappel', ['id' => $id, 'template_id' => $templateId]);
            }
            if (!hash_equals(InvoiceReminder::snapshot($doc), (string) $this->post('snapshot', ''))) {
                flash('warning', 'La facture a changé depuis l’ouverture du rappel. Veuillez recommencer.');
                $this->redirect('factures/rappel', ['id' => $id]);
            }
            $form = [
                'to' => trim((string) $this->post('to')),
                'subject' => trim((string) $this->post('subject')),
                'message' => trim((string) $this->post('message')),
                'fee' => $this->post('fee') === '1',
            ];
            $operation = (string) $this->post('operation');
            $amounts = InvoiceReminder::amounts($doc, $form['fee']);
            if ($form['message'] === '') {
                flash('danger', 'Le message est obligatoire.');
            } elseif ($operation === 'print') {
                $this->render('sales/reminder_print', $data + compact('form', 'amounts'), 'print');
                return;
            } elseif ($operation !== 'send') {
                flash('danger', 'Action de rappel invalide.');
            } else {
                $to = array_values(array_filter(array_map('trim', preg_split('/[,;]/', $form['to']))));
                $invalid = array_filter($to, fn($address) => !filter_var($address, FILTER_VALIDATE_EMAIL));
                if (!$to || $invalid) {
                    flash('danger', 'Adresse email invalide : ' . ($invalid ? implode(', ', $invalid) : 'aucun destinataire.'));
                } elseif ($form['subject'] === '' || mb_strlen($form['subject']) > 255) {
                    flash('danger', 'L’objet est obligatoire et limité à 255 caractères.');
                } elseif (!Mailer::configured()) {
                    flash('danger', 'L’envoi d’emails n’est pas configuré.');
                } else {
                    $client = $data['client'];
                    ob_start();
                    require ROOT . '/app/views/sales/reminder_content.php';
                    $html = ob_get_clean();
                    try {
                        $pdfData = $data;
                        if ($form['fee']) {
                            $pdfData['paymentQr'] = null;
                        }
                        $pdf = PdfService::salesDocument($pdfData);
                    } catch (Exception $e) {
                        error_log('Génération PDF du rappel : ' . $e->getMessage());
                        flash('danger', 'Impossible de générer le PDF : ' . $e->getMessage());
                        $this->render('sales/reminder_form', $data + compact('form') + ['mailReady' => true]);
                        return;
                    }
                    $latest = $this->model()->find($id);
                    if (!$latest || !InvoiceReminder::eligible($latest)
                        || InvoiceReminder::snapshot($latest) !== InvoiceReminder::snapshot($doc)) {
                        flash('warning', 'La facture a changé pendant la préparation du rappel. Veuillez recommencer.');
                        $this->redirect('factures/show', ['id' => $id]);
                    }
                    $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $doc['numero']) . '.pdf';
                    try {
                        Mailer::send($to, $form['subject'], $html, [[$pdf, $filename]], setting('societe_email'));
                    } catch (Exception $e) {
                        flash('danger', 'Échec de l’envoi : ' . $e->getMessage());
                        $this->render('sales/reminder_form', $data + compact('form') + ['mailReady' => true]);
                        return;
                    }
                    $note = 'Rappel amiable envoyé par email à ' . implode(', ', $to)
                        . ' ; solde facture : ' . money($amounts['balance'])
                        . ' ; frais : ' . money($amounts['fee']) . ' ; total demandé : ' . money($amounts['total']);
                    Logger::log('factures', 'rappel', $doc['numero'] . ' → ' . implode(', ', $to));
                    try {
                        Database::query('INSERT INTO reminder_archive (facture_id, destinataires, sujet, contenu) VALUES (?,?,?,?)',
                            [$id, implode(', ', $to), $form['subject'], $html]);
                        Logger::status('facture', $id, $latest['statut'], $latest['statut'], $note);
                    } catch (PDOException $e) {
                        error_log('Historique du rappel envoyé : ' . $e->getMessage());
                        flash('warning', 'Le rappel a été envoyé, mais son inscription dans l’historique a échoué. Ne le renvoyez pas sans vérification.');
                        $this->redirect('factures/show', ['id' => $id]);
                    }
                    flash('success', 'Rappel envoyé par email.');
                    $this->redirect('factures/show', ['id' => $id]);
                }
            }
        }
        $this->render('sales/reminder_form', $data + compact('form') + ['mailReady' => Mailer::configured()]);
    }

    public function rappelarchiveAction(): void
    {
        $archive = $this->found(Database::one('SELECT * FROM reminder_archive WHERE id = ?', [(int) $this->get('id')]));
        $doc = $this->found($this->model()->find((int) $archive['facture_id']));
        $this->render('sales/reminder_archive', compact('archive', 'doc'), 'print');
    }

    protected function model(): Facture
    {
        return new Facture();
    }
}
