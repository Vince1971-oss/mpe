<?php

class UsersController extends CrudController
{
    protected array $roles = ['admin'];
    protected string $route = 'users';
    protected string $title = 'Utilisateurs';
    protected string $singular = 'utilisateur';
    protected string $modelClass = User::class;
    protected string $order = 't.nom ASC';
    protected array $searchCols = ['t.nom', 't.prenom', 't.email'];
    protected array $listCols = [
        'nom' => ['Nom'], 'prenom' => ['Prénom'], 'email' => ['Email'], 'role' => ['Rôle', 'badge'], 'actif' => ['Actif', 'bool'],
    ];

    protected function fields(): array
    {
        return [
            ['name' => 'nom', 'label' => 'Nom', 'required' => true, 'col' => 6],
            ['name' => 'prenom', 'label' => 'Prénom', 'col' => 6],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'col' => 6],
            ['name' => 'password', 'label' => 'Mot de passe (laisser vide pour ne pas changer)', 'type' => 'password', 'required' => true, 'col' => 6],
            ['name' => 'role', 'label' => 'Rôle', 'type' => 'select', 'required' => true, 'default' => 'user', 'col' => 6,
                'options' => ['admin' => 'Administrateur', 'manager' => 'Manager', 'user' => 'Utilisateur']],
            ['name' => 'actif', 'label' => 'Actif', 'type' => 'checkbox', 'default' => 1, 'col' => 6],
        ];
    }

    protected function prepare(array $data, ?int $id, array &$errors): array
    {
        $me = current_user()['id'];
        if ($id === $me && (($data['role'] ?? '') !== 'admin' || empty($data['actif']))) {
            $errors[] = 'Vous ne pouvez pas retirer vos propres droits ou vous désactiver.';
        }
        return $data;
    }

    protected function canDelete(array $row): ?string
    {
        return (int) $row['id'] === current_user()['id'] ? 'Vous ne pouvez pas supprimer votre propre compte.' : null;
    }
}
