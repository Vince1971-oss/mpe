<?php

class DashboardController extends Controller
{
    public function indexAction(): void
    {
        NotificationService::sync(current_user()['id']);
        $m1 = date('Y-m-01');
        $m2 = date('Y-m-01', strtotime('+1 month'));
        $ca = Database::value("SELECT COALESCE(SUM(montant_ht),0) FROM factures WHERE deleted_at IS NULL AND statut <> 'brouillon' AND date_facture >= ? AND date_facture < ?", [$m1, $m2]);
        $dep = Database::value('SELECT COALESCE(SUM(montant - montant_tva),0) FROM expenses WHERE deleted_at IS NULL AND date_depense >= ? AND date_depense < ?', [$m1, $m2]);
        $unpaid = Database::one("SELECT COUNT(*) n, COALESCE(SUM(f.montant_ttc - (SELECT COALESCE(SUM(p.montant),0) FROM paiements p WHERE p.facture_id = f.id AND p.deleted_at IS NULL)),0) total
            FROM factures f WHERE f.deleted_at IS NULL AND f.statut IN ('envoyee','partielle','impayee')");
        $devis = Database::one("SELECT COUNT(*) n, COALESCE(SUM(montant_ttc),0) total FROM devis WHERE deleted_at IS NULL AND statut = 'envoye'");
        $tasksCount = (new Task())->count("t.statut <> 'termine'");
        $tasks = (new Task())->all("t.statut <> 'termine'", [], null, 6);
        $logs = Database::all("SELECT l.*, CONCAT_WS(' ', u.prenom, u.nom) AS user_label FROM logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 10");

        $this->render('dashboard/index', compact('ca', 'dep', 'unpaid', 'devis', 'tasksCount', 'tasks', 'logs'));
    }
}
