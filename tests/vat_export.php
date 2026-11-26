<?php

if (($argv[1] ?? '') === '--download') {
    parse_str($argv[2], $_GET);
    $_SERVER['SCRIPT_NAME'] = '/mpe/public/index.php';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SESSION['user'] = ['id' => 1, 'role' => 'admin'];
    require dirname(__DIR__) . '/public/index.php';
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/vendor/autoload.php';

$_SERVER['SCRIPT_NAME'] = '/mpe/public/index.php';
$name = 'tva';
$title = 'TVA';
$year = 2026;
$cards = [];
$tables = [];
ob_start();
require ROOT . '/app/views/reports/report.php';
$html = ob_get_clean();

$dom = new DOMDocument();
$previous = libxml_use_internal_errors(true);
$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
libxml_clear_errors();
libxml_use_internal_errors($previous);
$xpath = new DOMXPath($dom);
$forms = $xpath->query('//form[.//button[contains(normalize-space(.), "Export Excel")]]');
if ($forms->length !== 1) {
    throw new RuntimeException('Formulaire d’export TVA introuvable.');
}
$form = $forms->item(0);
if (strtolower($form->getAttribute('method')) !== 'get'
    || parse_url($form->getAttribute('action'), PHP_URL_PATH) !== '/mpe/public/index.php') {
    throw new RuntimeException('Action du formulaire d’export incorrecte.');
}
$params = [];
foreach ($xpath->query('.//input[@name]', $form) as $input) {
    $params[$input->getAttribute('name')] = $input->getAttribute('value');
}
$quarter = $xpath->query('.//select[@name="quarter"]/option[@value="3"]', $form);
if ($quarter->length !== 1) {
    throw new RuntimeException('Sélection du troisième trimestre introuvable.');
}
$params['quarter'] = $quarter->item(0)->getAttribute('value');
if ($params !== ['r' => 'reports/export', 'year' => '2026', 'quarter' => '3']) {
    throw new RuntimeException('Paramètres du formulaire d’export incorrects : ' . json_encode($params));
}

$process = proc_open([PHP_BINARY, __FILE__, '--download', http_build_query($params)], [
    0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
], $pipes, ROOT);
if (!is_resource($process)) {
    throw new RuntimeException('Impossible de lancer le test de téléchargement.');
}
fclose($pipes[0]);
$output = stream_get_contents($pipes[1]);
fclose($pipes[1]);
$errors = stream_get_contents($pipes[2]);
fclose($pipes[2]);
$exitCode = proc_close($process);
if ($exitCode !== 0 || substr($output, 0, 4) !== "PK\x03\x04") {
    throw new RuntimeException("Échec du téléchargement XLSX (code $exitCode) : $errors " . substr($output, 0, 500));
}

$file = tempnam(sys_get_temp_dir(), 'mpe-vat-');
if ($file === false) {
    throw new RuntimeException('Impossible de créer un fichier de test temporaire.');
}
try {
    if (file_put_contents($file, $output) !== strlen($output)) {
        throw new RuntimeException('Impossible d’écrire le classeur de test.');
    }
    $workbook = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
    $expectedSheets = ['Synthèse TVA', 'Ventes par taux', 'Achats déductibles', 'Listing intracom', 'Listing annuel clients', 'Contrôles'];
    if ($workbook->getSheetNames() !== $expectedSheets) {
        throw new RuntimeException('Feuilles du classeur incorrectes.');
    }
    if ($workbook->getSheetByName('Synthèse TVA')->getCell('B1')->getValue() !== '2026 - trimestre 3'
        || $workbook->getSheetByName('Contrôles')->getCell('B2')->getValue() !== '2026-07-01 au 2026-09-30') {
        throw new RuntimeException('Période du classeur incorrecte.');
    }
    $workbook->disconnectWorksheets();
} finally {
    unlink($file);
}
echo "Formulaire et téléchargement XLSX TVA : validés.\n";
