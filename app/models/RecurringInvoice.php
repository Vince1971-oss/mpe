<?php

class RecurringInvoice extends Model
{
    protected string $table = 'recurring_invoices';
    protected bool $soft = false;
    protected string $select = "t.*, COALESCE(NULLIF(c.societe,''), CONCAT_WS(' ', c.prenom, c.nom)) AS client_label, p.nom AS product_nom, c.deleted_at AS client_deleted, p.deleted_at AS product_deleted";
    protected string $joins = 'JOIN clients c ON c.id = t.client_id JOIN products p ON p.id = t.product_id';
    protected string $defaultOrder = 't.actif DESC, t.prochaine_echeance, t.nom';

    public function insert(array $data): int
    {
        return PaymentReference::withAllocationLock(function () use ($data): int {
            $this->checkInvoiceReference($data['communication_paiement']);
            return parent::insert($data);
        });
    }

    public function update($id, array $data): void
    {
        if (!array_key_exists('communication_paiement', $data)) {
            parent::update($id, $data);
            return;
        }
        PaymentReference::withAllocationLock(function () use ($id, $data): void {
            $existing = Database::one('SELECT communication_paiement FROM recurring_invoices WHERE id = ?', [$id]);
            if (!$existing || $existing['communication_paiement'] !== $data['communication_paiement']) {
                $this->checkInvoiceReference($data['communication_paiement']);
            }
            parent::update($id, $data);
        });
    }

    private function checkInvoiceReference(string $reference): void
    {
        if (Database::value('SELECT id FROM factures WHERE communication_paiement = ? LIMIT 1', [$reference])) {
            throw new PDOException('Cette communication est déjà utilisée par une facture.', 23000);
        }
    }
}
