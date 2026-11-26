<?php

class FournisseursController extends CrudController
{
    protected string $route = 'fournisseurs';
    protected string $title = 'Fournisseurs';
    protected string $singular = 'fournisseur';
    protected string $modelClass = Fournisseur::class;
    protected string $order = 't.societe ASC';
    protected array $searchCols = ['t.societe', 't.contact', 't.email', 't.telephone'];
    protected array $listCols = [
        'societe' => ['Société'], 'contact' => ['Contact'], 'email' => ['Email'], 'telephone' => ['Téléphone'],
    ];

    protected function fields(): array
    {
        return [
            ['name' => 'societe', 'label' => 'Société', 'required' => true, 'col' => 6],
            ['name' => 'contact', 'label' => 'Contact', 'col' => 6],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'col' => 6],
            ['name' => 'telephone', 'label' => 'Téléphone', 'type' => 'tel', 'col' => 6],
            ['name' => 'numero_tva', 'label' => 'N° TVA', 'col' => 4],
            ['name' => 'pays', 'label' => 'Pays', 'col' => 4, 'default' => 'Belgique'],
            ['name' => 'adresse', 'label' => 'Adresse', 'type' => 'textarea', 'rows' => 2],
            ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
        ];
    }
}
