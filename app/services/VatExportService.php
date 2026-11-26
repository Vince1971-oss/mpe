<?php

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class VatExportService
{
    private const GRID_LABELS = [
        '00' => 'Opérations sans TVA / exonérées à contrôler',
        '01' => 'Opérations soumises à 6 %',
        '02' => 'Opérations soumises à 12 %',
        '03' => 'Opérations soumises à 21 %',
        '44' => 'Services intracommunautaires',
        '46' => 'Livraisons intracommunautaires de biens',
        '47' => 'Exportations / opérations hors UE',
        '54' => 'TVA due sur opérations de sortie',
        '55' => 'Autre TVA due / autoliquidation à contrôler',
        '59' => 'TVA déductible',
        '81' => 'Achats de marchandises et biens',
        '82' => 'Achats de services et frais',
        '83' => 'Achats de biens d’investissement',
        '71' => 'Solde estimé à payer',
    ];

    public static function download(int $year, int $quarter): void
    {
        $autoload = ROOT . '/vendor/autoload.php';
        if (!class_exists(Spreadsheet::class) && is_file($autoload)) {
            require_once $autoload;
        }
        if (!class_exists(Spreadsheet::class)) {
            throw new RuntimeException('La dépendance Excel est indisponible. Exécutez composer install.');
        }

        $from = sprintf('%04d-%02d-01', $year, (($quarter - 1) * 3) + 1);
        $to = date('Y-m-d', strtotime($from . ' +3 months'));
        $data = self::data($from, $to);
        $book = new Spreadsheet();
        $book->removeSheetByIndex(0);
        self::sheet($book, 'Synthèse TVA', self::summaryRows($year, $quarter, $data));
        self::sheet($book, 'Ventes par taux', $data['sales']);
        self::sheet($book, 'Achats déductibles', $data['purchases']);
        self::sheet($book, 'Listing intracom', $data['intracom']);
        self::sheet($book, 'Listing annuel clients', $data['annual']);
        self::sheet($book, 'Contrôles', [
            ['Contrôle', 'Résultat'],
            ['Période', $from . ' au ' . date('Y-m-d', strtotime($to . ' -1 day'))],
            ['Avertissement', 'Ce classeur est préparatoire : vérifiez les grilles, les régimes et les corrections dans Intervat avant dépôt.'],
            ['Clients sans numéro TVA', (int) $data['missingVatClients']],
            ['Opérations intracom sans numéro TVA client', (int) $data['missingIntracomVat']],
        ]);

        $filename = sprintf('export_tva_%04d_T%d.xlsx', $year, $quarter);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
        (new Xlsx($book))->save('php://output');
        exit;
    }

    private static function data(string $from, string $to): array
    {
        $sales = [['N° facture', 'Date', 'Client', 'N° TVA client', 'Opération', 'Taux', 'Base HT', 'TVA']];
        $grids = array_fill_keys(array_keys(self::GRID_LABELS), 0.0);
        $intracom = [];
        $annual = [];
        $missingVatClients = 0;
        $missingIntracomVat = 0;
        $rows = Database::all(
            "SELECT f.numero, f.date_facture, f.type_operation, c.societe, c.nom, c.prenom, c.numero_tva, c.pays, c.assujetti_tva,
                    l.taux_tva, SUM(l.montant_ht) base, SUM(ROUND(l.montant_ht * l.taux_tva / 100, 2)) tva
             FROM factures f
             JOIN factures_lignes l ON l.facture_id = f.id
             JOIN clients c ON c.id = f.client_id
             WHERE f.deleted_at IS NULL AND f.statut <> 'brouillon'
               AND f.date_facture >= ? AND f.date_facture < ?
             GROUP BY f.id, l.taux_tva
             ORDER BY f.date_facture, f.numero",
            [$from, $to]
        );
        foreach ($rows as $r) {
            $operation = (string) $r['type_operation'];
            $rate = (float) $r['taux_tva'];
            $base = (float) $r['base'];
            $vat = (float) $r['tva'];
            $label = trim((string) ($r['societe'] ?: trim($r['prenom'] . ' ' . $r['nom'])));
            $sales[] = [$r['numero'], $r['date_facture'], $label, $r['numero_tva'] ?: '', $operation, $rate, $base, $vat];
            $grid = self::salesGrid($operation, $rate);
            $grids[$grid] += $base;
            if ($grid === '01' || $grid === '02' || $grid === '03') {
                $grids['54'] += $vat;
            }
            if (in_array($operation, ['intracom_goods', 'intracom_services'], true)) {
                if (!$r['numero_tva'] || strtoupper(substr((string) $r['numero_tva'], 0, 2)) === 'BE') {
                    $missingIntracomVat++;
                } else {
                    $code = $operation === 'intracom_goods' ? 'L' : 'S';
                    $key = $r['numero_tva'] . '|' . $code;
                    $intracom[$key] = ($intracom[$key] ?? ['numero_tva' => $r['numero_tva'], 'code' => $code, 'montant' => 0]);
                    $intracom[$key]['montant'] += $base;
                }
            } elseif ($r['numero_tva'] && strtoupper(substr((string) $r['numero_tva'], 0, 2)) === 'BE' && (int) $r['assujetti_tva'] === 1) {
                $key = $r['numero_tva'];
                $annual[$key] = ($annual[$key] ?? ['numero_tva' => $key, 'client' => $label, 'montant' => 0]);
                $annual[$key]['montant'] += $base;
            } else {
                $missingVatClients++;
            }
        }
        $annual = [];
        $yearFrom = substr($from, 0, 4) . '-01-01';
        $yearTo = date('Y-m-d', strtotime($yearFrom . ' +1 year'));
        foreach (Database::all(
            "SELECT c.numero_tva, c.societe, c.nom, c.prenom, SUM(l.montant_ht) montant
             FROM factures f
             JOIN factures_lignes l ON l.facture_id = f.id
             JOIN clients c ON c.id = f.client_id
             WHERE f.deleted_at IS NULL AND f.statut <> 'brouillon'
               AND f.type_operation = 'national' AND c.assujetti_tva = 1
               AND c.numero_tva LIKE 'BE%' AND f.date_facture >= ? AND f.date_facture < ?
             GROUP BY c.id, c.numero_tva, c.societe, c.nom, c.prenom
             ORDER BY c.numero_tva",
            [$yearFrom, $yearTo]
        ) as $r) {
            $annual[] = [
                'numero_tva' => $r['numero_tva'],
                'client' => trim((string) ($r['societe'] ?: trim($r['prenom'] . ' ' . $r['nom']))),
                'montant' => (float) $r['montant'],
            ];
        }

        $purchases = [['Date', 'Fournisseur', 'N° TVA fournisseur', 'Grille', 'Taux', 'Montant TTC', 'TVA déductible']];
        $purchaseTotals = ['81' => 0.0, '82' => 0.0, '83' => 0.0];
        foreach (Database::all(
            "SELECT e.date_depense, e.grille_tva, e.taux_tva, e.montant, e.montant_tva, f.societe, f.numero_tva
             FROM expenses e LEFT JOIN fournisseurs f ON f.id = e.fournisseur_id
             WHERE e.deleted_at IS NULL AND e.date_depense >= ? AND e.date_depense < ?
             ORDER BY e.date_depense",
            [$from, $to]
        ) as $r) {
            $grid = in_array($r['grille_tva'], ['81', '82', '83'], true) ? $r['grille_tva'] : '82';
            $purchaseTotals[$grid] += (float) $r['montant'] - (float) $r['montant_tva'];
            $grids[$grid] += (float) $r['montant'] - (float) $r['montant_tva'];
            $grids['59'] += (float) $r['montant_tva'];
            $purchases[] = [$r['date_depense'], $r['societe'] ?: '', $r['numero_tva'] ?: '', $grid, (float) $r['taux_tva'], (float) $r['montant'], (float) $r['montant_tva']];
        }
        $grids['71'] = $grids['54'] - $grids['59'];

        return [
            'grids' => $grids, 'sales' => $sales, 'purchases' => $purchases,
            'intracom' => array_merge([['N° TVA client UE', 'Code', 'Montant période']], array_map(fn($r) => [$r['numero_tva'], $r['code'], round($r['montant'], 2)], array_values($intracom))),
            'annual' => array_merge([['N° TVA client belge', 'Client', 'Montant annuel']], array_map(fn($r) => [$r['numero_tva'], $r['client'], round($r['montant'], 2)], $annual)),
            'purchaseTotals' => $purchaseTotals, 'missingVatClients' => $missingVatClients, 'missingIntracomVat' => $missingIntracomVat,
        ];
    }

    private static function summaryRows(int $year, int $quarter, array $data): array
    {
        $rows = [['Grille', 'Libellé', 'Montant base / TVA']];
        foreach (self::GRID_LABELS as $grid => $label) {
            $rows[] = [$grid, $label, round($data['grids'][$grid] ?? 0, 2)];
        }
        array_unshift($rows, ['Préparation déclaration TVA belge', sprintf('%d - trimestre %d', $year, $quarter), '']);
        return $rows;
    }

    private static function salesGrid(string $operation, float $rate): string
    {
        return match ($operation) {
            'intracom_goods' => '46',
            'intracom_services' => '44',
            'export_goods' => '47',
            'other_exempt' => '00',
            default => match ((int) $rate) {
                6 => '01', 12 => '02', 21 => '03', default => '00',
            },
        };
    }

    private static function sheet(Spreadsheet $book, string $title, array $rows): void
    {
        $sheet = $book->createSheet();
        $sheet->setTitle(substr($title, 0, 31));
        foreach ($rows as $r => $row) {
            foreach (array_values($row) as $c => $value) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($c + 1) . ($r + 1), $value);
            }
        }
        $lastColumn = $sheet->getHighestColumn();
        $sheet->getStyle('A1:' . $lastColumn . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . $lastColumn . '1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('D9EAF7');
        $sheet->getStyle('A1:' . $lastColumn . $sheet->getHighestRow())->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->freezePane('A2');
    }
}
