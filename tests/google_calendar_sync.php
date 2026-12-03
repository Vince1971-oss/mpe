<?php

putenv('MPE_GOOGLE_CLIENT_ID=unit-test-client');
putenv('MPE_GOOGLE_CLIENT_SECRET=unit-test-secret');
putenv('MPE_GOOGLE_REDIRECT_URI=http://localhost/mpe/index.php?r=settings%2Fgooglecallback');
putenv('MPE_GOOGLE_TOKEN_KEY=0123456789abcdef0123456789abcdef');
require dirname(__DIR__) . '/app/bootstrap.php';

function assertGoogleCalendar(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$task = [
    'titre' => 'Préparer le dossier',
    'description' => 'Réunir les pièces',
    'date_echeance' => '2026-12-15',
    'statut' => 'en_cours',
    'priorite' => 'haute',
];
$event = GoogleCalendarService::eventForTask($task, 42);
assertGoogleCalendar($event['start']['date'] === '2026-12-15', 'Une tâche doit devenir un événement sur son échéance.');
assertGoogleCalendar($event['end']['date'] === '2026-12-16', 'Un événement journée entière doit finir le lendemain.');
assertGoogleCalendar($event['colorId'] === '5', 'Le statut en cours doit être représenté en jaune.');
assertGoogleCalendar($event['extendedProperties']['private']['mpeTaskId'] === '42', 'L’événement doit porter son identifiant de tâche.');

$imported = GoogleCalendarService::taskFromEvent([
    'summary' => 'Réunion',
    'description' => 'Avec le client',
    'start' => ['date' => '2026-12-16'],
    'colorId' => '10',
]);
assertGoogleCalendar($imported !== null, 'Un événement Google daté doit être importable.');
assertGoogleCalendar($imported['date_echeance'] === '2026-12-16', 'La date de l’événement doit devenir l’échéance.');
assertGoogleCalendar($imported['statut'] === 'termine', 'La couleur verte doit représenter le statut terminé.');
assertGoogleCalendar($imported['priorite'] === 'normale', 'La priorité Google par défaut doit être normale.');
assertGoogleCalendar(GoogleCalendarService::taskHash($task) === GoogleCalendarService::taskHash($task), 'Le hash d’une tâche doit être déterministe.');
parse_str((string) parse_url(GoogleCalendarService::authorizationUrl('csrf-state'), PHP_URL_QUERY), $oauthQuery);
assertGoogleCalendar(
    ($oauthQuery['scope'] ?? '') === 'https://www.googleapis.com/auth/calendar.app.created'
    && ($oauthQuery['state'] ?? '') === 'csrf-state',
    'OAuth doit demander uniquement l’accès aux calendriers créés par l’application et conserver le state CSRF.'
);

$timed = GoogleCalendarService::taskFromEvent([
    'summary' => 'Événement daté',
    'start' => ['dateTime' => '2026-12-15T23:30:00Z'],
]);
assertGoogleCalendar($timed !== null && $timed['date_echeance'] === '2026-12-16', 'Les heures doivent être converties au jour local de l’application.');
assertGoogleCalendar(GoogleCalendarService::taskFromEvent(['start' => ['date' => '2026-12-15']]) === null, 'Un événement sans titre ne doit pas créer une tâche vide.');
assertGoogleCalendar(GoogleCalendarService::taskFromEvent([
    'summary' => 'Mise à jour',
    'start' => ['date' => '2026-12-15'],
    'colorId' => '9',
    'extendedProperties' => ['private' => ['mpeStatus' => 'en_cours', 'mpePriority' => 'urgente']],
])['statut'] === 'a_faire', 'La couleur doit permettre de mettre à jour le statut dans Google Calendar.');
assertGoogleCalendar(GoogleCalendarService::taskFromEvent([
    'summary' => 'Priorité conservée',
    'start' => ['date' => '2026-12-15'],
    'extendedProperties' => ['private' => ['mpePriority' => 'urgente']],
])['priorite'] === 'urgente', 'La priorité MPE doit être conservée dans les métadonnées Google privées.');
assertGoogleCalendar(GoogleCalendarService::taskFromEvent([
    'summary' => 'Description effacée',
    'start' => ['date' => '2026-12-15'],
], ['titre' => 'Ancien titre', 'description' => 'Ancienne description'])['description'] === '', 'Effacer la description dans Google doit aussi l’effacer dans MPE.');
assertGoogleCalendar(GoogleCalendarService::configurationError() === null, 'Une configuration OAuth complète doit être acceptée.');

$service = new GoogleCalendarService();
$encrypt = new ReflectionMethod($service, 'encryptToken');
$decrypt = new ReflectionMethod($service, 'decryptToken');
$secret = 'refresh-token-test';
$encrypted = $encrypt->invoke($service, $secret);
assertGoogleCalendar($encrypted !== $secret && $decrypt->invoke($service, $encrypted) === $secret, 'Le jeton de renouvellement doit être chiffré puis déchiffrable.');
$invalidDateRaised = false;
try {
    GoogleCalendarService::eventForTask(array_replace($task, ['date_echeance' => '2026-02-31']), 42);
} catch (RuntimeException $e) {
    $invalidDateRaised = true;
}
assertGoogleCalendar($invalidDateRaised, 'Une échéance invalide doit être signalée au lieu de créer un événement erroné.');

echo "Synchronisation Google Calendar : tests réussis.\n";
