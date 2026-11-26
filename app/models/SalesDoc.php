<?php

abstract class SalesDoc extends Model
{
    protected string $linesTable;
    protected string $fk;
    protected string $prefix;
    protected string $joins = 'JOIN clients c ON c.id = t.client_id';

    public function lines(int $id): array
    {
        return Database::all("SELECT * FROM {$this->linesTable} WHERE {$this->fk} = ? ORDER BY id", [$id]);
    }

    public static function totals(array $lines): array
    {
        $ht = $tva = 0.0;
        foreach ($lines as $l) {
            $lht = round((float) $l['montant_ht'], 2);
            $ht += $lht;
            $tva += round($lht * $l['taux_tva'] / 100, 2);
        }
        return ['montant_ht' => round($ht, 2), 'montant_tva' => round($tva, 2), 'montant_ttc' => round($ht + $tva, 2)];
    }

    public static function discount(float $base, float $rate, ?float $net): array
    {
        $base = round(max(0, $base), 2);
        if ($net !== null) {
            $net = min($base, max(0, round($net, 2)));
            $amount = round($base - $net, 2);
            $rate = $base > 0 ? round($amount / $base * 100, 2) : 0;
        } else {
            $rate = min(100, max(0, round($rate, 2)));
            $amount = round($base * $rate / 100, 2);
            $net = round($base - $amount, 2);
        }
        return ['taux' => $rate, 'montant' => $amount, 'net' => $net];
    }

    public static function lineWithDiscount(array $line): array
    {
        $base = round((float) $line['quantite'] * (float) $line['prix_unitaire'], 2);
        $discount = self::discount($base, (float) ($line['remise_taux'] ?? 0), isset($line['remise_net']) ? (float) $line['remise_net'] : null);
        $line['remise_taux'] = $discount['taux'];
        $line['remise_montant'] = $discount['montant'];
        $line['montant_ht'] = $discount['net'];
        return $line;
    }

    public static function lineBeforeDocumentDiscount(array $line): array
    {
        return [
            'product_id' => $line['product_id'],
            'description' => $line['description'],
            'quantite' => $line['quantite'],
            'prix_unitaire' => $line['prix_unitaire'],
            'taux_tva' => $line['taux_tva'],
            'remise_taux' => $line['remise_taux'],
            'remise_montant' => $line['remise_montant'],
            'montant_ht' => round((float) $line['quantite'] * (float) $line['prix_unitaire'], 2) - (float) $line['remise_montant'],
        ];
    }

    /** Must be called inside a transaction (locks the last number of the year). */
    protected function nextNumber(): string
    {
        $pfx = $this->prefix . '-' . date('Y') . '-';
        $last = Database::value("SELECT numero FROM {$this->table} WHERE numero LIKE ? ORDER BY numero DESC LIMIT 1 FOR UPDATE", [$pfx . '%']);
        $n = $last ? (int) substr($last, strlen($pfx)) + 1 : 1;
        return $pfx . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public function saveWithLines(?int $id, array $head, array $lines, ?float $preservedDiscountRate = null): int
    {
        $pdo = Database::pdo();
        $ownTransaction = !$pdo->inTransaction();
        if ($ownTransaction) {
            $pdo->beginTransaction();
        }
        try {
            $lines = array_map(fn($line) => isset($line['montant_ht']) ? $line : self::lineWithDiscount($line), $lines);
            $head += self::totals($lines);
            $subtotal = (float) $head['montant_ht'];
            $headDiscount = self::discount($subtotal, (float) ($head['remise_taux'] ?? 0), isset($head['remise_net']) ? (float) $head['remise_net'] : null);
            $head['remise_taux'] = $preservedDiscountRate ?? $headDiscount['taux'];
            $head['remise_montant'] = $headDiscount['montant'];
            unset($head['remise_net']);
            if ($headDiscount['montant'] > 0 && $subtotal > 0) {
                foreach ($lines as &$line) {
                    $share = (float) $line['montant_ht'] / $subtotal;
                    $line['montant_ht'] = round((float) $line['montant_ht'] - $headDiscount['montant'] * $share, 2);
                }
                unset($line);
                $head = array_merge($head, self::totals($lines));
            }
            if ($id) {
                $this->update($id, $head);
                Database::query("DELETE FROM {$this->linesTable} WHERE {$this->fk} = ?", [$id]);
            } else {
                $head['numero'] = $this->nextNumber();
                $id = $this->insert($head);
            }
            $st = $pdo->prepare("INSERT INTO {$this->linesTable} ({$this->fk}, product_id, description, quantite, prix_unitaire, taux_tva, montant_ht, remise_taux, remise_montant) VALUES (?,?,?,?,?,?,?,?,?)");
            foreach ($lines as $l) {
                $st->execute([$id, $l['product_id'], $l['description'], $l['quantite'], $l['prix_unitaire'], $l['taux_tva'], $l['montant_ht'], $l['remise_taux'], $l['remise_montant']]);
            }
            if ($ownTransaction) {
                $pdo->commit();
            }
            return $id;
        } catch (Throwable $e) {
            if ($ownTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
