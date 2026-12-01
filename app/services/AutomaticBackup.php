<?php

class AutomaticBackup
{
    public const FREQUENCIES = [
        'daily' => 'Tous les jours',
        'weekly' => 'Chaque lundi',
        'monthly' => 'Le premier jour du mois',
    ];

    public static function settings(): array
    {
        $defaults = [
            'backup_enabled' => '1',
            'backup_frequency' => 'daily',
            'backup_time' => '02:00',
            'backup_retention' => (string) (CONFIG['backup']['retention'] ?? BackupService::DEFAULT_RETENTION),
        ];
        $rows = Database::all("SELECT cle_parametre, valeur FROM settings WHERE cle_parametre IN
            ('backup_enabled', 'backup_frequency', 'backup_time', 'backup_retention', 'backup_last_success')");
        foreach ($rows as $row) {
            $defaults[$row['cle_parametre']] = (string) $row['valeur'];
        }
        $errors = self::validate($defaults);
        if ($errors) {
            throw new RuntimeException('Paramètres de sauvegarde invalides : ' . implode(' ', $errors));
        }
        return $defaults;
    }

    public static function validate(array $values): array
    {
        $errors = [];
        if (!in_array($values['backup_enabled'] ?? null, ['0', '1'], true)) {
            $errors[] = 'État des sauvegardes invalide.';
        }
        if (!isset(self::FREQUENCIES[$values['backup_frequency'] ?? ''])) {
            $errors[] = 'Fréquence invalide.';
        }
        if (!is_string($values['backup_time'] ?? null) || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $values['backup_time'])) {
            $errors[] = 'Heure invalide.';
        }
        $retention = $values['backup_retention'] ?? null;
        if (!is_string($retention) || !preg_match('/\A[1-9]\d{0,3}\z/', $retention) || (int) $retention > 1000) {
            $errors[] = 'Le nombre de sauvegardes à conserver doit être compris entre 1 et 1000.';
        }
        return $errors;
    }

    public static function isDue(array $settings, DateTimeImmutable $now): bool
    {
        if ($settings['backup_enabled'] !== '1') {
            return false;
        }
        $slot = $now->setTime((int) substr($settings['backup_time'], 0, 2), (int) substr($settings['backup_time'], 3, 2));
        if ($settings['backup_frequency'] === 'weekly') {
            $slot = $slot->modify('monday this week');
        } elseif ($settings['backup_frequency'] === 'monthly') {
            $slot = $slot->modify('first day of this month');
        }
        $last = $settings['backup_last_success'] ?? '';
        if ($last === '') {
            return $slot <= $now;
        }
        $lastDate = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $last, $now->getTimezone());
        if (!$lastDate || $lastDate->format('Y-m-d H:i:s') !== $last) {
            throw new RuntimeException('Date de dernière sauvegarde automatique invalide.');
        }
        if ($slot > $now) {
            $intervals = ['daily' => '-1 day', 'weekly' => '-1 week', 'monthly' => '-1 month'];
            $slot = $slot->modify($intervals[$settings['backup_frequency']]);
        }
        return $lastDate < $slot;
    }

    public static function run(string $directory): ?string
    {
        $pdo = Database::pdo();
        $lockName = 'mpe_backup_' . substr(hash('sha256', CONFIG['db']['name']), 0, 32);
        $lock = $pdo->prepare('SELECT GET_LOCK(?, 0)');
        $lock->execute([$lockName]);
        $acquired = $lock->fetchColumn();
        if ((string) $acquired === '0') {
            return null;
        }
        if ((string) $acquired !== '1') {
            throw new RuntimeException('Impossible de verrouiller la sauvegarde automatique.');
        }
        try {
            $settings = self::settings();
            $now = new DateTimeImmutable('now');
            if (!self::isDue($settings, $now)) {
                return null;
            }
            $path = BackupService::create($directory, (int) $settings['backup_retention']);
            $st = $pdo->prepare('INSERT INTO settings (cle_parametre, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)');
            $st->execute(['backup_last_success', (new DateTimeImmutable('now'))->format('Y-m-d H:i:s')]);
            return $path;
        } finally {
            $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute([$lockName]);
            if ((string) $release->fetchColumn() !== '1') {
                throw new RuntimeException('Impossible de libérer le verrou de sauvegarde automatique.');
            }
        }
    }
}
