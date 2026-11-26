<?php

class Logger
{
    public static function log(string $module, string $action, string $details = ''): void
    {
        try {
            Database::query(
                'INSERT INTO logs (user_id, module, action, details, adresse_ip) VALUES (?,?,?,?,?)',
                [current_user()['id'] ?? null, $module, $action, $details, $_SERVER['REMOTE_ADDR'] ?? 'cli']
            );
        } catch (Throwable $e) {
            error_log('Logger: ' . $e->getMessage());
        }
    }

    public static function status(string $type, int $id, ?string $old, string $new, ?string $comment = null): void
    {
        Database::query(
            'INSERT INTO historique_statuts (type_objet, objet_id, ancien_statut, nouveau_statut, commentaire, user_id) VALUES (?,?,?,?,?,?)',
            [$type, $id, $old, $new, $comment, current_user()['id'] ?? null]
        );
    }
}
