<div class="d-flex justify-content-between mb-4">
    <div><h2 class="h4"><?= e(setting('societe_nom')) ?></h2>
        <div class="small"><?= nl2br(e(setting('societe_adresse'))) ?><br><?= e(setting('societe_email')) ?> <?= e(setting('societe_telephone')) ?></div></div>
    <div class="text-end"><h1 class="h3">Rappel amiable</h1><div>Établi le <?= e(dfr(date('Y-m-d'))) ?></div></div>
</div>
<div class="border rounded p-3 mb-4" style="max-width:360px;margin-left:auto">
    <strong><?= e($doc['client_label']) ?></strong><br>
    <?= nl2br(e($client['adresse'] ?? '')) ?><br><?= e(trim(($client['code_postal'] ?? '') . ' ' . ($client['ville'] ?? ''))) ?><br><?= e($client['pays'] ?? '') ?>
</div>
<?php require ROOT . '/app/views/sales/reminder_content.php'; ?>
