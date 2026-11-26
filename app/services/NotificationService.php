<?php

class NotificationService
{
    public static function push(int $userId, string $title, string $message): void
    {
        $exists = Database::value(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND titre = ? AND message = ? AND lu = 0',
            [$userId, $title, $message]
        );
        if (!$exists) {
            Database::query('INSERT INTO notifications (user_id, titre, message) VALUES (?,?,?)', [$userId, $title, $message]);
        }
    }

    public static function unread(int $userId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0', [$userId]);
    }

    /** Refreshes derived statuses and creates alerts for the given user. */
    public static function sync(int $userId): void
    {
        Database::query("UPDATE devis SET statut = 'expire' WHERE statut = 'envoye' AND date_validite IS NOT NULL AND date_validite < CURDATE() AND deleted_at IS NULL");
        Database::query("UPDATE factures SET statut = 'impayee' WHERE statut = 'envoyee' AND date_echeance IS NOT NULL AND date_echeance < CURDATE() AND deleted_at IS NULL");

        $tasks = Database::all("SELECT titre, date_echeance FROM tasks WHERE assigned_to = ? AND statut <> 'termine' AND deleted_at IS NULL AND date_echeance IS NOT NULL AND date_echeance <= CURDATE()", [$userId]);
        foreach ($tasks as $t) {
            self::push($userId, 'Tâche en retard ou due aujourd\'hui', $t['titre'] . ' (échéance ' . dfr($t['date_echeance']) . ')');
        }
        $role = Database::value('SELECT role FROM users WHERE id = ?', [$userId]);
        if (in_array($role, ['admin', 'manager'], true)) {
            $inv = Database::all("SELECT numero, date_echeance FROM factures WHERE statut = 'impayee' AND deleted_at IS NULL");
            foreach ($inv as $f) {
                self::push($userId, 'Facture impayée', $f['numero'] . ' est échue depuis le ' . dfr($f['date_echeance']));
            }
        }
    }
}
