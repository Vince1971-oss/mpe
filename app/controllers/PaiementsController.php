<?php

class PaiementsController extends Controller
{
    private const MODES = ['especes' => 'Espèces', 'virement' => 'Virement', 'carte' => 'Carte', 'cheque' => 'Chèque', 'paypal' => 'PayPal'];

    public function indexAction(): void
    {
        $q = trim((string) $this->get('q', ''));
        $where = '';
        $params = [];
        if ($q !== '') {
            $where = 'f.numero LIKE ? OR c.societe LIKE ? OR c.nom LIKE ? OR t.reference_paiement LIKE ?';
            $params = array_fill(0, 4, "%$q%");
        }
        $res = (new Paiement())->paginate($where, $params, $this->page());
        $this->render('suivi/paiements', ['res' => $res, 'q' => $q, 'modes' => self::MODES]);
    }

    public function createAction(): void
    {
        $facture = null;
        if ($fid = (int) ($this->get('facture_id') ?: $this->post('facture_id'))) {
            $facture = (new Facture())->find($fid);
        }
        $errors = [];
        if ($this->isPost()) {
            $facture = $this->found($facture);
            $montant = (float) str_replace(',', '.', (string) $this->post('montant'));
            $date = (string) $this->post('date_paiement');
            $mode = (string) $this->post('mode_paiement');
            $reste = round($facture['montant_ttc'] - $facture['paye'], 2);
            if ($facture['statut'] === 'brouillon') {
                $errors[] = 'Envoyez la facture avant d\'enregistrer un paiement.';
            }
            if ($montant <= 0) {
                $errors[] = 'Le montant doit être positif.';
            } elseif ($montant > $reste + 0.001) {
                $errors[] = 'Le montant dépasse le solde restant (' . money($reste) . ').';
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $errors[] = 'Date invalide.';
            }
            if (!isset(self::MODES[$mode])) {
                $errors[] = 'Mode de paiement invalide.';
            }
            if (!$errors) {
                $id = (new Paiement())->insert([
                    'facture_id' => $facture['id'], 'date_paiement' => $date, 'montant' => $montant, 'mode_paiement' => $mode,
                    'reference_paiement' => trim((string) $this->post('reference_paiement')) ?: null,
                    'commentaire' => trim((string) $this->post('commentaire')) ?: null,
                ]);
                (new Facture())->refreshStatus($facture['id']);
                Logger::log('paiements', 'création', "#$id " . money($montant) . ' sur ' . $facture['numero']);
                flash('success', 'Paiement enregistré.');
                $this->redirect('factures/show', ['id' => $facture['id']]);
            }
            $_SESSION['old'] = $_POST;
        }
        $open = (new Facture())->all("t.statut IN ('envoyee','partielle','impayee')", [], 't.date_facture DESC');
        $this->render('suivi/paiement_form', ['facture' => $facture, 'open' => $open, 'modes' => self::MODES, 'errors' => $errors]);
    }

    public function deleteAction(): void
    {
        $this->requireManager();
        $p = $this->found((new Paiement())->find((int) $this->post('id')));
        (new Paiement())->delete($p['id']);
        (new Facture())->refreshStatus((int) $p['facture_id']);
        Logger::log('paiements', 'suppression', '#' . $p['id'] . ' ' . $p['facture_numero']);
        flash('success', 'Paiement déplacé dans la corbeille.');
        $this->redirect('factures/show', ['id' => $p['facture_id']]);
    }
}
