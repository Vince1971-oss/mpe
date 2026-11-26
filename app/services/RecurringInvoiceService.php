<?php

final class RecurringInvoiceService
{
    public static function processDue(string $today, int $limit = 5): array
    {
        $created = 0;
        $errors = [];
        $excluded = [];
        for ($i = 0; $i < $limit; $i++) {
            $where = $excluded ? ' AND id NOT IN (' . implode(',', array_fill(0, count($excluded), '?')) . ')' : '';
            $row = Database::one("SELECT id FROM recurring_invoices WHERE actif = 1 AND prochaine_echeance <= ?
                AND (date_fin IS NULL OR prochaine_echeance <= date_fin)$where ORDER BY prochaine_echeance, id LIMIT 1", [$today, ...$excluded]);
            if (!$row) {
                break;
            }
            $id = (int) $row['id'];
            try {
                if (self::processOne($id, $today)) {
                    $created++;
                }
            } catch (RuntimeException | InvalidArgumentException | PDOException $e) {
                error_log('Facturation récurrente #' . $id . ' : ' . $e->getMessage());
                $errors[] = 'Abonnement #' . $id . ' : ' . ($e instanceof PDOException ? 'erreur de base de données ; consultez les journaux.' : $e->getMessage());
                $excluded[] = $id;
            }
        }
        return ['created' => $created, 'errors' => $errors];
    }

    public static function processOne(int $id, string $today): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $row = Database::one('SELECT * FROM recurring_invoices WHERE id = ? FOR UPDATE', [$id]);
            if (!$row || !$row['actif'] || $row['prochaine_echeance'] > $today
                || ($row['date_fin'] && $row['prochaine_echeance'] > $row['date_fin'])) {
                $pdo->commit();
                return false;
            }
            $client = (new Client())->find($row['client_id']);
            if (!$client) {
                throw new RuntimeException('Client supprimé ou introuvable ; restaurez-le ou suspendez cet abonnement.');
            }
            $product = (new Product())->find($row['product_id']);
            if (!$product) {
                throw new RuntimeException('Service supprimé ou introuvable ; restaurez-le ou suspendez cet abonnement.');
            }
            $scheduled = $row['prochaine_echeance'];
            $due = (new DateTimeImmutable($today))->modify('+' . (int) $row['delai_paiement'] . ' days')->format('Y-m-d');
            $line = SalesDoc::lineWithDiscount([
                'product_id' => $row['product_id'],
                'description' => $row['description'] . "\nÉchéance du service : " . dfr($scheduled),
                'quantite' => $row['quantite'], 'prix_unitaire' => $row['prix_unitaire'],
                'taux_tva' => $row['taux_tva'], 'remise_taux' => 0,
            ]);
            $invoiceId = (new Facture())->saveWithLines(null, [
                'client_id' => $row['client_id'], 'date_facture' => $today, 'date_echeance' => $due,
                'statut' => 'brouillon', 'type_operation' => $row['type_operation'],
                'communication_type' => $row['communication_type'],
                'communication_paiement' => PaymentReference::normalize($row['communication_type'], $row['communication_paiement']),
            ], [$line]);
            Database::query('INSERT INTO recurring_invoice_occurrences (recurring_invoice_id, date_echeance, facture_id) VALUES (?,?,?)',
                [$id, $scheduled, $invoiceId]);
            $next = RecurringExpense::nextDate($row['date_debut'], $scheduled, $row['frequence']);
            Database::query('UPDATE recurring_invoices SET prochaine_echeance = ? WHERE id = ?', [$next, $id]);
            Logger::status('facture', $invoiceId, null, 'brouillon', 'Créée automatiquement pour l’échéance du ' . dfr($scheduled) . ' — abonnement #' . $id);
            $pdo->commit();
            Logger::log('factures récurrentes', 'création', 'Facture #' . $invoiceId . ' ; abonnement #' . $id);
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
