<?php

if (!defined('ROOT')) {
    require dirname(__DIR__) . '/app/bootstrap.php';
}
foreach (['recurring_invoices', 'factures'] as $table) {
    foreach (['communication_type' => 'VARCHAR(20) NULL', 'communication_paiement' => 'VARCHAR(140) NULL'] as $column => $definition) {
        if (!Database::value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $column])) {
            Database::pdo()->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            echo "Added $table.$column\n";
        }
    }
}
$rows = Database::all('SELECT id FROM recurring_invoices WHERE communication_paiement IS NULL ORDER BY id');
foreach ($rows as $row) {
    do {
        $reference = PaymentReference::generate();
    } while (Database::value('SELECT id FROM recurring_invoices WHERE communication_paiement = ?', [$reference]));
    Database::query('UPDATE recurring_invoices SET communication_type = ?, communication_paiement = ? WHERE id = ? AND communication_paiement IS NULL',
        ['structuree', $reference, $row['id']]);
}
if (!Database::value("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'recurring_invoices' AND INDEX_NAME = 'uq_recurring_invoice_communication'")) {
    Database::pdo()->exec('ALTER TABLE recurring_invoices ADD UNIQUE KEY uq_recurring_invoice_communication (communication_paiement)');
}
echo "payment_references: ok\n";
