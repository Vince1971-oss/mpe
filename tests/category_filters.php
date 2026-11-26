<?php
require dirname(__DIR__) . '/app/bootstrap.php';

class CategoryFilterTestController extends CategoriesController
{
    public function filter(): array
    {
        return $this->listFilter();
    }

    public function selectedFilter(): string
    {
        return $this->viewVars()['categoryFilter'];
    }
}

function expectCategory(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$controller = new CategoryFilterTestController();
foreach (['' => null, 'product' => 'product', 'expense' => 'expense', 'document' => null] as $input => $expected) {
    $_GET = ['type' => $input];
    [$where, $params] = $controller->filter();
    expectCategory($where === ($expected === null ? '' : 't.type = ?'), "Filtre SQL incorrect : $input");
    expectCategory($params === ($expected === null ? [] : [$expected]), "Paramètres SQL incorrects : $input");
    $result = (new Category())->paginate($where, $params, 1, null, 1000);
    if ($expected !== null) {
        foreach ($result['rows'] as $row) {
            expectCategory($row['type'] === $expected, "Catégorie incorrecte dans le filtre $input.");
        }
    }
}
$_GET = ['type' => ['expense']];
expectCategory($controller->filter() === ['', []], 'Un filtre non textuel doit être ignoré.');

$_SERVER['SCRIPT_NAME'] = '/mpe/public/index.php';
$_GET = ['r' => 'categories', 'type' => 'expense', 'q' => 'test'];
$route = 'categories';
$title = 'Catégories';
$categoryFilter = $controller->selectedFilter();
$q = 'test';
$res = ['total' => 0, 'rows' => [], 'page' => 1, 'pages' => 2];
$listCols = ['type' => ['Type']];
$_SESSION['user'] = ['role' => 'manager'];
ob_start();
require ROOT . '/app/views/crud/index.php';
$html = ob_get_clean();
$dom = new DOMDocument();
$old = libxml_use_internal_errors(true);
$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
libxml_clear_errors();
libxml_use_internal_errors($old);
$xpath = new DOMXPath($dom);
expectCategory($xpath->query('//form[@method="get"]/input[@name="type" and @value="expense"]')->length === 1, 'La recherche doit conserver le filtre.');
$links = $xpath->query('//a[contains(@class, "nav-link")]');
expectCategory($links->length === 3, 'Les trois filtres doivent être affichés.');
foreach ($links as $link) {
    parse_str((string) parse_url($link->getAttribute('href'), PHP_URL_QUERY), $params);
    expectCategory(($params['q'] ?? '') === 'test', 'Le changement de filtre doit conserver la recherche.');
    $label = trim($link->textContent);
    if ($label === 'Dépenses') {
        expectCategory(($params['type'] ?? '') === 'expense' && str_contains($link->getAttribute('class'), 'active'), 'Filtre Dépenses actif incorrect.');
    } elseif (str_starts_with($label, 'Revenus')) {
        expectCategory(($params['type'] ?? '') === 'product', 'Filtre Revenus incorrect.');
    } else {
        expectCategory(!isset($params['type']), 'Le filtre Toutes doit inclure tous les types.');
    }
}
$pagination = $xpath->query('//a[contains(@class, "page-link") and contains(@href, "page=2")]');
expectCategory($pagination->length === 1 && str_contains($pagination->item(0)->getAttribute('href'), 'type=expense'), 'La pagination doit conserver le filtre.');
echo "Filtres des catégories : validés.\n";
