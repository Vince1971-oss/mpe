<?php

class CategoriesController extends CrudController
{
    protected array $roles = ['admin', 'manager'];
    protected string $route = 'categories';
    protected string $title = 'Catégories';
    protected string $singular = 'catégorie';
    protected string $modelClass = Category::class;
    protected string $order = 't.type, COALESCE(p.ordre_affichage, t.ordre_affichage), COALESCE(p.nom, t.nom), t.parent_id IS NOT NULL, t.ordre_affichage, t.nom';
    protected array $searchCols = ['t.nom', 't.type', 'p.nom'];
    protected array $listCols = [
        'type' => ['Type', 'badge'], 'chemin' => ['Catégorie'], 'couleur' => ['Couleur', 'color'],
        'ordre_affichage' => ['Ordre', 'num0'], 'actif' => ['Actif', 'bool'],
    ];

    private function categoryFilter(): string
    {
        $type = $this->get('type', '');
        return is_string($type) && in_array($type, ['product', 'expense'], true) ? $type : '';
    }

    protected function listFilter(): array
    {
        $type = $this->categoryFilter();
        return $type !== '' ? ['t.type = ?', [$type]] : ['', []];
    }

    protected function viewVars(): array
    {
        return parent::viewVars() + ['categoryFilter' => $this->categoryFilter()];
    }

    protected function prepare(array $data, ?int $id, array &$errors): array
    {
        if (!empty($data['parent_id'])) {
            $parent = $this->model()->find((int) $data['parent_id']);
            if (!$parent || $parent['type'] !== ($data['type'] ?? null)) {
                $errors[] = 'La catégorie parente doit être du même type.';
            } elseif ($id && (int) $this->model()->find($id)['nb_sous'] > 0) {
                $errors[] = 'Cette catégorie a des sous-catégories : elle ne peut pas devenir elle-même une sous-catégorie.';
            }
        }
        return $data;
    }

    protected function canDelete(array $row): ?string
    {
        return (int) $row['nb_sous'] > 0 ? 'Supprimez ou déplacez d\'abord les sous-catégories.' : null;
    }

    protected function fields(): array
    {
        $types = ['expense' => 'Dépense', 'document' => 'Document', 'product' => 'Produit', 'task' => 'Tâche', 'client' => 'Client', 'project' => 'Projet'];
        return [
            ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'required' => true, 'options' => $types, 'col' => 4],
            ['name' => 'nom', 'label' => 'Nom', 'required' => true, 'col' => 8],
            ['name' => 'parent_id', 'label' => 'Catégorie parente (laisser vide pour une catégorie principale)', 'type' => 'select',
                'options' => (new Category())->parentChoices((int) $this->get('id') ?: null)],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'rows' => 2],
            ['name' => 'couleur', 'label' => 'Couleur', 'type' => 'color', 'default' => '#0d6efd', 'col' => 4],
            ['name' => 'ordre_affichage', 'label' => 'Ordre', 'type' => 'number', 'required' => true, 'default' => 0, 'col' => 4],
            ['name' => 'actif', 'label' => 'Actif', 'type' => 'checkbox', 'default' => 1, 'col' => 4],
        ];
    }
}
