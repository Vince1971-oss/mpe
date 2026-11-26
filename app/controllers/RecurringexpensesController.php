<?php

class RecurringexpensesController extends CrudController
{
    protected string $route = 'recurringexpenses';
    protected string $title = 'Dépenses récurrentes';
    protected string $singular = 'dépense récurrente';
    protected string $modelClass = RecurringExpense::class;

    protected function fields(): array
    {
        return [
            ['name' => 'nom', 'label' => 'Nom', 'required' => true, 'col' => 6],
            ['name' => 'montant', 'label' => 'Montant TTC (€)', 'type' => 'number', 'required' => true, 'col' => 3],
            ['name' => 'taux_tva', 'label' => 'TVA (%)', 'type' => 'select', 'required' => true, 'default' => '21.00', 'col' => 3,
                'options' => ['0.00' => '0 %', '6.00' => '6 %', '12.00' => '12 %', '21.00' => '21 %']],
            ['name' => 'category_id', 'label' => 'Catégorie', 'type' => 'select', 'required' => true, 'options' => (new Category())->choices('expense'), 'col' => 6],
            ['name' => 'fournisseur_id', 'label' => 'Fournisseur', 'type' => 'select', 'options' => (new Fournisseur())->choices(), 'col' => 6],
            ['name' => 'frequence', 'label' => 'Fréquence', 'type' => 'select', 'required' => true,
                'options' => RecurringExpense::FREQUENCIES, 'default' => 'mensuelle', 'col' => 4],
            ['name' => 'date_debut', 'label' => 'Première échéance (non modifiable)', 'type' => 'date', 'required' => true,
                'default' => date('Y-m-d'), 'readonly' => (bool) $this->get('id'), 'col' => 4],
            ['name' => 'date_fin', 'label' => 'Dernière date incluse (facultative)', 'type' => 'date', 'col' => 4],
            ['name' => 'actif', 'label' => 'Actif', 'type' => 'checkbox', 'default' => 1, 'col' => 4],
            ['name' => 'commentaire', 'label' => 'Commentaire', 'type' => 'textarea', 'rows' => 2],
        ];
    }

    private function validDate(?string $date): bool
    {
        if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        return $year >= 1000 && checkdate($month, $day, $year);
    }

