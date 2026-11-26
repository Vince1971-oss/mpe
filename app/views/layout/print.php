<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title><?= e($doc['numero'] ?? 'Document') ?></title>
    <link rel="icon" type="image/jpeg" href="<?= e(asset('images/VDev_favicon.jpg')) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset('images/apple-touch-icon.png')) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body class="bg-white">
<div class="container py-4 print-sheet">
    <div class="no-print mb-3 d-flex gap-2">
        <button class="btn btn-primary" onclick="window.print()">Imprimer / Enregistrer en PDF</button>
        <a class="btn btn-outline-secondary" href="javascript:history.back()">Retour</a>
    </div>
    <?= $content ?>
</div>
</body>
</html>
