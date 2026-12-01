<?php
require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::pdo();
$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mpe-backup-test-' . bin2hex(random_bytes(8));
if (!mkdir($directory, 0700)) {
    throw new RuntimeException('Impossible de créer le répertoire de test.');
}
$created = null;
try {
    $pdo->beginTransaction();
    $st = $pdo->prepare('INSERT INTO settings (cle_parametre, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)');
    foreach ([
        'backup_enabled' => '1',
        'backup_frequency' => 'daily',
        'backup_time' => '00:00',
        'backup_retention' => '2',
        'backup_last_success' => '2000-01-01 00:00:00',
    ] as $key => $value) {
        $st->execute([$key, $value]);
    }
    $oldest = $directory . DIRECTORY_SEPARATOR . 'mpe_20000101_010000.sql';
    $old = $directory . DIRECTORY_SEPARATOR . 'mpe_20000102_010000.sql';
    $unrelated = $directory . DIRECTORY_SEPARATOR . 'mpe_notes.sql';
    foreach ([$oldest, $old, $unrelated] as $file) {
        if (file_put_contents($file, 'test') === false) {
            throw new RuntimeException('Impossible de créer le fichier de test.');
        }
    }
    $created = AutomaticBackup::run($directory);
    if ($created === null || !is_file($created) || !str_contains(file_get_contents($created), "SET FOREIGN_KEY_CHECKS=1;") || is_file($oldest) || !is_file($old) || !is_file($unrelated)) {
        throw new RuntimeException('Création ou conservation des sauvegardes incorrecte.');
    }
    if (AutomaticBackup::run($directory) !== null) {
        throw new RuntimeException('La même échéance a été exécutée deux fois.');
    }
    $st->execute(['backup_enabled', '0']);
    $st->execute(['backup_last_success', '2000-01-01 00:00:00']);
    if (AutomaticBackup::run($directory) !== null) {
        throw new RuntimeException('Une sauvegarde désactivée a été exécutée.');
    }
    echo "Sauvegarde SQL, rétention, déduplication et désactivation : tests réussis.\n";
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ([$created, $directory . DIRECTORY_SEPARATOR . '.backup.lock', $directory . DIRECTORY_SEPARATOR . 'mpe_20000101_010000.sql', $directory . DIRECTORY_SEPARATOR . 'mpe_20000102_010000.sql', $directory . DIRECTORY_SEPARATOR . 'mpe_notes.sql'] as $file) {
        if ($file !== null && is_file($file) && !unlink($file)) {
            throw new RuntimeException("Impossible de supprimer le fichier de test : $file");
        }
    }
    if (!rmdir($directory)) {
        throw new RuntimeException("Impossible de supprimer le répertoire de test : $directory");
    }
}
