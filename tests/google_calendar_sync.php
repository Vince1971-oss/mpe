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

class Database
{
    public static array $settings = [];

    public static function value(string $sql, array $params = [])
    {
        return self::$settings[$params[0]] ?? null;
    }

    public static function query(string $sql, array $params = []): void
    {
        self::$settings[$params[0]] = $params[1];
    }
}

class GoogleCalendarFakeService extends GoogleCalendarService
{
    public array $requests = [];
    public bool $missingCalendar = false;

    protected function httpRequest(string $method, string $url, array $headers, ?string $body, bool $tokenRequest): array
    {
        if ($tokenRequest) {
            return ['access_token' => 'access-token', 'refresh_token' => 'refresh-token'];
        }
        $this->requests[] = [$method, $url, $body === null ? null : json_decode($body, true, 512, JSON_THROW_ON_ERROR)];
        if ($method === 'GET') {
            if ($this->missingCalendar) {
                throw new RuntimeException('Agenda introuvable', 404);
            }
            return ['summary' => 'Agenda existant'];
        }
        return ['id' => 'new-calendar'];
    }
}

class GoogleCalendarTestRedirect extends RuntimeException {}

class GoogleCalendarTestController extends SettingsController
{
    protected function redirect(string $route, array $params = []): never
    {
        throw new GoogleCalendarTestRedirect($route);
    }

    protected function abort(int $code, string $msg = ''): never
    {
        throw new RuntimeException($msg, $code);
    }
}

if (($argv[1] ?? '') === 'oauth-start') {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['calendar_name' => '  Agenda personnalisé  '];
    register_shutdown_function(static function (): void {
        echo json_encode([
            'state' => $_SESSION['google_calendar_oauth_state'] ?? '',
            'name' => $_SESSION['google_calendar_oauth_name'] ?? '',
        ], JSON_THROW_ON_ERROR);
    });
    (new GoogleCalendarTestController())->googleconnectAction();
    exit;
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

$fakeService = new GoogleCalendarFakeService();
$fakeService->connect('authorization-code', 'Agenda personnalisé');
assertGoogleCalendar($fakeService->requests[0][0] === 'POST' && $fakeService->requests[0][2]['summary'] === 'Agenda personnalisé', 'Le nom choisi doit être transmis à Google lors de la création.');
assertGoogleCalendar(Database::$settings['google_calendar_name'] === 'Agenda personnalisé' && Database::$settings['google_calendar_id'] === 'new-calendar', 'Le nom et l’identifiant de l’agenda créé doivent être enregistrés.');

$fakeService->requests = [];
$fakeService->connect('authorization-code', 'Autre nom');
assertGoogleCalendar(count($fakeService->requests) === 1 && $fakeService->requests[0][0] === 'GET', 'Une reconnexion doit réutiliser l’agenda existant.');
assertGoogleCalendar(Database::$settings['google_calendar_name'] === 'Agenda existant', 'Le nom de l’agenda réutilisé doit provenir de Google.');

$fakeService->requests = [];
$fakeService->missingCalendar = true;
$fakeService->connect('authorization-code', 'Agenda de remplacement');
assertGoogleCalendar(count($fakeService->requests) === 2 && $fakeService->requests[1][2]['summary'] === 'Agenda de remplacement', 'Un agenda supprimé doit être recréé avec le nom choisi.');

$_SERVER['REQUEST_METHOD'] = 'POST';
foreach (['', '   ', str_repeat('a', 256), "Agenda\ninterdit", ['invalide']] as $invalidName) {
    $_POST = ['calendar_name' => $invalidName];
    unset($_SESSION['google_calendar_oauth_state'], $_SESSION['google_calendar_oauth_name']);
    try {
        (new GoogleCalendarTestController())->googleconnectAction();
        throw new RuntimeException('Un nom d’agenda invalide doit être refusé.');
    } catch (GoogleCalendarTestRedirect $redirect) {
        assertGoogleCalendar($redirect->getMessage() === 'settings/calendar' && !isset($_SESSION['google_calendar_oauth_state']), 'Un nom invalide ne doit pas démarrer OAuth.');
    }
}

$output = [];
$exitCode = 0;
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' oauth-start', $output, $exitCode);
$oauthSession = json_decode(implode("\n", $output), true);
assertGoogleCalendar($exitCode === 0 && ($oauthSession['name'] ?? '') === 'Agenda personnalisé' && strlen($oauthSession['state'] ?? '') === 64, 'OAuth doit conserver le nom choisi et un state en session.');

$_SESSION['google_calendar_oauth_state'] = 'expected-state';
$_SESSION['google_calendar_oauth_name'] = 'Agenda privé';
$_GET = ['state' => 'invalid-state'];
try {
    (new GoogleCalendarTestController())->googlecallbackAction();
    throw new RuntimeException('Un state OAuth incorrect doit être refusé.');
} catch (RuntimeException $error) {
    assertGoogleCalendar($error->getCode() === 403 && !isset($_SESSION['google_calendar_oauth_state'], $_SESSION['google_calendar_oauth_name']), 'Un retour OAuth invalide doit effacer les données de connexion en attente.');
}

$configurationError = null;
$status = ['connected' => false, 'calendar_name' => '', 'last_sync' => ''];
ob_start();
require ROOT . '/app/views/admin/settings_google_calendar.php';
$html = ob_get_clean();
assertGoogleCalendar(strpos($html, 'name="calendar_name"') !== false && strpos($html, 'name="_token"') !== false && strpos($html, GoogleCalendarService::DEFAULT_CALENDAR_NAME) !== false, 'Le formulaire doit proposer le nom par défaut et un jeton CSRF.');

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
