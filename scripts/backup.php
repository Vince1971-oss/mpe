<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Ce script doit être exécuté en ligne de commande.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $path = AutomaticBackup::run(ROOT . '/storage/backups');
    if ($path !== null) {
        fwrite(STDOUT, sprintf("Sauvegarde automatique créée : %s\n", $path));
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Échec de la sauvegarde : " . $e->getMessage() . "\n");
    error_log($e);
    exit(1);
}
