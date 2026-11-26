<?php

class ProductsController extends CrudController
{
    protected string $route = 'products';
    protected string $title = 'Produits / Services';
    protected string $singular = 'produit';
    protected string $modelClass = Product::class;
    protected string $order = 't.nom ASC';
    protected array $searchCols = ['t.reference', 't.nom', 't.description'];
    protected array $listCols = [
        'reference' => ['Réf.'], 'nom' => ['Nom'], 'category_nom' => ['Catégorie'],
        'prix_ht' => ['Prix HT', 'money'], 'taux_tva' => ['TVA %', 'num'], 'stock' => ['Stock', 'num0'], 'actif' => ['Actif', 'bool'],
    ];

    protected function fields(): array
    {
        return [
            ['name' => 'reference', 'label' => 'Référence', 'col' => 4],
            ['name' => 'nom', 'label' => 'Nom', 'required' => true, 'col' => 8],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'rows' => 2],
            ['name' => 'category_id', 'label' => 'Catégorie', 'type' => 'select', 'options' => (new Category())->choices('product'), 'col' => 4],
            ['name' => 'prix_ht', 'label' => 'Prix HT (€)', 'type' => 'number', 'required' => true, 'default' => 0, 'col' => 4],
            ['name' => 'taux_tva', 'label' => 'TVA (%)', 'type' => 'number', 'required' => true, 'default' => setting('taux_tva_defaut', '21'), 'col' => 4],
            ['name' => 'stock', 'label' => 'Stock', 'type' => 'number', 'required' => true, 'default' => 0, 'col' => 4],
            ['name' => 'unite', 'label' => 'Unité', 'col' => 4],
            ['name' => 'actif', 'label' => 'Actif', 'type' => 'checkbox', 'default' => 1, 'col' => 4],
        ];
    }
}
