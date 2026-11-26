<?php

class RecurringinvoicesController extends CrudController
{
    protected string $route = 'recurringinvoices';
    protected string $title = 'Facturation récurrente';
    protected string $singular = 'abonnement de facturation';
    protected string $modelClass = RecurringInvoice::class;

    protected function fields(): array
    {
        $products = (new Product())->all('t.actif = 1');
        $options = [];
        foreach ($products as $product) {
            $options[$product['id']] = $product['nom'];
        }
        return [
            ['name' => 'nom', 'label' => 'Nom de l’abonnement', 'required' => true, 'col' => 6],
            ['name' => 'communication_type', 'label' => 'Type de communication', 'type' => 'select', 'required' => true, 'default' => 'structuree', 'col' => 6,
                'options' => ['structuree' => 'Structurée belge', 'libre' => 'Libre']],
            ['name' => 'communication_paiement', 'label' => 'Référence de paiement de l’abonnement', 'required' => true, 'default' => PaymentReference::generate(), 'col' => 6],
            ['name' => 'client_id', 'label' => 'Client', 'type' => 'select', 'required' => true, 'options' => (new Client())->choices(), 'col' => 6],
            ['name' => 'product_id', 'label' => 'Service du catalogue', 'type' => 'select', 'required' => true, 'options' => $options, 'col' => 6],
            ['name' => 'description', 'label' => 'Description facturée', 'type' => 'textarea', 'required' => true, 'rows' => 2, 'col' => 12],
            ['name' => 'quantite', 'label' => 'Quantité', 'type' => 'number', 'required' => true, 'default' => 1, 'col' => 3],
            ['name' => 'prix_unitaire', 'label' => 'Prix unitaire HT (€)', 'type' => 'number', 'required' => true, 'col' => 3],
            ['name' => 'taux_tva', 'label' => 'TVA (%)', 'type' => 'number', 'required' => true, 'default' => 21, 'col' => 3],
            ['name' => 'delai_paiement', 'label' => 'Délai de paiement (jours)', 'type' => 'number', 'step' => 1, 'required' => true, 'default' => 30, 'col' => 3],
            ['name' => 'type_operation', 'label' => 'Type d’opération TVA', 'type' => 'select', 'required' => true, 'default' => 'national', 'col' => 6,
                'options' => ['national' => 'Vente nationale', 'intracom_goods' => 'Livraison intracommunautaire de biens', 'intracom_services' => 'Service intracommunautaire', 'export_goods' => 'Exportation hors UE', 'other_exempt' => 'Autre opération exonérée']],
            ['name' => 'frequence', 'label' => 'Fréquence', 'type' => 'select', 'required' => true, 'options' => RecurringExpense::FREQUENCIES, 'default' => 'mensuelle', 'col' => 4],
            ['name' => 'date_debut', 'label' => 'Première échéance (non modifiable)', 'type' => 'date', 'required' => true, 'default' => date('Y-m-d'), 'readonly' => (bool) $this->get('id'), 'col' => 4],
            ['name' => 'date_fin', 'label' => 'Dernière date incluse (facultative)', 'type' => 'date', 'col' => 4],
            ['name' => 'actif', 'label' => 'Actif', 'type' => 'checkbox', 'default' => 1, 'col' => 4],
        ];
    }

    protected function viewVars(): array
    {
        return parent::viewVars() + ['recurringProducts' => (new Product())->all('t.actif = 1')];
    }

    protected function prepare(array $data, ?int $id, array &$errors): array
    {
        $existing = $id ? $this->model()->find($id) : null;
        try {
            $data['communication_paiement'] = PaymentReference::normalize((string) ($data['communication_type'] ?? ''), (string) ($data['communication_paiement'] ?? ''));
            $duplicate = Database::value('SELECT id FROM recurring_invoices WHERE communication_paiement = ? AND id <> ?', [$data['communication_paiement'], $id ?? 0]);
            if ($duplicate) {
                $errors[] = 'Cette référence est déjà utilisée par un autre abonnement.';
            }
        } catch (InvalidArgumentException $e) {
            $errors[] = $e->getMessage();
        }
        if ($id && (!$existing || $existing['date_debut'] !== ($data['date_debut'] ?? null))) {
            $errors[] = 'La première échéance ne peut pas être modifiée.';
        }
        foreach (['date_debut', 'date_fin'] as $key) {
            if (!empty($data[$key])) {
                $parts = explode('-', $data[$key]);
                if (count($parts) !== 3 || (int) $parts[0] < 1000 || !checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
                    $errors[] = 'La date indiquée est invalide.';
                }
            }
        }
        if (!empty($data['date_fin']) && !empty($data['date_debut']) && $data['date_fin'] < $data['date_debut']) {
            $errors[] = 'La date de fin doit être postérieure ou égale à la première échéance.';
        }
        if ($existing && !empty($data['date_fin']) && $existing['prochaine_echeance'] <= date('Y-m-d') && $data['date_fin'] < $existing['prochaine_echeance']) {
            $errors[] = 'La date de fin ne peut pas exclure des échéances en attente ; suspendez l’abonnement si nécessaire.';
        }
        foreach (['quantite', 'prix_unitaire', 'taux_tva'] as $key) {
            if (!isset($data[$key]) || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', (string) $data[$key])) {
                $errors[] = 'Quantité, prix et TVA doivent être positifs, avec au maximum deux décimales.';
                break;
            }
        }
        if ((float) ($data['quantite'] ?? 0) <= 0 || (float) ($data['taux_tva'] ?? 0) > 100
            || (float) ($data['quantite'] ?? 0) * (float) ($data['prix_unitaire'] ?? 0) * (1 + (float) ($data['taux_tva'] ?? 0) / 100) > 9999999999.99) {
            $errors[] = 'Quantité, prix ou TVA hors limites.';
        }
        if (!preg_match('/^\d{1,4}$/', (string) ($data['delai_paiement'] ?? '')) || (int) $data['delai_paiement'] > 3650) {
            $errors[] = 'Le délai de paiement doit être compris entre 0 et 3650 jours.';
        }
        if (mb_strlen((string) ($data['nom'] ?? '')) > 150) {
            $errors[] = 'Le nom ne peut dépasser 150 caractères.';
        }
        if ($id) {
            unset($data['date_debut']);
        } else {
            $data['prochaine_echeance'] = $data['date_debut'] ?? null;
        }
        return $data;
    }

    public function indexAction(): void
    {
        $history = Database::all("SELECT o.*, r.nom, f.numero, f.deleted_at FROM recurring_invoice_occurrences o
            JOIN recurring_invoices r ON r.id = o.recurring_invoice_id LEFT JOIN factures f ON f.id = o.facture_id ORDER BY o.id DESC LIMIT 50");
        $this->render('recurringinvoices/index', ['title' => $this->title, 'rows' => $this->model()->all(), 'history' => $history, 'today' => date('Y-m-d')]);
    }

    public function suspendAction(): void
    {
        if (!$this->isPost()) {
            $this->abort(405, 'Méthode non autorisée.');
        }
        $id = (int) $this->post('id');
        $this->found($this->model()->find($id));
        $this->model()->update($id, ['actif' => 0]);
        Logger::log($this->route, 'suspension', "#$id");
        flash('success', 'Abonnement suspendu.');
        $this->redirect($this->route);
    }

    public function deleteAction(): void
    {
        $this->abort(403, 'Suspendez l’abonnement au lieu de le supprimer.');
    }
}
