<?php

class DevisController extends SalesController
{
    protected string $route = 'devis';
    protected string $title = 'Devis';
    protected string $singular = 'devis';
    protected string $modelClass = Devis::class;
    protected string $dateField = 'date_devis';
    protected string $dueField = 'date_validite';
    protected string $histType = 'devis';
    protected array $statuses = ['brouillon' => 'Brouillon', 'envoye' => 'Envoyé', 'accepte' => 'Accepté', 'refuse' => 'Refusé', 'expire' => 'Expiré'];
    protected string $sentStatus = 'envoye';
    protected array $manualStatuses = ['brouillon', 'envoye', 'accepte', 'refuse', 'expire'];

    protected function editBlockedReason(array $doc): ?string
    {
        $n = Database::value('SELECT COUNT(*) FROM factures WHERE devis_id = ? AND deleted_at IS NULL', [$doc['id']]);
        return $n ? 'Ce devis a déjà été facturé : modification impossible.' : null;
    }

    public function convertAction(): void
    {
        $id = (int) $this->post('id');
        $devis = $this->found($this->model()->find($id));
        if (Database::value('SELECT COUNT(*) FROM factures WHERE devis_id = ? AND deleted_at IS NULL', [$id])) {
            flash('warning', 'Ce devis a déjà une facture.');
            $this->redirect('devis/show', ['id' => $id]);
        }
        $lines = array_map([SalesDoc::class, 'lineBeforeDocumentDiscount'], $this->model()->lines($id));
        $subtotal = array_sum(array_column($lines, 'montant_ht'));
        $fid = (new Facture())->saveWithLines(null, [
            'client_id' => $devis['client_id'], 'devis_id' => $id, 'date_facture' => date('Y-m-d'),
            'date_echeance' => date('Y-m-d', strtotime('+30 days')), 'statut' => 'brouillon',
            'remise_taux' => $devis['remise_taux'], 'remise_montant' => $devis['remise_montant'],
            'remise_net' => round($subtotal - (float) $devis['remise_montant'], 2),
            'type_operation' => $devis['type_operation'],
        ], $lines, (float) $devis['remise_taux']);
        Logger::status('facture', $fid, null, 'brouillon', 'Créée depuis le devis ' . $devis['numero']);
        if ($devis['statut'] !== 'accepte') {
            $this->model()->update($id, ['statut' => 'accepte']);
            Logger::status('devis', $id, $devis['statut'], 'accepte', 'Conversion en facture');
        }
        Logger::log('devis', 'conversion', $devis['numero'] . ' → facture #' . $fid);
        flash('success', 'Facture créée à partir du devis.');
        $this->redirect('factures/show', ['id' => $fid]);
    }

    protected function showData(array $doc): array
    {
        return parent::showData($doc) + [
            'facture' => Database::one('SELECT id, numero FROM factures WHERE devis_id = ? AND deleted_at IS NULL', [$doc['id']]),
        ];
    }
}
