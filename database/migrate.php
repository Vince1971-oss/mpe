<?php
// Usage: php database/migrate.php
// Adds the soft-delete column (deleted_at) to tables that lack it. Idempotent.
require dirname(__DIR__) . '/app/bootstrap.php';

foreach (['paiements', 'expenses', 'tasks', 'documents'] as $table) {
    $has = Database::value(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        [$table, 'deleted_at']
    );
    if (!$has) {
        Database::pdo()->exec("ALTER TABLE `$table` ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL, ADD INDEX idx_{$table}_deleted (deleted_at)");
        echo "Added deleted_at to $table\n";
    } else {
        echo "$table: ok\n";
    }
}

// D�penses : `montant` = TTC ; TVA d�ductible stock�e � part.
foreach (['taux_tva' => 'DECIMAL(5,2) NOT NULL DEFAULT 21.00 AFTER montant', 'montant_tva' => 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER taux_tva'] as $col => $def) {
    $has = Database::value(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        ['expenses', $col]
    );
    if (!$has) {
        Database::pdo()->exec("ALTER TABLE expenses ADD COLUMN $col $def");
        echo "Added expenses.$col\n";
    }
}
Database::pdo()->exec("UPDATE expenses SET montant_tva = ROUND(montant - montant / (1 + taux_tva / 100), 2) WHERE montant_tva = 0 AND taux_tva > 0");

foreach (['devis' => 'devis_lignes', 'factures' => 'factures_lignes'] as $headTable => $linesTable) {
    foreach ([$headTable => ['remise_taux' => 'DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER montant_ttc', 'remise_montant' => 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER remise_taux'], $linesTable => ['remise_taux' => 'DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER montant_ht', 'remise_montant' => 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER remise_taux']] as $table => $columns) {
        foreach ($columns as $column => $definition) {
            if (!Database::value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $column])) {
                Database::pdo()->exec("ALTER TABLE `$table` ADD COLUMN $column $definition");
                echo "Added $table.$column\n";
            }
        }
    }
}

foreach ([
    'clients' => [
        'numero_tva' => 'VARCHAR(30) NULL AFTER telephone',
        'assujetti_tva' => 'BOOLEAN NOT NULL DEFAULT TRUE AFTER numero_tva',
    ],
    'fournisseurs' => [
        'numero_tva' => 'VARCHAR(30) NULL AFTER telephone',
        'pays' => "VARCHAR(100) DEFAULT 'Belgique' AFTER numero_tva",
    ],
    'devis' => [
        'type_operation' => "VARCHAR(30) NOT NULL DEFAULT 'national' AFTER remise_montant",
    ],
    'factures' => [
        'type_operation' => "VARCHAR(30) NOT NULL DEFAULT 'national' AFTER remise_montant",
    ],
    'expenses' => [
        'grille_tva' => "VARCHAR(2) NOT NULL DEFAULT '82' AFTER montant_tva",
        'tva_deductibilite' => 'DECIMAL(5,2) NOT NULL DEFAULT 100.00 AFTER grille_tva',
    ],
] as $table => $columns) {
    foreach ($columns as $column => $definition) {
        if (!Database::value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $column])) {
            Database::pdo()->exec("ALTER TABLE `$table` ADD COLUMN $column $definition");
            echo "Added $table.$column\n";
        }
    }
}
Database::pdo()->exec("UPDATE expenses SET montant_tva = ROUND(montant - montant / (1 + taux_tva / 100), 2) WHERE montant_tva = 0 AND taux_tva > 0");

// Cat�gories : le nom doit �tre unique par type ET par parent (Entretien peut exister sous V�hicule et sous Maison).
if (!Database::value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'nom_racine'")) {
    $oldIndex = Database::value("SELECT INDEX_NAME FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories'
        AND INDEX_NAME IN ('uq_type_nom', 'uq_type_parent_nom') LIMIT 1");
    if (!$oldIndex) {
        throw new RuntimeException('Index unique des catégories introuvable ; migration interrompue.');
    }
    Database::pdo()->exec("ALTER TABLE categories
        ADD COLUMN nom_racine VARCHAR(100) GENERATED ALWAYS AS (CASE WHEN parent_id IS NULL THEN nom ELSE NULL END) VIRTUAL,
        DROP INDEX `$oldIndex`,
        ADD UNIQUE KEY uq_type_racine_nom (type, nom_racine),
        ADD UNIQUE KEY uq_type_parent_nom (type, parent_id, nom)");
    echo "categories: unique (type, parent, nom)\n";
}

foreach (explode(';', file_get_contents(__DIR__ . '/recurring_expenses.sql')) as $statement) {
    if (trim($statement) !== '') {
        Database::pdo()->exec($statement);
    }
}
echo "recurring_expenses: ok\n";
require __DIR__ . '/migrate_templates.php';
require __DIR__ . '/migrate_recurring_invoices.php';
require __DIR__ . '/migrate_payment_references.php';
require __DIR__ . '/migrate_google_calendar.php';
if (!Database::value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'recurring_expenses' AND COLUMN_NAME = 'frequence'")) {
    Database::pdo()->exec("ALTER TABLE recurring_expenses ADD COLUMN frequence ENUM('hebdomadaire', 'mensuelle', 'trimestrielle', 'semestrielle', 'annuelle') NOT NULL DEFAULT 'mensuelle' AFTER prochaine_echeance");
    echo "Added recurring_expenses.frequence\n";
}