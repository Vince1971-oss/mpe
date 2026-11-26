<?php

if (!defined('ROOT')) {
    require dirname(__DIR__) . '/app/bootstrap.php';
}
foreach (explode(';', file_get_contents(__DIR__ . '/recurring_invoices.sql')) as $statement) {
    if (trim($statement) !== '') {
        Database::pdo()->exec($statement);
    }
}
echo "recurring_invoices: ok\n";
