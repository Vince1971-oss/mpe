<?php

class TrashController extends Controller
{
    protected array $roles = ['admin'];

    private const TABLES = [
        'clients' => ['Clients', "COALESCE(NULLIF(societe,''), nom)"],
        'fournisseurs' => ['Fournisseurs', 'societe'],
        'products' => ['Produits', 'nom'],
        'devis' => ['Devis', 'numero'],
        'factures' => ['Factures', 'numero'],
        'paiements' => ['Paiements', "CONCAT('Paiement #', id, ' – ', montant, ' €')"],
        'expenses' => ['Dépenses', "CONCAT(date_depense, ' – ', montant, ' €')"],
        'tasks' => ['Tâches', 'titre'],
        'documents' => ['Documents', 'nom_fichier'],
        'users' => ['Utilisateurs', "CONCAT_WS(' ', prenom, nom)"],
    ];

    public function indexAction(): void
    {
        $groups = [];
        foreach (self::TABLES as $table => [$label, $expr]) {
            $rows = Database::all("SELECT id, $expr AS label, deleted_at FROM `$table` WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC");
            if ($rows) {
                $groups[$table] = ['label' => $label, 'rows' => $rows];
            }
        }
        $this->render('admin/trash', ['groups' => $groups]);
    }

    public function restoreAction(): void
    {
        [$table, $id] = $this->target();
        Database::query("UPDATE `$table` SET deleted_at = NULL WHERE id = ?", [$id]);
        Logger::log('corbeille', 'restauration', "$table #$id");
        flash('success', 'Élément restauré.');
        $this->redirect('trash');
    }

    public function purgeAction(): void
    {
        [$table, $id] = $this->target();
        try {
            if ($table === 'documents') {
                $path = Database::value('SELECT chemin FROM documents WHERE id = ? AND deleted_at IS NOT NULL', [$id]);
            }
            $n = Database::query("DELETE FROM `$table` WHERE id = ? AND deleted_at IS NOT NULL", [$id])->rowCount();
            if ($n && !empty($path)) {
                @unlink(ROOT . '/storage/documents/' . basename($path));
            }
            Logger::log('corbeille', 'suppression définitive', "$table #$id");
            flash('success', 'Élément supprimé définitivement.');
        } catch (PDOException $e) {
            flash('danger', "Suppression définitive impossible : l'élément est référencé ailleurs.");
        }
        $this->redirect('trash');
    }

    private function target(): array
    {
        $table = (string) $this->post('table');
        if (!isset(self::TABLES[$table])) {
            $this->abort(404);
        }
        return [$table, (int) $this->post('id')];
    }
}
