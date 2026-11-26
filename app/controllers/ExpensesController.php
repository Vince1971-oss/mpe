<?php

class ExpensesController extends CrudController
{
    protected string $route = 'expenses';
    protected string $title = 'Dépenses';
    protected string $singular = 'dépense';
    protected string $modelClass = Expense::class;
    protected string $order = 't.date_depense DESC, t.id DESC';
    protected array $searchCols = ['f.societe', 'c.nom', 't.commentaire'];
    protected array $listCols = [
        'date_depense' => ['Date', 'date'], 'category_nom' => ['Catégorie'],
        'fournisseur_nom' => ['Fournisseur'], 'montant' => ['Montant TTC', 'money'],
        'montant_tva' => ['TVA', 'money'], 'commentaire' => ['Commentaire'],
    ];

    protected function fields(): array
    {
        return [
            ['name' => 'date_depense', 'label' => 'Date', 'type' => 'date', 'required' => true, 'default' => date('Y-m-d'), 'col' => 3],
            ['name' => 'montant', 'label' => 'Montant TTC (€)', 'type' => 'number', 'required' => true, 'col' => 3],
            ['name' => 'taux_tva', 'label' => 'TVA (%)', 'type' => 'select', 'required' => true, 'default' => '21.00', 'col' => 3,
                'options' => ['0.00' => '0 %', '6.00' => '6 %', '12.00' => '12 %', '21.00' => '21 %']],
            ['name' => 'grille_tva', 'label' => 'Grille TVA achat', 'type' => 'select', 'required' => true, 'default' => '82', 'col' => 3,
                'options' => ['81' => '81 — biens / marchandises', '82' => '82 — services / frais', '83' => '83 — investissements']],
            ['name' => 'tva_deductibilite', 'label' => 'Déductibilité TVA (%)', 'type' => 'number', 'required' => true, 'default' => '100.00', 'col' => 3],
            ['name' => 'category_id', 'label' => 'Catégorie', 'type' => 'select', 'required' => true, 'options' => (new Category())->choices('expense'), 'col' => 3],
            ['name' => 'fournisseur_id', 'label' => 'Fournisseur', 'type' => 'select', 'options' => (new Fournisseur())->choices(), 'col' => 6],
            ['name' => 'commentaire', 'label' => 'Commentaire', 'type' => 'textarea', 'rows' => 2],
        ];
    }

    protected function prepare(array $data, ?int $id, array &$errors): array
    {
        if (isset($data['montant'], $data['taux_tva'])) {
            $ttc = (float) $data['montant'];
            $data['montant_tva'] = round($ttc - $ttc / (1 + (float) $data['taux_tva'] / 100), 2);
            $data['montant_tva'] = round($data['montant_tva'] * min(100, max(0, (float) ($data['tva_deductibilite'] ?? 100))) / 100, 2);
        }
        return $data;
    }
}
