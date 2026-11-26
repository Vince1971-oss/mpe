<?php

require dirname(__DIR__) . '/app/bootstrap.php';

function assertClassicReference(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = Database::pdo();
$tables = [
    'factures' => "id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, numero VARCHAR(50) UNIQUE, client_id INT, date_facture DATE, date_echeance DATE, statut VARCHAR(20), type_operation VARCHAR(30), communication_type VARCHAR(20), communication_paiement VARCHAR(140), montant_ht DECIMAL(12,2), montant_tva DECIMAL(12,2), montant_ttc DECIMAL(12,2), remise_taux DECIMAL(5,2), remise_montant DECIMAL(12,2), deleted_at TIMESTAMP NULL",
    'factures_lignes' => 'id INT AUTO_INCREMENT PRIMARY KEY, facture_id INT, product_id INT, description TEXT, quantite DECIMAL(12,2), prix_unitaire DECIMAL(12,2), taux_tva DECIMAL(5,2), montant_ht DECIMAL(12,2), remise_taux DECIMAL(5,2), remise_montant DECIMAL(12,2)',
    'recurring_invoices' => 'id INT AUTO_INCREMENT PRIMARY KEY, communication_paiement VARCHAR(140)',
    'recurring_invoice_occurrences' => 'id INT AUTO_INCREMENT PRIMARY KEY, facture_id INT',
];
foreach ($tables as $table => $columns) {
    $pdo->exec("CREATE TEMPORARY TABLE `$table` ($columns) ENGINE=InnoDB");
}
$scratch = [];
try {
    $pdo->exec("INSERT INTO factures (id, numero, statut, deleted_at) VALUES
        (1,'DRAFT-1','brouillon',NULL), (2,'DRAFT-2','brouillon',NULL),
        (3,'SENT','envoyee',NULL), (4,'RECURRING','brouillon',NULL), (5,'TRASH','brouillon',NOW()),
        (6,'DRAFT-6','brouillon',NULL)");
    $pdo->exec("INSERT INTO recurring_invoice_occurrences (facture_id) VALUES (4)");
    $base = 5000000002;
    $digits = (string) $base . str_pad((string) ($base % 97 ?: 97), 2, '0', STR_PAD_LEFT);
    $conflict = PaymentReference::normalize('structuree', $digits);
    Database::query('INSERT INTO recurring_invoices (communication_paiement) VALUES (?)', [$conflict]);
    $base = 5000000006;
    $digits = (string) $base . str_pad((string) ($base % 97 ?: 97), 2, '0', STR_PAD_LEFT);
    $invoiceConflict = PaymentReference::normalize('structuree', $digits);
    Database::query('UPDATE factures SET communication_paiement = ? WHERE id = 3', [$invoiceConflict]);

    $suffix = bin2hex(random_bytes(6));
    foreach (['factures', 'recurring_invoices', 'recurring_invoice_occurrences'] as $table) {
        $name = 'mpe_test_' . $suffix . '_' . $table;
        $pdo->exec("CREATE TABLE `$name` ({$tables[$table]}) ENGINE=InnoDB");
        $scratch[$table] = $name;
        $pdo->exec("INSERT INTO `$name` SELECT * FROM `$table`");
    }
    $migration = file_get_contents(ROOT . '/database/migrate_classic_invoice_references.sql');
    $migration = preg_replace_callback('/\b(factures|recurring_invoices|recurring_invoice_occurrences)\b/',
        fn($match) => $scratch[$match[1]], $migration);
    $conflicts = [];
    foreach (explode(';', $migration) as $statement) {
        if (trim($statement) !== '') {
            $result = $pdo->query($statement);
            if ($result->columnCount()) {
                $conflicts = $result->fetchAll();
            }
            $result->closeCursor();
        }
    }
    assertClassicReference(array_map('intval', array_column($conflicts, 'facture_id')) === [2, 6], 'Les conflits avec les abonnements et factures ne sont pas signalés.');
    $rows = Database::all('SELECT id, communication_type, communication_paiement FROM `' . $scratch['factures'] . '` ORDER BY id');
    assertClassicReference($rows[0]['communication_type'] === 'structuree'
        && PaymentReference::normalize('structuree', $rows[0]['communication_paiement']) === $rows[0]['communication_paiement'], 'Brouillon classique non migré.');
    foreach ([$rows[1], $rows[3], $rows[4], $rows[5]] as $row) {
        assertClassicReference($row['communication_paiement'] === null, 'Conflit ou facture exclue modifiée.');
    }
    assertClassicReference($rows[2]['communication_paiement'] === $invoiceConflict, 'Facture envoyée modifiée.');
    $first = $rows[0]['communication_paiement'];
    foreach (explode(';', $migration) as $statement) {
        if (trim($statement) !== '') {
            $pdo->query($statement)->closeCursor();
        }
    }
    assertClassicReference(Database::value('SELECT communication_paiement FROM `' . $scratch['factures'] . '` WHERE id=1') === $first, 'Migration non idempotente.');

    $head = ['client_id' => 1, 'date_facture' => date('Y-m-d'), 'date_echeance' => date('Y-m-d'), 'statut' => 'brouillon', 'type_operation' => 'national'];
    $line = SalesDoc::lineWithDiscount(['product_id' => null, 'description' => 'Test', 'quantite' => 1, 'prix_unitaire' => 10, 'taux_tva' => 21]);
    $model = new Facture();
    $id1 = $model->saveWithLines(null, $head, [$line]);
    $id2 = $model->saveWithLines(null, $head, [$line]);
    $invoice = Database::one('SELECT * FROM factures WHERE id = ?', [$id1]);
    $other = Database::one('SELECT * FROM factures WHERE id = ?', [$id2]);
    assertClassicReference($invoice['communication_type'] === 'structuree'
        && PaymentReference::normalize('structuree', $invoice['communication_paiement']) === $invoice['communication_paiement']
        && $invoice['communication_paiement'] !== $other['communication_paiement'], 'Références des nouvelles factures incorrectes.');
    $model->saveWithLines($id1, $head, [$line]);
    assertClassicReference(Database::value('SELECT communication_paiement FROM factures WHERE id = ?', [$id1]) === $invoice['communication_paiement'], 'Modification de la facture a changé sa communication.');
    $id3 = $model->saveWithLines(null, $head + ['communication_type' => 'libre', 'communication_paiement' => 'ABO-1'], [$line]);
    assertClassicReference(Database::value('SELECT communication_paiement FROM factures WHERE id = ?', [$id3]) === 'ABO-1', 'Référence récurrente écrasée.');
    try {
        (new RecurringInvoice())->insert(['communication_paiement' => $invoice['communication_paiement']]);
        throw new RuntimeException('Collision avec une facture acceptée.');
    } catch (PDOException $expected) {
        assertClassicReference($expected->getCode() === 23000 || $expected->getCode() === '23000', 'Erreur inattendue.');
    }
    echo "Factures classiques : génération, conservation, collisions et migration SQL validées.\n";
} finally {
    foreach (array_reverse($scratch) as $name) {
        $pdo->exec("DROP TABLE `$name`");
    }
    foreach (array_reverse(array_keys($tables)) as $table) {
        $pdo->exec("DROP TEMPORARY TABLE IF EXISTS `$table`");
    }
}
