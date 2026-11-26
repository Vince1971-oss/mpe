<?php

final class InvoiceReminder
{
    public static function eligible(array $invoice, ?string $today = null): bool
    {
        return empty($invoice['deleted_at'])
            && in_array($invoice['statut'], ['envoyee', 'partielle', 'impayee'], true)
            && !empty($invoice['date_echeance'])
            && $invoice['date_echeance'] < ($today ?? date('Y-m-d'))
            && self::balance($invoice) > 0;
    }

    public static function balance(array $invoice): float
    {
        return round((float) $invoice['montant_ttc'] - (float) $invoice['paye'], 2);
    }

    public static function amounts(array $invoice, bool $includeFee): array
    {
        $balance = self::balance($invoice);
        $fee = $includeFee ? round($balance * 0.02, 2) : 0.0;
        return ['balance' => $balance, 'fee' => $fee, 'total' => round($balance + $fee, 2)];
    }

    public static function snapshot(array $invoice): string
    {
        return hash('sha256', json_encode([
            (string) $invoice['client_id'], (string) $invoice['numero'],
            (string) $invoice['date_facture'], (string) $invoice['date_echeance'],
            (string) $invoice['statut'], (string) $invoice['montant_ttc'], (string) $invoice['paye'],
            (string) ($invoice['communication_type'] ?? ''), (string) ($invoice['communication_paiement'] ?? ''),
        ], JSON_THROW_ON_ERROR));
    }
}
