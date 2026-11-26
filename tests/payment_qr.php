<?php

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }
    return false;
});

define('ROOT', dirname(__DIR__));
require ROOT . '/vendor/autoload.php';
require ROOT . '/app/helpers/functions.php';
require ROOT . '/app/services/PaymentQrService.php';
require ROOT . '/app/services/PaymentReference.php';
require ROOT . '/app/services/PdfService.php';
require ROOT . '/app/services/DocumentTemplate.php';

class Database
{
    public static array $settings = [];
    public static function pdo(): object
    {
        return new class {
            public function query(string $sql): array
            {
                return array_map(
                    fn($key, $value) => ['cle_parametre' => $key, 'valeur' => $value],
                    array_keys(Database::$settings),
                    array_values(Database::$settings)
                );
            }
        };
    }
}
Database::$settings = [
    'societe_nom' => 'Entreprise Test',
    'societe_titulaire_compte' => (($argv[1] ?? '') === '--fallback' ? '' : 'Vincent Poncette'),
    'societe_iban' => 'BE68 5390 0754 7034',
];
function verifyQr(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$beneficiary = (($argv[1] ?? '') === '--fallback' ? 'Entreprise Test' : 'Vincent Poncette');
verifyQr(payment_beneficiary() === $beneficiary, 'Titulaire ou nom de société par défaut incorrect.');
$payload = PaymentQrService::payload(payment_beneficiary(), 'BE68 5390 0754 7034', 'FAC-2026-0012', 75.50);
$expected = "BCD\n002\n1\nSCT\n\n$beneficiary\nBE68539007547034\nEUR75.50\n\n\nFAC-2026-0012";
verifyQr($payload === $expected, 'Contenu EPC incorrect.');
$structured = PaymentReference::normalize('structuree', '+++123/4567/89002+++');
$structuredPayload = PaymentQrService::payload($beneficiary, 'BE68539007547034', $structured, 75.50);
$fields = explode("\n", $structuredPayload);
verifyQr($fields[9] === '' && $fields[10] === $structured, 'La référence belge doit figurer dans le champ libre du QR EPC.');
$uri = PaymentQrService::image($payload);
verifyQr(str_starts_with($uri, 'data:image/png;base64,'), 'Le QR doit être une image PNG intégrée.');
$png = base64_decode(substr($uri, strlen('data:image/png;base64,')), true);
verifyQr($png !== false && str_starts_with($png, "\x89PNG\r\n\x1a\n"), 'Image QR PNG invalide.');

if (($argv[1] ?? '') === '--image') {
    if (!isset($argv[2]) || file_put_contents($argv[2], $png) !== strlen($png)) {
        throw new RuntimeException('Impossible d’écrire le QR de test.');
    }
    exit;
}

foreach ([
    ['', 'BE68539007547034', 'FAC-1', 1],
    ['Test', 'BE68539007547035', 'FAC-1', 1],
    ['Test', '', 'FAC-1', 1],
    ['Test', 'BE68539007547034', "FAC\n1", 1],
    ['Test', 'BE68539007547034', 'FAC-1', 0],
    ['Test', 'BE68539007547034', 'FAC-1', 1000000000],
] as $invalid) {
    try {
        PaymentQrService::payload(...$invalid);
        throw new RuntimeException('Des données de paiement invalides ont été acceptées.');
    } catch (InvalidArgumentException $expectedException) {
    }
}

$doc = [
    'numero' => 'FAC-2026-0012', 'montant_ttc' => 100, 'paye' => 24.50,
    'montant_ht' => 100, 'montant_tva' => 0, 'remise_montant' => 0,
    'client_label' => 'Client test', 'date_facture' => '2026-11-20', 'date_echeance' => '2026-12-20',
];
verifyQr(PaymentQrService::forInvoice($doc, payment_beneficiary(), 'BE68539007547034') === $uri, 'Le QR doit utiliser le titulaire et le reste dû.');
$recurring = $doc + ['communication_type' => 'structuree', 'communication_paiement' => $structured];
verifyQr(PaymentQrService::forInvoice($recurring, payment_beneficiary(), 'BE68539007547034') === PaymentQrService::image($structuredPayload), 'Le QR doit utiliser la référence de l’abonnement.');
$settled = $doc;
$settled['paye'] = 100;
verifyQr(PaymentQrService::forInvoice($settled, '', '') === null, 'Une facture soldée ne doit pas produire de QR.');
$settled['paye'] = 101;
verifyQr(PaymentQrService::forInvoice($settled, '', '') === null, 'Une facture payée en trop ne doit pas produire de QR.');
$lines = [['description' => 'Service', 'quantite' => 1, 'prix_unitaire' => 100, 'taux_tva' => 0, 'montant_ht' => 100]];
$client = ['adresse' => '', 'code_postal' => '', 'ville' => '', 'pays' => ''];
$dateField = 'date_facture';
$dueField = 'date_echeance';
$route = 'factures';
$paymentQr = $uri;
ob_start();
require ROOT . '/app/views/sales/print.php';
$invoiceHtml = ob_get_clean();
verifyQr(str_contains($invoiceHtml, $uri) && str_contains($invoiceHtml, '75,50 €'), 'Le QR et le reste dû doivent figurer sur la facture.');
verifyQr(str_contains($invoiceHtml, 'Bénéficiaire : ' . $beneficiary), 'Le bénéficiaire doit être affiché sur la facture.');
$original = $doc;
$doc = $recurring;
ob_start();
require ROOT . '/app/views/sales/print.php';
$invoiceHtml = ob_get_clean();
verifyQr(str_contains($invoiceHtml, $structured) && str_contains($invoiceHtml, 'champ libre') && str_contains($invoiceHtml, 'FAC-2026-0012'), 'Communication ou avertissement manquant sur la facture.');
$message = 'Bonjour';
ob_start();
require ROOT . '/app/views/sales/mail.php';
$mailHtml = ob_get_clean();
verifyQr(str_contains($mailHtml, 'bénéficiaire : ' . $beneficiary), 'Le bénéficiaire doit être affiché dans le mail.');
verifyQr(str_contains($mailHtml, $structured), 'La communication doit figurer dans l’email.');
$pdf = PdfService::salesDocument(compact('route', 'doc', 'lines', 'client', 'dateField', 'dueField', 'paymentQr'));
verifyQr(str_starts_with($pdf, '%PDF-'), 'PDF invalide.');
$paymentQr = null;
$pdfWithoutQr = PdfService::salesDocument(compact('route', 'doc', 'lines', 'client', 'dateField', 'dueField', 'paymentQr'));
verifyQr(substr_count($pdf, '/Subtype /Image') > substr_count($pdfWithoutQr, '/Subtype /Image'), 'Le PDF doit contenir le QR en plus du logo.');

$route = 'devis';
$doc = $original;
$paymentQr = $uri;
ob_start();
require ROOT . '/app/views/sales/print.php';
$quoteHtml = ob_get_clean();
verifyQr(!str_contains($quoteHtml, $uri), 'Un devis ne doit pas afficher de QR de paiement.');
echo "QR SEPA, facture imprimable et PDF : validés.\n";
