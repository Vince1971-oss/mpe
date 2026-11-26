<?php

if (!defined('ROOT')) {
    require dirname(__DIR__) . '/app/bootstrap.php';
}
foreach (['devis', 'factures'] as $table) {
    if (!Database::value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, 'template_snapshot'])) {
        Database::pdo()->exec("ALTER TABLE `$table` ADD COLUMN template_snapshot LONGTEXT NULL");
        echo "Added $table.template_snapshot\n";
    }
}
foreach (explode(';', file_get_contents(__DIR__ . '/document_templates.sql')) as $statement) {
    if (trim($statement) !== '') {
        Database::pdo()->exec($statement);
    }
}
echo "document_templates: ok\n";
