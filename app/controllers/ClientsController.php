<?php

class ClientsController extends CrudController
{
    protected string $route = 'clients';
    protected string $title = 'Clients';
    protected string $singular = 'client';
    protected string $modelClass = Client::class;
    protected string $order = 't.nom ASC';
    protected array $searchCols = ['t.societe', 't.nom', 't.prenom', 't.email', 't.telephone', 't.ville'];
    protected array $listCols = [
        'societe' => ['Société'], 'nom' => ['Nom'], 'prenom' => ['Prénom'],
        'email' => ['Email'], 'telephone' => ['Téléphone'], 'ville' => ['Ville'],
    ];

    protected function fields(): array
    {
        return [
            ['name' => 'societe', 'label' => 'Société', 'col' => 6],
            ['name' => 'nom', 'label' => 'Nom', 'required' => true, 'col' => 3],
            ['name' => 'prenom', 'label' => 'Prénom', 'col' => 3],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'col' => 6],
            ['name' => 'telephone', 'label' => 'Téléphone', 'type' => 'tel', 'col' => 6],
            ['name' => 'numero_tva', 'label' => 'N° TVA', 'col' => 4],
            ['name' => 'assujetti_tva', 'label' => 'Client assujetti à la TVA', 'type' => 'checkbox', 'default' => 1, 'col' => 4],
            ['name' => 'adresse', 'label' => 'Adresse', 'type' => 'textarea', 'rows' => 2],
            ['name' => 'code_postal', 'label' => 'Code postal', 'col' => 3],
            ['name' => 'ville', 'label' => 'Ville', 'col' => 5],
            ['name' => 'pays', 'label' => 'Pays', 'col' => 4, 'default' => 'Belgique'],
            ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
        ];
    }

    protected function canDelete(array $row): ?string
    {
        $n = Database::value('SELECT (SELECT COUNT(*) FROM factures WHERE client_id = ? AND deleted_at IS NULL) + (SELECT COUNT(*) FROM devis WHERE client_id = ? AND deleted_at IS NULL)', [$row['id'], $row['id']]);
        return $n > 0 ? 'Ce client a des devis ou factures actifs : suppression impossible.' : null;
    }
}
