<?php

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

define('ROOT', dirname(__DIR__));
require ROOT . '/app/services/InvoiceReminder.php';
require ROOT . '/app/services/PaymentReference.php';
require ROOT . '/app/services/DocumentTemplate.php';
require ROOT . '/app/core/Controller.php';
require ROOT . '/app/core/SalesController.php';

class SalesDoc {}
class Database
{
    public static array $archives = [];
    public static array $templates = [];
    public static function all(string $sql, array $params = []): array { return []; }
    public static function one(string $sql, array $params = []): ?array
    {
        $template = self::$templates[(int) $params[0]] ?? null;
        return $template && $template['type'] === $params[1] && $template['actif'] ? $template : null;
    }
    public static function query(string $sql, array $params = []): void { self::$archives[] = $params; }
}
class Facture extends SalesDoc
{
    public static array $versions = [];
    public function find($id): ?array
    {
        return count(self::$versions) > 1 ? array_shift(self::$versions) : (self::$versions[0] ?? null);
    }
}
class Mailer
{
    public static bool $ready = true;
    public static bool $fail = false;
    public static array $sent = [];
    public static function configured(): bool { return self::$ready; }
    public static function send(array $to, string $subject, string $html, array $attachments, ?string $replyTo): void
    {
        if (self::$fail) {
            throw new Exception('SMTP indisponible');
        }
        self::$sent[] = compact('to', 'subject', 'html', 'attachments');
    }
}
class PdfService
{
    public static bool $fail = false;
    public static array $lastData = [];
    public static function salesDocument(array $data): string
    {
        self::$lastData = $data;
        if (self::$fail) {
            throw new Exception('PDF indisponible');
        }
        return '%PDF-test';
    }
}
class Logger
{
    public static array $statuses = [];
    public static bool $fail = false;
    public static function log(string $module, string $action, string $details = ''): void {}
    public static function status(string $type, int $id, ?string $old, string $new, ?string $comment = null): void
    {
        if (self::$fail) {
            throw new PDOException('Historique indisponible');
        }
        self::$statuses[] = compact('type', 'id', 'old', 'new', 'comment');
    }
}
function setting(string $key): string
{
    return ['societe_nom' => 'Entreprise', 'societe_iban' => 'BE68 5390 0754 7034', 'societe_email' => 'a@example.com'][$key] ?? '';
}
function payment_beneficiary(): string { return 'Titulaire'; }
function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return number_format((float) $value, 2, ',', ' ') . ' €'; }
function dfr($value): string { return (string) $value; }
function flash(string $type, string $message): void { $GLOBALS['flashes'][] = [$type, $message]; }
require ROOT . '/app/controllers/FacturesController.php';

