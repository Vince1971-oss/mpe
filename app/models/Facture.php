<?php

class Facture extends SalesDoc
{
    protected string $table = 'factures';
    protected string $linesTable = 'factures_lignes';
    protected string $fk = 'facture_id';
    protected string $prefix = 'FAC';
    protected string $select = "t.*, COALESCE(NULLIF(c.societe,''), CONCAT_WS(' ', c.prenom, c.nom)) AS client_label,
        (SELECT COALESCE(SUM(p.montant),0) FROM paiements p WHERE p.facture_id = t.id AND p.deleted_at IS NULL) AS paye";
    protected string $defaultOrder = 't.date_facture DESC, t.id DESC';

    public function saveWithLines(?int $id, array $head, array $lines, ?float $preservedDiscountRate = null): int
    {
        if ($id || array_key_exists('communication_paiement', $head)) {
            return parent::saveWithLines($id, $head, $lines, $preservedDiscountRate);
        }
        if (Database::pdo()->inTransaction()) {
            throw new RuntimeException('La création d’une facture classique doit démarrer sa propre transaction.');
        }
        return PaymentReference::withAllocationLock(function () use ($head, $lines, $preservedDiscountRate): int {
            $head['communication_type'] = 'structuree';
            $head['communication_paiement'] = PaymentReference::allocate();
            return parent::saveWithLines(null, $head, $lines, $preservedDiscountRate);
        });
    }

    /** Re-derive the status from the payments. */
    public function refreshStatus(int $id): void
    {
        $f = $this->find($id);
        if (!$f || in_array($f['statut'], ['brouillon'], true)) {
            return;
        }
        $paid = (float) $f['paye'];
        if ($paid >= (float) $f['montant_ttc'] && $paid > 0) {
            $new = 'payee';
        } elseif ($paid > 0) {
            $new = 'partielle';
        } else {
            $new = ($f['date_echeance'] && $f['date_echeance'] < date('Y-m-d')) ? 'impayee' : 'envoyee';
        }
        if ($new !== $f['statut']) {
            $this->update($id, ['statut' => $new]);
            Logger::status('facture', $id, $f['statut'], $new, 'Mise à jour automatique (paiements)');
        }
    }
}
