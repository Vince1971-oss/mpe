<?php

final class PaymentReference
{
    public static function generate(): string
    {
        $base = str_pad((string) random_int(1, 9999999999), 10, '0', STR_PAD_LEFT);
        $check = (int) $base % 97 ?: 97;
        return self::format($base . str_pad((string) $check, 2, '0', STR_PAD_LEFT));
    }

    public static function withAllocationLock(callable $action)
    {
        $name = 'mpe_payment_ref_' . substr(hash('sha256', (string) Database::value('SELECT DATABASE()')), 0, 40);
        if ((int) Database::value('SELECT GET_LOCK(?, 10)', [$name]) !== 1) {
            throw new RuntimeException('Impossible de réserver une communication de paiement : réessayez.');
        }
        try {
            return $action();
        } finally {
            if ((int) Database::value('SELECT RELEASE_LOCK(?)', [$name]) !== 1) {
                error_log('Impossible de libérer le verrou des communications de paiement.');
            }
        }
    }

    public static function allocate(): string
    {
        for ($i = 0; $i < 100; $i++) {
            $reference = self::generate();
            if (!Database::value('SELECT id FROM factures WHERE communication_paiement = ? LIMIT 1', [$reference])
                && !Database::value('SELECT id FROM recurring_invoices WHERE communication_paiement = ? LIMIT 1', [$reference])) {
                return $reference;
            }
        }
        throw new RuntimeException('Impossible de générer une communication de paiement unique.');
    }

    public static function normalize(string $type, string $reference): string
    {
        $reference = trim($reference);
        if ($type === 'structuree') {
            if (preg_match('/^\d{12}$/', $reference)) {
                $digits = $reference;
            } elseif (preg_match('/^\+{3}(\d{3})\/(\d{4})\/(\d{5})\+{3}$/', $reference, $matches)) {
                $digits = $matches[1] . $matches[2] . $matches[3];
            } else {
                throw new InvalidArgumentException('La communication structurée doit contenir 12 chiffres, au format +++123/1234/12345+++.');
            }
            $check = (int) substr($digits, 0, 10) % 97 ?: 97;
            if ((int) substr($digits, 10, 2) !== $check) {
                throw new InvalidArgumentException('La clé de contrôle de la communication structurée est invalide.');
            }
            return self::format($digits);
        }
        if ($type !== 'libre') {
            throw new InvalidArgumentException('Type de communication invalide.');
        }
        if ($reference === '' || !mb_check_encoding($reference, 'UTF-8') || mb_strlen($reference, 'UTF-8') > 140 || preg_match('/[\x00-\x1f\x7f]/', $reference)) {
            throw new InvalidArgumentException('La communication libre doit contenir entre 1 et 140 caractères, sans caractères de contrôle.');
        }
        return $reference;
    }

    private static function format(string $digits): string
    {
        return '+++' . substr($digits, 0, 3) . '/' . substr($digits, 3, 4) . '/' . substr($digits, 7, 5) . '+++';
    }

    public static function invoice(array $invoice): string
    {
        return (string) (($invoice['communication_paiement'] ?? null) ?: $invoice['numero']);
    }

    public static function isBelgianStructured(array $invoice): bool
    {
        return ($invoice['communication_type'] ?? null) === 'structuree' && !empty($invoice['communication_paiement']);
    }
}
