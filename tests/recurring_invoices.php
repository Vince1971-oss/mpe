<?php

require dirname(__DIR__) . '/app/bootstrap.php';
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
function checkRecurring(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
$pdo = Database::pdo();
$tables = [
    'clients' => 'id INT PRIMARY KEY, societe VARCHAR(100), nom VARCHAR(100), prenom VARCHAR(100), deleted_at TIMESTAMP NULL',
    'products' => 'id INT PRIMARY KEY, nom VARCHAR(100), category_id INT, deleted_at TIMESTAMP NULL',
    'factures' => "id INT AUTO_INCREMENT PRIMARY KEY, numero VARCHAR(50) UNIQUE, client_id INT, date_facture DATE, date_echeance DATE, statut VARCHAR(20), type_operation VARCHAR(30), communication_type VARCHAR(20), communication_paiement VARCHAR(140), montant_ht DECIMAL(12,2), montant_tva DECIMAL(12,2), montant_ttc DECIMAL(12,2), remise_taux DECIMAL(5,2), remise_montant DECIMAL(12,2)",
    'factures_lignes' => 'id INT AUTO_INCREMENT PRIMARY KEY, facture_id INT, product_id INT, description TEXT, quantite DECIMAL(12,2), prix_unitaire DECIMAL(12,2), taux_tva DECIMAL(5,2), montant_ht DECIMAL(12,2), remise_taux DECIMAL(5,2), remise_montant DECIMAL(12,2)',
    'recurring_invoices' => "id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(150), client_id INT, product_id INT, description TEXT, quantite DECIMAL(12,2), prix_unitaire DECIMAL(12,2), taux_tva DECIMAL(5,2), type_operation VARCHAR(30), communication_type VARCHAR(20) DEFAULT 'libre', communication_paiement VARCHAR(140) DEFAULT 'ABO-TEST', delai_paiement INT, frequence VARCHAR(20), date_debut DATE, date_fin DATE NULL, prochaine_echeance DATE, actif BOOLEAN",
    'recurring_invoice_occurrences' => 'id INT AUTO_INCREMENT PRIMARY KEY, recurring_invoice_id INT, date_echeance DATE, facture_id INT, UNIQUE KEY uq_occurrence (recurring_invoice_id, date_echeance)',
    'historique_statuts' => 'id INT AUTO_INCREMENT PRIMARY KEY, type_objet VARCHAR(30), objet_id INT, ancien_statut VARCHAR(30), nouveau_statut VARCHAR(30), commentaire TEXT, user_id INT NULL',
    'logs' => 'id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, module VARCHAR(100), action VARCHAR(100), details TEXT, adresse_ip VARCHAR(50)',
];
foreach ($tables as $table => $columns) {
    $pdo->exec("CREATE TEMPORARY TABLE `$table` ($columns) ENGINE=InnoDB");
}
try {
    $pdo->exec("INSERT INTO clients VALUES (1, 'Client', '', '', NULL), (2, 'Supprimé', '', '', NOW())");
    $pdo->exec("INSERT INTO products VALUES (1, 'Maintenance', NULL, NULL)");
    $pdo->exec("INSERT INTO recurring_invoices (nom,client_id,product_id,description,quantite,prix_unitaire,taux_tva,type_operation,delai_paiement,frequence,date_debut,date_fin,prochaine_echeance,actif)
        VALUES ('Mensuel',1,1,'Maintenance',2,50,21,'national',30,'mensuelle','2024-01-31','2024-03-31','2024-01-31',1),
               ('Suspendu',1,1,'Suspendu',1,30,21,'national',30,'mensuelle','2024-01-01',NULL,'2024-01-01',0),
               ('Client supprimé',2,1,'Autre',1,30,21,'national',30,'annuelle','2024-01-01',NULL,'2024-01-01',1)");
    $result = RecurringInvoiceService::processDue('2024-04-15', 5);
    checkRecurring($result['created'] === 3 && count($result['errors']) === 1, 'Rattrapage ou erreur par abonnement incorrects.');
    checkRecurring((int) Database::value('SELECT COUNT(*) FROM factures') === 3, 'Nombre de factures incorrect.');
    checkRecurring((int) Database::value('SELECT COUNT(*) FROM historique_statuts') === 3, 'Historique incorrect.');
    $rows = Database::all('SELECT * FROM recurring_invoice_occurrences ORDER BY date_echeance');
    checkRecurring(array_column($rows, 'date_echeance') === ['2024-01-31', '2024-02-29', '2024-03-31'], 'Dates et fin inclusives incorrectes.');
    $invoice = Database::one('SELECT * FROM factures ORDER BY id LIMIT 1');
    checkRecurring($invoice['statut'] === 'brouillon' && $invoice['date_facture'] === '2024-04-15' && $invoice['date_echeance'] === '2024-05-15'
        && (float) $invoice['montant_ttc'] === 121.0, 'Facture créée incorrecte.');
    checkRecurring($invoice['communication_type'] === 'libre' && $invoice['communication_paiement'] === 'ABO-TEST', 'Communication de l’abonnement non copiée.');
    $line = Database::one('SELECT * FROM factures_lignes WHERE facture_id = ?', [$invoice['id']]);
    checkRecurring(str_contains($line['description'], '31/01/2024') && (float) $line['prix_unitaire'] === 50.0, 'Ligne ou prix incorrect.');
    checkRecurring(Database::value('SELECT prochaine_echeance FROM recurring_invoices WHERE id = 1') === '2024-04-30', 'Prochaine échéance incorrecte.');
    checkRecurring(!RecurringInvoiceService::processOne(1, '2024-04-15'), 'Facture générée après la date de fin.');
    checkRecurring(!RecurringInvoiceService::processOne(2, '2024-04-15'), 'Abonnement suspendu traité.');
    $pdo->exec("UPDATE recurring_invoices SET client_id=1, prix_unitaire=33.33, communication_type='structuree', communication_paiement='+++123/4567/89002+++', date_fin='2024-01-01' WHERE id=3");
    checkRecurring(RecurringInvoiceService::processOne(3, '2024-04-15'), 'Abonnement corrigé non traité.');
    checkRecurring(Database::value('SELECT communication_paiement FROM factures WHERE id = ?', [$invoice['id']]) === 'ABO-TEST', 'Une facture existante a changé de communication.');
    checkRecurring(Database::value('SELECT communication_paiement FROM factures WHERE id = (SELECT facture_id FROM recurring_invoice_occurrences WHERE recurring_invoice_id=3)') === '+++123/4567/89002+++', 'Communication structurée non copiée.');
    checkRecurring((float) Database::value('SELECT prix_unitaire FROM factures_lignes WHERE facture_id = (SELECT facture_id FROM recurring_invoice_occurrences WHERE recurring_invoice_id=3)') === 33.33, 'Prix actuel de l’abonnement non appliqué.');
    checkRecurring(!RecurringInvoiceService::processOne(3, '2024-04-15'), 'Échéance annuelle dupliquée.');
    $pdo->exec("UPDATE recurring_invoices SET actif=1, date_fin='2024-01-01', prochaine_echeance='2024-01-01' WHERE id=2");
    $pdo->exec("INSERT INTO recurring_invoice_occurrences (recurring_invoice_id,date_echeance,facture_id) VALUES (2,'2024-01-01',NULL)");
    try {
        RecurringInvoiceService::processOne(2, '2024-04-15');
        throw new RuntimeException('Doublon non rejeté.');
    } catch (PDOException $expected) {
    }
    checkRecurring((int) Database::value('SELECT COUNT(*) FROM factures') === 4, 'La facture a survécu à un échec transactionnel.');
    checkRecurring(Database::value('SELECT prochaine_echeance FROM recurring_invoices WHERE id=2') === '2024-01-01', 'Échéance avancée après échec.');
    $pdo->exec("UPDATE recurring_invoices SET actif=0 WHERE id=2");
    $pdo->exec("INSERT INTO recurring_invoices (nom,client_id,product_id,description,quantite,prix_unitaire,taux_tva,type_operation,delai_paiement,frequence,date_debut,date_fin,prochaine_echeance,actif)
        VALUES ('Rattrapage',1,1,'Maintenance',1,1,0,'national',0,'mensuelle','2024-01-01',NULL,'2024-01-01',1)");
    $batch = RecurringInvoiceService::processDue('2024-04-15', 2);
    checkRecurring($batch['created'] === 2 && !$batch['errors'], 'La limite de rattrapage par visite est incorrecte.');
    $batch = RecurringInvoiceService::processDue('2024-04-15', 2);
    checkRecurring($batch['created'] === 2 && Database::value('SELECT prochaine_echeance FROM recurring_invoices WHERE nom = ?', ['Rattrapage']) === '2024-05-01', 'Reprise du rattrapage incorrecte.');
    echo "Facturation récurrente : rattrapage, suspension, erreurs, transaction et doublons validés.\n";
} finally {
    foreach (array_reverse(array_keys($tables)) as $table) {
        $pdo->exec("DROP TEMPORARY TABLE IF EXISTS `$table`");
    }
}
