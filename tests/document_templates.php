<?php

require dirname(__DIR__) . '/app/bootstrap.php';

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

function checkTemplate(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = Database::pdo();
$schema = file_get_contents(ROOT . '/database/document_templates.sql');
foreach (explode(';', str_replace('CREATE TABLE IF NOT EXISTS', 'CREATE TEMPORARY TABLE IF NOT EXISTS', $schema)) as $statement) {
    if (trim($statement) !== '') {
        $pdo->exec($statement);
    }
}
try {
    $pdo->exec("INSERT INTO document_templates (nom,type,couleur,disposition,logo,introduction,pied,sujet,message,actif)
        VALUES ('Test', 'factures', '#123456', 'compact', 0, 'Bonjour {client} {prenom} {nom}', 'Pied {numero} {nom}', 'Objet {numero}', 'Message {societe}', 1),
               ('Inactif', 'factures', '#000000', 'classique', 0, '', '', '', '', 0),
               ('Rappel', 'rappel', '#654321', 'classique', 0, '', '', '', '', 1)");
    checkTemplate(count(DocumentTemplate::choices('factures')) === 1, 'Sélection des modèles actifs incorrecte.');
    checkTemplate(DocumentTemplate::selected('', 'factures') === null, 'Présentation standard incorrecte.');
    foreach ([['2', 'factures'], ['1', 'devis'], ['invalid', 'factures'], ['9999', 'factures']] as [$id, $type]) {
        try {
            DocumentTemplate::selected($id, $type);
            throw new RuntimeException('Modèle invalide accepté.');
        } catch (InvalidArgumentException $expected) {
        }
    }
    $snapshot = DocumentTemplate::selected('1', 'factures');
    $pdo->exec("UPDATE document_templates SET couleur = '#ffffff', pied = 'Modifié', actif = 0 WHERE id = 1");
    $template = DocumentTemplate::decode($snapshot);
    checkTemplate($template['couleur'] === '#123456' && $template['pied'] === 'Pied {numero} {nom}', 'La copie du modèle a été modifiée.');
    checkTemplate($template['logo'] === null && $template['disposition'] === 'compact', 'Logo ou disposition incorrects.');

    $doc = [
        'numero' => 'FAC-TEST', 'client_label' => '<Client>', 'date_facture' => '2026-01-01', 'date_echeance' => '2026-02-01',
        'montant_ht' => 100, 'montant_tva' => 21, 'montant_ttc' => 121, 'paye' => 21,
        'remise_montant' => 0, 'template_snapshot' => $snapshot,
    ];
    $route = 'factures';
    $dateField = 'date_facture';
    $dueField = 'date_echeance';
    $lines = [['description' => 'Service', 'quantite' => 1, 'prix_unitaire' => 100, 'taux_tva' => 21, 'montant_ht' => 100]];
    $client = ['nom' => 'Dupont & Fils', 'prenom' => '<Anne>', 'adresse' => '', 'code_postal' => '', 'ville' => '', 'pays' => ''];
    checkTemplate(DocumentTemplate::text('{nom}|{prenom}|{client}', $doc, $client) === 'Dupont & Fils|<Anne>|<Client>', 'Variables client incorrectes.');
    checkTemplate(DocumentTemplate::text('{nom}|{prenom}', $doc, ['nom' => null]) === '|', 'Champs client absents incorrects.');
    $paymentQr = null;
    ob_start();
    require ROOT . '/app/views/sales/print.php';
    $html = ob_get_clean();
    checkTemplate(str_contains($html, '#123456') && str_contains($html, 'Bonjour &lt;Client&gt;') && str_contains($html, 'Pied FAC-TEST'), 'Présentation ou textes imprimés incorrects.');
    checkTemplate(str_contains($html, '&lt;Anne&gt; Dupont &amp; Fils') && str_contains($html, 'Pied FAC-TEST Dupont &amp; Fils'), 'Nom ou prénom manquant dans la facture.');
    checkTemplate(!str_contains($html, 'class="print-logo'), 'Logo affiché malgré sa désactivation.');
    $pdf = PdfService::salesDocument(compact('route', 'doc', 'dateField', 'dueField', 'lines', 'client', 'paymentQr'));
    checkTemplate(str_starts_with($pdf, '%PDF-'), 'Le PDF personnalisé est invalide.');
    $message = 'Message envoyé';
    ob_start();
    require ROOT . '/app/views/sales/mail.php';
    $html = ob_get_clean();
    checkTemplate(str_contains($html, 'Bonjour &lt;Client&gt;') && str_contains($html, 'Pied FAC-TEST'), 'Textes email manquants.');
    checkTemplate(str_contains($html, '&lt;Anne&gt; Dupont &amp; Fils'), 'Nom ou prénom manquant dans le mail.');
    $route = 'devis';
    ob_start();
    require ROOT . '/app/views/sales/print.php';
    $html = ob_get_clean();
    checkTemplate(str_contains($html, '&lt;Anne&gt; Dupont &amp; Fils'), 'Nom ou prénom manquant dans le devis.');
    $route = 'factures';
    $reminderTemplate = DocumentTemplate::decode(DocumentTemplate::selected('3', 'rappel'));
    $reminderTemplate['introduction'] = 'Bonjour {prenom} {nom}';
    $reminderTemplate['pied'] = 'Pour {nom}';
    $form = ['message' => '<message>', 'fee' => true];
    $amounts = ['balance' => 100, 'fee' => 2, 'total' => 102];
    ob_start();
    require ROOT . '/app/views/sales/reminder_content.php';
    $html = ob_get_clean();
    checkTemplate(str_contains($html, '#654321') && str_contains($html, '&lt;message&gt;') && str_contains($html, '102,00 €'), 'Rappel personnalisé incorrect.');
    checkTemplate(str_contains($html, 'Bonjour &lt;Anne&gt; Dupont &amp; Fils') && str_contains($html, 'Pour Dupont &amp; Fils'), 'Nom ou prénom manquant dans le rappel.');
    Database::query('INSERT INTO reminder_archive (facture_id, destinataires, sujet, contenu) VALUES (?,?,?,?)', [1, 'test@example.com', 'Rappel', $html]);
    $archive = Database::one('SELECT contenu FROM reminder_archive WHERE facture_id = ?', [1]);
    checkTemplate($archive['contenu'] === $html, 'Archive du rappel incorrecte.');
    echo "Modèles : sélection, copie, rendu, PDF et archivage validés.\n";
} finally {
    $pdo->exec('DROP TEMPORARY TABLE IF EXISTS reminder_archive');
    $pdo->exec('DROP TEMPORARY TABLE IF EXISTS document_templates');
}
