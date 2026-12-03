<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Ce script doit être exécuté en ligne de commande.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $result = (new GoogleCalendarService())->sync();
    fwrite(STDOUT, sprintf(
        "Synchronisation Google Calendar terminée : importées=%d, mises à jour=%d, exportées=%d, supprimées=%d\n",
        $result['imported'],
        $result['updated'],
        $result['exported'],
        $result['deleted']
    ));
} catch (Throwable $e) {
    fwrite(STDERR, "Échec de la synchronisation Google Calendar : " . $e->getMessage() . "\n");
    error_log($e);
    exit(1);
}
