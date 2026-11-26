<?php

class Paiement extends Model
{
    protected string $table = 'paiements';
    protected string $select = "t.*, f.numero AS facture_numero, COALESCE(NULLIF(c.societe,''), CONCAT_WS(' ', c.prenom, c.nom)) AS client_label";
    protected string $joins = 'JOIN factures f ON f.id = t.facture_id JOIN clients c ON c.id = f.client_id';
    protected string $defaultOrder = 't.date_paiement DESC, t.id DESC';

    public function forFacture(int $factureId): array
    {
        return $this->all('t.facture_id = ?', [$factureId], 't.date_paiement ASC, t.id ASC');
    }
}