class ReminderRedirect extends Exception {}
class TestReminderController extends FacturesController
{
    public array $rendered = [];
    protected function model(): Facture { return new Facture(); }
    protected function showData(array $doc): array
    {
        return ['doc' => $doc, 'client' => ['email' => 'client@example.com', 'nom' => 'Dupont', 'prenom' => 'Anne'], 'paymentQr' => 'QR'];
    }
    protected function render(string $view, array $data = [], string $layout = 'main'): void
    {
        $this->rendered = compact('view', 'data', 'layout');
    }
    protected function redirect(string $route, array $params = []): never
    {
        throw new ReminderRedirect($route);
    }
}
function verifyReminder(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
function runReminder(array $versions, array $post): TestReminderController
{
    Facture::$versions = $versions;
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = $post;
    $GLOBALS['flashes'] = [];
    $controller = new TestReminderController();
    try {
        $controller->rappelAction();
    } catch (ReminderRedirect $e) {
        $controller->rendered = ['redirect' => $e->getMessage()];
    }
    return $controller;
}

$doc = [
    'id' => 1, 'client_id' => 2, 'client_label' => 'Client Test', 'numero' => 'FAC-1',
    'statut' => 'partielle', 'date_facture' => '2024-01-01', 'date_echeance' => '2024-02-01',
    'montant_ttc' => '100.00', 'paye' => '24.50', 'deleted_at' => null,
    'communication_type' => 'libre', 'communication_paiement' => 'ABO-123',
];
verifyReminder(InvoiceReminder::eligible($doc, '2024-02-02'), 'Facture partielle en retard non éligible.');
foreach ([
    ['date_echeance' => '2024-02-02'], ['date_echeance' => null], ['statut' => 'brouillon'],
    ['statut' => 'payee'], ['paye' => '100.00'], ['paye' => '101.00'], ['deleted_at' => '2024-02-01'],
] as $changes) {
    verifyReminder(!InvoiceReminder::eligible(array_replace($doc, $changes), '2024-02-02'), 'Facture non éligible acceptée.');
}
verifyReminder(InvoiceReminder::amounts($doc, true) === ['balance' => 75.5, 'fee' => 1.51, 'total' => 77.01], 'Montants ou arrondi incorrects.');
verifyReminder(InvoiceReminder::amounts($doc, false)['total'] === 75.5, 'Des frais ont été ajoutés sans confirmation.');
verifyReminder(InvoiceReminder::snapshot($doc) !== InvoiceReminder::snapshot(array_replace($doc, ['communication_paiement' => 'ABO-456'])), 'Changement de communication non détecté.');

$post = ['id' => '1', 'snapshot' => InvoiceReminder::snapshot($doc), 'template_hash' => hash('sha256', ''), 'to' => 'client@example.com',
    'subject' => 'Rappel', 'message' => "Bonjour <client>\nMerci", 'operation' => 'print'];
$result = runReminder([$doc], $post);
verifyReminder(($result->rendered['view'] ?? '') === 'sales/reminder_print' && $result->rendered['layout'] === 'print', 'Impression non disponible.');
verifyReminder(!Logger::$statuses && !Mailer::$sent, 'L’impression ne doit pas être enregistrée ou envoyée.');
$data = $result->rendered['data'];
extract($data);
ob_start();
require ROOT . '/app/views/sales/reminder_print.php';
$printed = ob_get_clean();
verifyReminder(str_contains($printed, '75,50 €') && str_contains($printed, '24,50 €') && str_contains($printed, '&lt;client&gt;'), 'Contenu imprimé incorrect.');

$post['operation'] = 'send';
$result = runReminder([$doc, $doc], $post);
verifyReminder(($result->rendered['redirect'] ?? '') === 'factures/show' && count(Mailer::$sent) === 1, 'Envoi sans frais échoué.');
verifyReminder(PdfService::$lastData['paymentQr'] === 'QR', 'QR de la facture retiré sans frais.');
verifyReminder(count(Logger::$statuses) === 1 && Logger::$statuses[0]['old'] === Logger::$statuses[0]['new'], 'Historique ou statut incorrect.');
verifyReminder(str_contains(Mailer::$sent[0]['html'], '75,50 €') && !str_contains(Mailer::$sent[0]['html'], 'Frais de rappel'), 'Contenu email sans frais incorrect.');
verifyReminder(str_contains(Mailer::$sent[0]['html'], 'ABO-123'), 'Communication de l’abonnement absente du rappel.');

$post['fee'] = '1';
runReminder([$doc, $doc], $post);
verifyReminder(count(Mailer::$sent) === 2 && PdfService::$lastData['paymentQr'] === null, 'Le QR de la facture doit être retiré avec frais.');
verifyReminder(str_contains(Mailer::$sent[1]['html'], '1,51 €') && str_contains(Mailer::$sent[1]['html'], '77,01 €'), 'Frais ou total absents de l’email.');
verifyReminder(str_contains(Logger::$statuses[1]['comment'], '77,01 €'), 'Total absent de l’historique.');

$before = count(Mailer::$sent);
$result = runReminder([$doc], array_replace($post, ['to' => 'invalide']));
verifyReminder(($result->rendered['view'] ?? '') === 'sales/reminder_form' && $GLOBALS['flashes'][0][0] === 'danger', 'Destinataire invalide accepté.');
$result = runReminder([$doc], array_replace($post, ['subject' => '']));
verifyReminder(($result->rendered['view'] ?? '') === 'sales/reminder_form', 'Objet vide accepté.');
Mailer::$ready = false;
$result = runReminder([$doc], array_replace($post, ['operation' => 'print']));
verifyReminder(($result->rendered['view'] ?? '') === 'sales/reminder_print', 'Impression impossible sans SMTP.');
$result = runReminder([$doc], $post);
verifyReminder(($result->rendered['view'] ?? '') === 'sales/reminder_form' && $GLOBALS['flashes'][0][0] === 'danger', 'SMTP absent non signalé.');
Mailer::$ready = true;
Mailer::$fail = true;
$result = runReminder([$doc, $doc], $post);
verifyReminder(($result->rendered['view'] ?? '') === 'sales/reminder_form' && str_contains($GLOBALS['flashes'][0][1], 'SMTP indisponible'), 'Échec SMTP non signalé.');
Mailer::$fail = false;
PdfService::$fail = true;
$result = runReminder([$doc], $post);
verifyReminder(($result->rendered['view'] ?? '') === 'sales/reminder_form' && str_contains($GLOBALS['flashes'][0][1], 'PDF indisponible'), 'Échec PDF non signalé.');
PdfService::$fail = false;
$changed = array_replace($doc, ['paye' => '30.00']);
$result = runReminder([$changed], $post);
verifyReminder(($result->rendered['redirect'] ?? '') === 'factures/rappel', 'Modification depuis le formulaire non détectée.');
$result = runReminder([array_replace($doc, ['statut' => 'impayee'])], $post);
verifyReminder(($result->rendered['redirect'] ?? '') === 'factures/rappel', 'Modification du statut non détectée.');
$result = runReminder([$doc, $changed], $post);
verifyReminder(($result->rendered['redirect'] ?? '') === 'factures/show', 'Modification pendant la préparation non détectée.');
$result = runReminder([array_replace($doc, ['paye' => '100.00'])], $post);
verifyReminder(($result->rendered['redirect'] ?? '') === 'factures/show', 'Facture soldée acceptée.');
verifyReminder(count(Mailer::$sent) === $before && count(Logger::$statuses) === 2, 'Envoi ou historique créé malgré une erreur.');
Database::$templates[3] = [
    'nom' => 'Relance', 'type' => 'rappel', 'actif' => 1, 'logo' => 0, 'couleur' => '#123456',
    'disposition' => 'compact', 'introduction' => 'Cher {client} {prenom}', 'pied' => 'Merci {nom}',
    'sujet' => 'Rappel {nom}', 'message' => 'Bonjour {prenom} {nom}',
];
Facture::$versions = [$doc];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = ['id' => 1, 'template_id' => '3'];
$controller = new TestReminderController();
$controller->rappelAction();
verifyReminder($controller->rendered['data']['form']['subject'] === 'Rappel Dupont'
    && $controller->rendered['data']['form']['message'] === 'Bonjour Anne Dupont', 'Variables absentes du formulaire de rappel.');
$docWithTemplate = $doc;
$docWithTemplate['template_snapshot'] = DocumentTemplate::selected('3', 'rappel');
Facture::$versions = [$docWithTemplate];
$controller = new TestReminderController();
$controller->sendAction();
verifyReminder($controller->rendered['data']['form']['subject'] === 'Rappel Dupont'
    && $controller->rendered['data']['form']['message'] === 'Bonjour Anne Dupont', 'Variables absentes du formulaire email.');
$templateHash = hash('sha256', DocumentTemplate::selected('3', 'rappel'));
$templatedPost = array_replace($post, ['template_id' => '3', 'template_hash' => $templateHash]);
runReminder([$doc, $doc], $templatedPost);
verifyReminder(count(Mailer::$sent) === $before + 1 && str_contains(Mailer::$sent[$before]['html'], 'Cher Client Test Anne')
    && str_contains(Mailer::$sent[$before]['html'], 'Merci Dupont')
    && Database::$archives[2][3] === Mailer::$sent[$before]['html'], 'Rappel personnalisé ou archive incorrects.');
Database::$templates[3]['pied'] = 'Modifié';
$result = runReminder([$doc], $templatedPost);
verifyReminder(($result->rendered['redirect'] ?? '') === 'factures/rappel' && count(Mailer::$sent) === $before + 1,
    'Modification du modèle en cours de préparation non détectée.');
Logger::$fail = true;
$result = runReminder([$doc, $doc], $post);
verifyReminder(count(Mailer::$sent) === $before + 2 && ($result->rendered['redirect'] ?? '') === 'factures/show'
    && str_contains($GLOBALS['flashes'][0][1], 'a été envoyé'), 'L’échec de l’historique doit signaler que le rappel a été envoyé.');
echo "Rappels : éligibilité, impression, envoi, frais et erreurs validés.\n";