    private function validAmount(?string $amount): bool
    {
        return $amount !== null && preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amount) && (float) $amount > 0;
    }

    protected function prepare(array $data, ?int $id, array &$errors): array
    {
        if (!$this->validAmount($data['montant'] ?? null)) {
            $errors[] = 'Le montant TTC doit être positif, avec au maximum deux décimales.';
        }
        if (!$this->validDate($data['date_debut'] ?? null) || (!empty($data['date_fin']) && !$this->validDate($data['date_fin']))) {
            $errors[] = 'Les dates doivent être valides.';
        } elseif (!empty($data['date_fin']) && $data['date_fin'] < $data['date_debut']) {
            $errors[] = 'La date de fin doit être postérieure ou égale à la première échéance.';
        }
        if ($id) {
            $existing = $this->model()->find($id);
            if (!$existing || $data['date_debut'] !== $existing['date_debut']) {
                $errors[] = 'La première échéance ne peut pas être modifiée.';
            }
            if ($existing && !empty($data['date_fin']) && $existing['prochaine_echeance'] <= date('Y-m-d')
                && $data['date_fin'] < date('Y-m-d')
                && (!$existing['date_fin'] || $data['date_fin'] < $existing['date_fin'])) {
                $errors[] = 'Traitez les échéances en attente avant de définir une date de fin passée.';
            }
            unset($data['date_debut']);
        } else {
            $data['prochaine_echeance'] = $data['date_debut'] ?? null;
        }
        return $data;
    }

    public function indexAction(): void
    {
        $rows = $this->model()->all();
        $history = Database::all("SELECT o.date_echeance, o.statut, o.expense_id, e.deleted_at,
            r.nom, CONCAT_WS(' ', u.prenom, u.nom) AS user_nom
            FROM recurring_expense_occurrences o JOIN recurring_expenses r ON r.id = o.recurring_expense_id
            LEFT JOIN expenses e ON e.id = o.expense_id LEFT JOIN users u ON u.id = o.user_id
            ORDER BY o.id DESC LIMIT 50");
        $this->render('recurring/index', ['title' => $this->title, 'rows' => $rows, 'history' => $history, 'today' => date('Y-m-d')]);
    }

    public function deleteAction(): void
    {
        $this->abort(403, 'Suspendez la dépense récurrente au lieu de la supprimer.');
    }

    private function fingerprint(array $row): string
    {
        $keys = [
            'nom', 'category_id', 'fournisseur_id', 'montant', 'taux_tva', 'commentaire',
            'date_debut', 'date_fin', 'prochaine_echeance', 'frequence', 'actif',
        ];
        return hash('sha256', json_encode(array_map(fn($key) => $row[$key], $keys), JSON_THROW_ON_ERROR));
    }

    public function reviewAction(): void
    {
        $id = (int) ($this->isPost() ? $this->post('id') : $this->get('id'));
        $row = $this->found($this->model()->find($id));
        if (!$row['actif'] || $row['prochaine_echeance'] > date('Y-m-d')
            || ($row['date_fin'] && $row['prochaine_echeance'] > $row['date_fin'])) {
            flash('warning', 'Aucune échéance à traiter pour cette dépense.');
            $this->redirect($this->route);
        }
        $form = ['date_depense' => $row['prochaine_echeance'], 'montant' => $row['montant']];
        $errors = [];
        if ($this->isPost()) {
            $action = (string) $this->post('decision');
            $due = (string) $this->post('echeance');
            $form = ['date_depense' => trim((string) $this->post('date_depense')), 'montant' => str_replace(',', '.', trim((string) $this->post('montant')))];
            if (!in_array($action, ['valider', 'rejeter'], true)) {
                $errors[] = 'Décision invalide.';
            }
            if ($action === 'valider' && (!$this->validDate($form['date_depense']) || !$this->validAmount($form['montant']))) {
                $errors[] = 'Indiquez une date valide et un montant TTC positif avec au maximum deux décimales.';
            }
            if (!$errors) {
                $pdo = Database::pdo();
                $pdo->beginTransaction();
                try {
                    $locked = Database::one('SELECT * FROM recurring_expenses WHERE id = ? FOR UPDATE', [$id]);
                    if (!$locked || !$locked['actif'] || $locked['prochaine_echeance'] !== $due
                        || $due > date('Y-m-d') || ($locked['date_fin'] && $due > $locked['date_fin'])
                        || !hash_equals($this->fingerprint($locked), (string) $this->post('version'))) {
                        $pdo->rollBack();
                        flash('warning', 'Cette échéance a déjà été traitée ou n’est plus disponible. Rechargez la page.');
                        $this->redirect($this->route);
                    }
                    $expenseId = null;
                    if ($action === 'valider') {
                        $ttc = (float) $form['montant'];
                        $expenseId = (new Expense())->insert([
                            'date_depense' => $form['date_depense'], 'montant' => $form['montant'],
                            'taux_tva' => $locked['taux_tva'],
                            'montant_tva' => round($ttc - $ttc / (1 + (float) $locked['taux_tva'] / 100), 2),
                            'category_id' => $locked['category_id'], 'fournisseur_id' => $locked['fournisseur_id'],
                            'commentaire' => $locked['commentaire'] ?: $locked['nom'],
                        ]);
                    }
                    Database::query('INSERT INTO recurring_expense_occurrences (recurring_expense_id, date_echeance, statut, expense_id, user_id) VALUES (?, ?, ?, ?, ?)',
                        [$id, $due, $action === 'valider' ? 'validee' : 'rejetee', $expenseId, current_user()['id']]);
                    Database::query('UPDATE recurring_expenses SET prochaine_echeance = ? WHERE id = ?', [RecurringExpense::nextDate($locked['date_debut'], $due, $locked['frequence']), $id]);
                    Logger::log($this->route, $action, "#$id échéance $due" . ($expenseId ? ", dépense #$expenseId" : ''));
                    $pdo->commit();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $e;
                }
                flash('success', $action === 'valider' ? 'Dépense créée.' : 'Échéance rejetée.');
                $this->redirect($this->route);
            }
        }
        $this->render('recurring/review', ['title' => 'Traiter une échéance', 'row' => $row, 'form' => $form,
            'errors' => $errors, 'version' => $this->fingerprint($row)]);
    }
}
