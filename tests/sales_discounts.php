<?php
require dirname(__DIR__) . '/app/bootstrap.php';

class DiscountTestDoc extends SalesDoc
{
    protected string $table = 'test_discount_docs';
    protected string $linesTable = 'test_discount_lines';
    protected string $fk = 'doc_id';
    protected string $prefix = 'TEST';

    protected function nextNumber(): string
    {
        return 'TEST-' . bin2hex(random_bytes(8));
    }
}

function expectSameValue($expected, $actual, string $label): void
{
    if ((string) $expected !== (string) $actual) {
        throw new RuntimeException("$label : attendu $expected, obtenu $actual");
    }
}

$pdo = Database::pdo();
$pdo->exec('CREATE TEMPORARY TABLE test_discount_docs (
    id INT AUTO_INCREMENT PRIMARY KEY, numero VARCHAR(50), client_id INT NOT NULL,
    devis_id INT NULL, date_facture DATE NOT NULL, statut VARCHAR(20), type_operation VARCHAR(30),
    montant_ht DECIMAL(12,2), montant_tva DECIMAL(12,2), montant_ttc DECIMAL(12,2),
    remise_taux DECIMAL(5,2), remise_montant DECIMAL(12,2)
)');
$pdo->exec('CREATE TEMPORARY TABLE test_discount_lines (
    id INT AUTO_INCREMENT PRIMARY KEY, doc_id INT NOT NULL, product_id INT NULL, description TEXT,
    quantite DECIMAL(12,2), prix_unitaire DECIMAL(12,2), taux_tva DECIMAL(5,2),
    montant_ht DECIMAL(12,2), remise_taux DECIMAL(5,2), remise_montant DECIMAL(12,2)
)');

try {
    $model = new DiscountTestDoc();
    $head = [
        'client_id' => 42, 'devis_id' => 19, 'date_facture' => '2026-11-20',
        'statut' => 'brouillon', 'type_operation' => 'intracom_services',
    ];
    $line = [
        'product_id' => null, 'description' => 'Test', 'quantite' => 1,
        'prix_unitaire' => 99999.99, 'taux_tva' => 21,
        'remise_taux' => 0, 'remise_net' => 87654.32,
    ];
    $line = SalesDoc::lineWithDiscount($line);
    $id = $model->saveWithLines(null, $head + ['remise_net' => 87320.99], [$line]);
    $saved = Database::one('SELECT * FROM test_discount_docs WHERE id = ?', [$id]);
    foreach ($head as $key => $expected) {
        expectSameValue($expected, $saved[$key], $key);
    }
    expectSameValue('87320.99', $saved['montant_ht'], 'Total HT après remise');
    expectSameValue('333.33', $saved['remise_montant'], 'Remise générale');

    $savedLines = $model->lines($id);
    $copyLines = array_map([SalesDoc::class, 'lineBeforeDocumentDiscount'], $savedLines);
    $subtotal = array_sum(array_column($copyLines, 'montant_ht'));
    $copyId = $model->saveWithLines(null, $head + [
        'remise_taux' => $saved['remise_taux'],
        'remise_net' => round($subtotal - (float) $saved['remise_montant'], 2),
    ], $copyLines, (float) $saved['remise_taux']);
    $copy = Database::one('SELECT * FROM test_discount_docs WHERE id = ?', [$copyId]);
    foreach (['client_id', 'devis_id', 'date_facture', 'statut', 'type_operation', 'montant_ht', 'montant_tva', 'montant_ttc', 'remise_taux', 'remise_montant'] as $key) {
        expectSameValue($saved[$key], $copy[$key], "Conversion $key");
    }
    $copyLine = $model->lines($copyId)[0];
    foreach (['montant_ht', 'remise_taux', 'remise_montant'] as $key) {
        expectSameValue($savedLines[0][$key], $copyLine[$key], "Conversion ligne $key");
    }

    $model->saveWithLines($copyId, $head + ['remise_taux' => 10], [$line]);
    $updated = Database::one('SELECT * FROM test_discount_docs WHERE id = ?', [$copyId]);
    expectSameValue(42, $updated['client_id'], 'Client après modification');
    expectSameValue('intracom_services', $updated['type_operation'], 'Type après modification');

    $plainId = $model->saveWithLines(null, $head + ['remise_taux' => 0, 'remise_net' => 87654.32], [$line]);
    $plain = Database::one('SELECT * FROM test_discount_docs WHERE id = ?', [$plainId]);
    expectSameValue('87654.32', $plain['montant_ht'], 'Total sans remise générale');
    expectSameValue(42, $plain['client_id'], 'Client sans remise générale');

    $smallLine = ['product_id' => null, 'description' => 'Petit montant', 'quantite' => 1, 'prix_unitaire' => 0.01, 'taux_tva' => 21, 'remise_taux' => 0];
    $smallId = $model->saveWithLines(null, $head + ['remise_taux' => 10], [$smallLine]);
    $small = Database::one('SELECT * FROM test_discount_docs WHERE id = ?', [$smallId]);
    $smallLines = array_map([SalesDoc::class, 'lineBeforeDocumentDiscount'], $model->lines($smallId));
    $smallCopyId = $model->saveWithLines(null, $head + ['remise_net' => 0.01], $smallLines, (float) $small['remise_taux']);
    $smallCopy = Database::one('SELECT * FROM test_discount_docs WHERE id = ?', [$smallCopyId]);
    expectSameValue('10.00', $smallCopy['remise_taux'], 'Taux conservé malgré les arrondis');
    echo "Enregistrement et copie des remises : cas validés.\n";
} finally {
    $pdo->exec('DROP TEMPORARY TABLE IF EXISTS test_discount_lines');
    $pdo->exec('DROP TEMPORARY TABLE IF EXISTS test_discount_docs');
}
