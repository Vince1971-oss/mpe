<?php

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

final class PaymentQrService
{
    public static function forInvoice(array $invoice, string $name, string $iban): ?string
    {
        $remaining = round((float) $invoice['montant_ttc'] - (float) $invoice['paye'], 2);
        if ($remaining <= 0) {
            return null;
        }
        return self::image(self::payload($name, $iban, PaymentReference::invoice($invoice), $remaining));
    }

    public static function payload(string $name, string $iban, string $reference, float $amount): string
    {
        $name = trim($name);
        $reference = trim($reference);
        $iban = strtoupper(preg_replace('/\s+/', '', $iban));
        if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name, 'UTF-8') > 70 || preg_match('/[\r\n\x00-\x1f]/', $name)) {
            throw new InvalidArgumentException('Le bénéficiaire doit contenir entre 1 et 70 caractères, sans retour à la ligne.');
        }
        if (!self::validIban($iban)) {
            throw new InvalidArgumentException('Renseignez un IBAN SEPA valide dans les paramètres de la société.');
        }
        if ($reference === '' || !mb_check_encoding($reference, 'UTF-8') || mb_strlen($reference, 'UTF-8') > 140 || preg_match('/[\r\n\x00-\x1f]/', $reference)) {
            throw new InvalidArgumentException('La communication ne peut pas être utilisée pour le QR de paiement.');
        }
        if (!is_finite($amount) || $amount < 0.01 || $amount > 999999999.99) {
            throw new InvalidArgumentException('Le montant à payer ne peut pas être représenté dans un QR SEPA.');
        }
        $payload = implode("\n", ['BCD', '002', '1', 'SCT', '', $name, $iban, 'EUR' . number_format($amount, 2, '.', ''), '', '', $reference]);
        if (strlen($payload) > 331) {
            throw new InvalidArgumentException('Les données de paiement sont trop longues pour un QR SEPA.');
        }
        return $payload;
    }

    private static function validIban(string $iban): bool
    {
        $countries = ['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'IS', 'LI', 'NO', 'CH', 'GB', 'MC', 'SM', 'AD', 'VA'];
        if (!preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/', $iban)
            || !in_array(substr($iban, 0, 2), $countries, true)
            || (substr($iban, 0, 2) === 'BE' && strlen($iban) !== 16)) {
            return false;
        }
        $rearranged = substr($iban, 4) . substr($iban, 0, 4);
        $remainder = 0;
        foreach (str_split($rearranged) as $char) {
            $digits = ctype_digit($char) ? $char : (string) (ord($char) - 55);
            foreach (str_split($digits) as $digit) {
                $remainder = ($remainder * 10 + (int) $digit) % 97;
            }
        }
        return $remainder === 1;
    }

    public static function image(string $payload): string
    {
        $autoload = ROOT . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException('Bibliothèque QR absente : exécutez composer install.');
        }
        require_once $autoload;
        if (!extension_loaded('gd')) {
            throw new RuntimeException('L’extension PHP GD est nécessaire pour générer le QR de paiement.');
        }
        $writer = new Writer(new GDLibRenderer(420, 4));
        $png = $writer->writeString($payload, 'UTF-8', ErrorCorrectionLevel::M());
        return 'data:image/png;base64,' . base64_encode($png);
    }
}
