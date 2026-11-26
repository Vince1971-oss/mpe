<?php

class ReportsController extends Controller
{
    private const MONTHS = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    private const INVOICED = "deleted_at IS NULL AND statut <> 'brouillon'";

    private function year(): int
    {
        $y = (int) $this->get('year', date('Y'));
        return $y >= 2000 && $y <= 2100 ? $y : (int) date('Y');
    }

    public function indexAction(): void
    {
        $this->redirect('reports/ca');
    }

    private function monthly(string $sql, int $year, int $cols): array
    {
        $out = [];
        foreach (Database::all($sql, [$year]) as $r) {
            $out[(int) $r['m']] = array_values(array_slice($r, 1, $cols));
        }
        return $out;
    }

    public function caAction(): void
    {
        $y = $this->year();
        $data = $this->monthly('SELECT MONTH(date_facture) m, SUM(montant_ht), SUM(montant_tva), SUM(montant_ttc), COUNT(*) FROM factures WHERE ' . self::INVOICED . ' AND YEAR(date_facture) = ? GROUP BY m', $y, 4);
        $rows = [];
        $tot = [0, 0, 0, 0];
        for ($m = 1; $m <= 12; $m++) {
            $d = $data[$m] ?? [0, 0, 0, 0];
            foreach ($d as $i => $v) {
                $tot[$i] += $v;
            }
            $rows[] = [self::MONTHS[$m], money($d[0]), money($d[1]), money($d[2]), (int) $d[3]];
        }
        $clients = Database::all("SELECT COALESCE(NULLIF(c.societe,''), CONCAT_WS(' ', c.prenom, c.nom)) label, SUM(f.montant_ht) ht, COUNT(*) n
            FROM factures f JOIN clients c ON c.id = f.client_id WHERE f.deleted_at IS NULL AND f.statut <> 'brouillon' AND YEAR(f.date_facture) = ?
            GROUP BY c.id ORDER BY ht DESC LIMIT 10", [$y]);
        $this->render('reports/report', [
            'name' => 'ca', 'title' => "Chiffre d'affaires", 'year' => $y,
            'cards' => ['CA HT' => money($tot[0]), 'TVA' => money($tot[1]), 'CA TTC' => money($tot[2]), 'Factures' => (int) $tot[3]],
            'tables' => [
                ['title' => 'Par mois', 'head' => ['Mois', 'HT', 'TVA', 'TTC', 'Factures'], 'rows' => $rows,
                    'foot' => ['Total', money($tot[0]), money($tot[1]), money($tot[2]), (int) $tot[3]]],
                ['title' => 'Meilleurs clients (HT)', 'head' => ['Client', 'HT', 'Factures'],
                    'rows' => array_map(fn($c) => [$c['label'], money($c['ht']), $c['n']], $clients)],
            ],
            'chart' => array_map(fn($r) => (float) str_replace([' ', ',', '€'], ['', '.', ''], $r[1]), $rows),
        ]);
    }

    public function depensesAction(): void
    {
        $y = $this->year();
        $data = $this->monthly('SELECT MONTH(date_depense) m, SUM(montant - montant_tva), SUM(montant_tva), SUM(montant), COUNT(*) FROM expenses WHERE deleted_at IS NULL AND YEAR(date_depense) = ? GROUP BY m', $y, 4);
        $rows = [];
        $tot = [0, 0, 0, 0];
        for ($m = 1; $m <= 12; $m++) {
            $d = $data[$m] ?? [0, 0, 0, 0];
            foreach ($d as $i => $v) {
                $tot[$i] += $v;
            }
            $rows[] = [self::MONTHS[$m], money($d[0]), money($d[1]), money($d[2]), (int) $d[3]];
        }
        $cats = Database::all('SELECT CONCAT_WS(\' › \', cp.nom, c.nom) AS nom, SUM(e.montant - e.montant_tva) ht, SUM(e.montant_tva) tva, SUM(e.montant) ttc, COUNT(*) n FROM expenses e JOIN categories c ON c.id = e.category_id LEFT JOIN categories cp ON cp.id = c.parent_id
            WHERE e.deleted_at IS NULL AND YEAR(e.date_depense) = ? GROUP BY c.id ORDER BY ttc DESC', [$y]);
        $this->render('reports/report', [
            'name' => 'depenses', 'title' => 'Dépenses', 'year' => $y,
            'cards' => ['Dépenses HT' => money($tot[0]), 'TVA déductible' => money($tot[1]), 'Dépenses TTC' => money($tot[2]), 'Nombre' => (int) $tot[3]],
            'tables' => [
                ['title' => 'Par mois', 'head' => ['Mois', 'HT', 'TVA', 'TTC', 'Nombre'], 'rows' => $rows,
                    'foot' => ['Total', money($tot[0]), money($tot[1]), money($tot[2]), (int) $tot[3]]],
                ['title' => 'Par catégorie', 'head' => ['Catégorie', 'HT', 'TVA', 'TTC', 'Nombre'],
                    'rows' => array_map(fn($c) => [$c['nom'], money($c['ht']), money($c['tva']), money($c['ttc']), $c['n']], $cats)],
            ],
            'chart' => array_map(fn($r) => (float) str_replace([' ', ',', '€'], ['', '.', ''], $r[1]), $rows),
        ]);
    }

    public function beneficeAction(): void
    {
        $y = $this->year();
        $ca = $this->monthly('SELECT MONTH(date_facture) m, SUM(montant_ht) FROM factures WHERE ' . self::INVOICED . ' AND YEAR(date_facture) = ? GROUP BY m', $y, 1);
        $dep = $this->monthly('SELECT MONTH(date_depense) m, SUM(montant - montant_tva) FROM expenses WHERE deleted_at IS NULL AND YEAR(date_depense) = ? GROUP BY m', $y, 1);
        $rows = [];
        $chart = [];
        $tc = $td = 0;
        for ($m = 1; $m <= 12; $m++) {
            $c = (float) ($ca[$m][0] ?? 0);
            $d = (float) ($dep[$m][0] ?? 0);
            $tc += $c;
            $td += $d;
            $rows[] = [self::MONTHS[$m], money($c), money($d), money($c - $d)];
            $chart[] = $c - $d;
        }
        $this->render('reports/report', [
            'name' => 'benefice', 'title' => 'Bénéfice', 'year' => $y,
            'cards' => ['CA HT' => money($tc), 'Dépenses' => money($td), 'Bénéfice' => money($tc - $td)],
            'tables' => [['title' => 'Par mois (CA HT − dépenses HT)', 'head' => ['Mois', 'CA HT', 'Dépenses', 'Bénéfice'], 'rows' => $rows,
                'foot' => ['Total', money($tc), money($td), money($tc - $td)]]],
            'chart' => $chart,
        ]);
    }

    public function tvaAction(): void
    {
        $y = $this->year();
        $sql = "SELECT QUARTER(f.date_facture) q, l.taux_tva taux, SUM(l.montant_ht) base, SUM(ROUND(l.montant_ht * l.taux_tva / 100, 2)) tva
            FROM factures_lignes l JOIN factures f ON f.id = l.facture_id
            WHERE f.deleted_at IS NULL AND f.statut <> 'brouillon' AND YEAR(f.date_facture) = ? GROUP BY q, l.taux_tva ORDER BY q, l.taux_tva";
        $rows = [];
        $perQ = [];
        $tb = $tt = 0;
        foreach (Database::all($sql, [$y]) as $r) {
            $rows[] = ['T' . $r['q'], num($r['taux']) . ' %', money($r['base']), money($r['tva'])];
            $perQ[$r['q']] = ($perQ[$r['q']] ?? 0) + $r['tva'];
            $tb += $r['base'];
            $tt += $r['tva'];
        }
        $deduct = [];
        foreach (Database::all('SELECT QUARTER(date_depense) q, SUM(montant_tva) tva FROM expenses WHERE deleted_at IS NULL AND YEAR(date_depense) = ? GROUP BY q', [$y]) as $r) {
            $deduct[$r['q']] = (float) $r['tva'];
        }
        $td = array_sum($deduct);
        $qrows = [];
        for ($q = 1; $q <= 4; $q++) {
            $c = (float) ($perQ[$q] ?? 0);
            $d = $deduct[$q] ?? 0;
            $qrows[] = ['Trimestre ' . $q, money($c), money($d), money($c - $d)];
        }
        $this->render('reports/report', [
            'name' => 'tva', 'title' => 'TVA', 'year' => $y,
            'cards' => ['TVA collectée' => money($tt), 'TVA déductible' => money($td), 'TVA à payer' => money($tt - $td)],
            'tables' => [
                ['title' => 'Par trimestre', 'head' => ['Période', 'Collectée', 'Déductible', 'Solde'], 'rows' => $qrows,
                    'foot' => ['Total', money($tt), money($td), money($tt - $td)]],
                ['title' => 'TVA collectée par taux', 'head' => ['Trimestre', 'Taux', 'Base HT', 'TVA'], 'rows' => $rows],
            ],
            'note' => 'Collectée : factures émises (hors brouillons). Déductible : TVA contenue dans les dépenses encodées.',
        ]);
    }

    public function exportAction(): void
    {
        $year = $this->year();
        $quarter = (int) $this->get('quarter', ceil((int) date('n') / 3));
        if ($quarter < 1 || $quarter > 4) {
            $quarter = 1;
        }
        try {
            VatExportService::download($year, $quarter);
        } catch (Throwable $e) {
            error_log('Export TVA : ' . $e->getMessage());
            $this->abort(500, 'Impossible de générer l’export TVA.');
        }
    }
}
