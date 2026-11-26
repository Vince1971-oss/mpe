<?php

class TasksController extends CrudController
{
    protected string $route = 'tasks';
    protected string $title = 'Tâches';
    protected string $singular = 'tâche';
    protected string $modelClass = Task::class;
    protected string $order = "t.statut = 'termine', t.date_echeance IS NULL, t.date_echeance ASC, t.id DESC";
    protected array $searchCols = ['t.titre', 't.description'];
    protected array $listCols = [
        'titre' => ['Titre'], 'priorite' => ['Priorité', 'badge'], 'statut' => ['Statut', 'badge'],
        'date_echeance' => ['Échéance', 'date'], 'user_label' => ['Assignée à'], 'category_nom' => ['Catégorie'],
    ];

    protected function fields(): array
    {
        $users = (new User())->options("CONCAT_WS(' ', t.prenom, t.nom)", 't.actif = 1');
        return [
            ['name' => 'titre', 'label' => 'Titre', 'required' => true],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'rows' => 3],
            ['name' => 'priorite', 'label' => 'Priorité', 'type' => 'select', 'required' => true, 'default' => 'normale', 'col' => 4,
                'options' => ['basse' => 'Basse', 'normale' => 'Normale', 'haute' => 'Haute', 'urgente' => 'Urgente']],
            ['name' => 'statut', 'label' => 'Statut', 'type' => 'select', 'required' => true, 'default' => 'a_faire', 'col' => 4,
                'options' => ['a_faire' => 'À faire', 'en_cours' => 'En cours', 'termine' => 'Terminé']],
            ['name' => 'date_echeance', 'label' => 'Échéance', 'type' => 'date', 'col' => 4],
            ['name' => 'assigned_to', 'label' => 'Assignée à', 'type' => 'select', 'options' => $users, 'col' => 6],
            ['name' => 'category_id', 'label' => 'Catégorie', 'type' => 'select', 'options' => (new Category())->choices('task'), 'col' => 6],
        ];
    }

    protected function listFilter(): array
    {
        return match ($this->get('statut')) {
            'a_faire', 'en_cours', 'termine' => ['t.statut = ?', [$this->get('statut')]],
            'ouvertes' => ["t.statut <> 'termine'", []],
            default => ['', []],
        };
    }

    protected function afterSave(int $id, array $data, bool $isNew): void
    {
        $uid = current_user()['id'] ?? 0;
        if (!empty($data['assigned_to']) && (int) $data['assigned_to'] !== $uid) {
            NotificationService::push((int) $data['assigned_to'], 'Nouvelle tâche', 'La tâche « ' . $data['titre'] . ' » vous est assignée.');
        }
    }

    public function statusAction(): void
    {
        $id = (int) $this->post('id');
        $t = $this->found($this->model()->find($id));
        $new = $this->post('statut');
        if (in_array($new, ['a_faire', 'en_cours', 'termine'], true) && $new !== $t['statut']) {
            $this->model()->update($id, ['statut' => $new]);
            Logger::status('task', $id, $t['statut'], $new);
            Logger::log('tasks', 'statut', "#$id → $new");
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('tasks')));
        exit;
    }
}
