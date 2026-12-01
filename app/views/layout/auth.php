<!doctype html>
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
<body class="bg-body-tertiary">
<div class="container" style="max-width:440px;margin-top:8vh">
    <div class="text-center mb-4"><img src="<?= e(asset('images/logo.png')) ?>" alt="" class="auth-logo mb-2"><h1 class="h4"><?= e(setting('societe_nom', 'Ma Petite Entreprise')) ?></h1></div>
    <?php foreach (flash() as [$type, $msg]): ?>
        <div class="alert alert-<?= e($type) ?>"><?= e($msg) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</div>
<script src="<?= e(asset('js/pwa.js')) ?>"></script>
</body>
</html>
