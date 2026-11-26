<?php

class NotificationService
{
    public static function unread($id): int
    {
        return 0;
    }
}

$role = 'user';
function current_user(): array
{
    global $role;
    return ['id' => 1, 'prenom' => 'Test', 'nom' => 'Utilisateur', 'role' => $role];
}
function is_role(string ...$roles): bool { return in_array(current_user()['role'], $roles, true); }
function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function setting(string $key, string $default = ''): string { return $default; }
function asset(string $path): string { return '/assets/' . $path; }
function url(string $route): string { return '/index.php?r=' . urlencode($route); }
function badge(string $role): string { return e($role); }
function csrf_field(): string { return ''; }
function flash(): array { return []; }

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

foreach (['user', 'manager', 'admin'] as $role) {
    foreach (['expenses', 'recurringexpenses', 'reports/tva', 'dashboard'] as $route) {
        $_GET['r'] = $route;
        $content = '';
        ob_start();
        require dirname(__DIR__) . '/app/views/layout/main.php';
        $html = ob_get_clean();

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);
        $sections = $xpath->query('//nav[@id="sidebar"]//details');
        $titles = [];
        foreach ($sections as $section) {
            check($section->hasAttribute('open'), 'Chaque section doit être ouverte par défaut.');
            $titles[] = trim($xpath->query('./summary', $section)->item(0)->textContent);
        }
        $expected = ['CRM', 'Ventes', 'Achats', 'Catalogue', "Suivi d'activité", 'Documents', 'Rapports'];
        if ($role === 'admin') {
            $expected[] = 'Administration';
        }
        check($titles === $expected, "Sections incorrectes pour $role.");

        $purchases = $xpath->query('//details[summary[normalize-space(.)="Achats"]]');
        check($purchases->length === 1, 'Section Achats introuvable.');
        foreach (['expenses', 'recurringexpenses'] as $purchaseRoute) {
            $links = $xpath->query('.//a[@href="/index.php?r=' . urlencode($purchaseRoute) . '"]', $purchases->item(0));
            check($links->length === 1, "Lien $purchaseRoute absent de la section Achats.");
        }
        $active = $xpath->query('//nav[@id="sidebar"]//a[contains(concat(" ", normalize-space(@class), " "), " active ")]');
        check($active->length === 1 && $active->item(0)->getAttribute('href') === '/index.php?r=' . urlencode($route), "Lien actif incorrect pour $route.");
        $categoryLinks = $xpath->query('//nav[@id="sidebar"]//a[@href="/index.php?r=categories"]');
        check($categoryLinks->length === ($role === 'user' ? 0 : 1), "Visibilité des catégories incorrecte pour $role.");
        check($xpath->query('//button[@data-bs-target="#sidebar"]')->length === 1, 'Bouton du menu mobile absent.');
    }
}
echo "Navigation latérale : sections, rôles et liens validés.\n";
