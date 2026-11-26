<?php

class User extends Model
{
    protected string $table = 'users';
    protected string $defaultOrder = 't.nom ASC';

    public function findByEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL', [$email]);
    }
}
