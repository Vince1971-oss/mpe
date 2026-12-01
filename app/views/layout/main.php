<?php
$u = current_user();
$unread = NotificationService::unread($u['id']);
$cur = trim((string) ($_GET['r'] ?? 'dashboard'), '/');
$curMod = explode('/', $cur)[0];

$menu = [
    ['dashboard', 'Dashboard', 'bi-speedometer2'],
    ['Titre', 'CRM'],
    ['clients', 'Clients', 'bi-people'],
    ['fournisseurs', 'Fournisseurs', 'bi-truck'],
    ['Titre', 'Ventes'],
    ['devis', 'Devis', 'bi-file-earmark-text'],
    ['factures', 'Factures', 'bi-receipt'],
    ['recurringinvoices', 'Facturation récurrente', 'bi-arrow-repeat'],
    ['paiements', 'Paiements', 'bi-cash-coin'],
    ['Titre', 'Achats'],
    ['expenses', 'Dépenses', 'bi-wallet2'],
    ['recurringexpenses', 'Dépenses récurrentes', 'bi-arrow-repeat'],
    ['Titre', 'Catalogue'],
    ['products', 'Produits / Services', 'bi-box-seam'],
    ['Titre', "Suivi d'activité"],
    ['tasks', 'Tâches', 'bi-check2-square'],
    ['agenda', 'Agenda', 'bi-calendar3'],
    ['notifications', 'Notifications', 'bi-bell'],
    ['Titre', 'Documents'],
    ['documents', 'Documents', 'bi-folder2-open'],
    ['Titre', 'Rapports'],
    ['reports/ca', "Chiffre d'affaires", 'bi-graph-up'],
    ['reports/depenses', 'Rapport dépenses', 'bi-bar-chart'],
    ['reports/benefice', 'Bénéfice', 'bi-piggy-bank'],
    ['reports/tva', 'TVA', 'bi-percent'],
];
if (is_role('admin', 'manager')) {
    $menu[] = ['categories', 'Catégories', 'bi-tags'];
}
if (is_role('admin')) {
    array_push($menu, ['Titre', 'Administration'],
        ['users', 'Utilisateurs', 'bi-person-gear'],
        ['trash', 'Corbeille', 'bi-trash3'],
        ['logs', 'Logs', 'bi-journal-text'],
        ['backups', 'Sauvegardes', 'bi-database-down'],
        ['templates', 'Modèles de documents', 'bi-palette'],
        ['settings', 'Paramètres', 'bi-gear']);
}
$dashboard = array_shift($menu);
$sections = [];
foreach ($menu as $item) {
    if ($item[0] === 'Titre') {
        $sections[] = ['title' => $item[1], 'items' => []];
    } else {
        $sections[count($sections) - 1]['items'][] = $item;
    }
}
?><!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d2f56">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title><?= e(setting('societe_nom', 'MPE')) ?></title>
    <link rel="icon" type="image/jpeg" href="<?= e(asset('images/VDev_favicon.jpg')) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset('images/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(base_url() . '/manifest.json') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark bg-dark sticky-top px-3">
    <button class="btn btn-outline-light d-md-none me-2" data-bs-toggle="collapse" data-bs-target="#sidebar"><i class="bi bi-list"></i></button>
    <a class="navbar-brand" href="<?= e(url('dashboard')) ?>"><img src="<?= e(asset('images/logo-sm.png')) ?>" alt="" class="brand-logo"> <?= e(setting('societe_nom', 'MPE')) ?></a>
    <div class="ms-auto d-flex align-items-center gap-3 text-white">
        <a href="<?= e(url('notifications')) ?>" class="text-white position-relative text-decoration-none">
            <i class="bi bi-bell fs-5"></i>
            <?php if ($unread): ?><span class="badge text-bg-danger rounded-pill position-absolute top-0 start-100 translate-middle"><?= $unread ?></span><?php endif; ?>
        </a>
        <span class="d-none d-sm-inline small"><?= e(trim($u['prenom'] . ' ' . $u['nom'])) ?> <?= badge($u['role']) ?></span>
        <form method="post" action="<?= e(url('auth/logout')) ?>"><?= csrf_field() ?>
            <button class="btn btn-sm btn-outline-light"><i class="bi bi-box-arrow-right"></i></button>
        </form>
    </div>
</nav>
<div class="container-fluid">
    <div class="row">
        <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block collapse bg-body-tertiary sidebar py-3">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link<?= $curMod === $dashboard[0] ? ' active' : '' ?>" href="<?= e(url($dashboard[0])) ?>"><i class="bi <?= e($dashboard[2]) ?> me-2"></i><?= e($dashboard[1]) ?></a>
                </li>
                <?php foreach ($sections as $section): ?>
                    <li>
                        <details class="sidebar-section" open>
                            <summary class="nav-header text-uppercase small text-muted px-3 mt-3 mb-1"><?= e($section['title']) ?></summary>
                            <ul class="nav flex-column">
                                <?php foreach ($section['items'] as $m):
                                    $active = str_contains($m[0], '/') ? $cur === $m[0] : $curMod === $m[0]; ?>
                                    <li class="nav-item">
                                        <a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= e(url($m[0])) ?>"><i class="bi <?= e($m[2]) ?> me-2"></i><?= e($m[1]) ?></a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <main class="col-md-9 col-lg-10 ms-sm-auto px-md-4 py-4">
            <?php foreach (flash() as [$type, $msg]): ?>
                <div class="alert alert-<?= e($type) ?> alert-dismissible fade show"><?= e($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<?php
$copyright = setting('copyright_footer', '© {year} {societe_nom}');
if ($copyright !== '') {
    $copyright = strtr($copyright, [
        '{year}' => date('Y'),
        '{societe_nom}' => setting('societe_nom', 'Ma Petite Entreprise'),
    ]);
}
?>
<?php if ($copyright !== ''): ?>
    <footer class="text-center text-muted small py-3"><?= e($copyright) ?></footer>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<script src="<?= e(asset('js/pwa.js')) ?>"></script>
</body>
</html>
