<h1 class="h3 mb-3">Paramètres</h1>
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link active" href="<?= e(url('settings')) ?>">Société</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings/mail')) ?>">Email (SMTP)</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings/backup')) ?>">Sauvegardes automatiques</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings/calendar')) ?>">Google Calendar</a></li>
</ul>
<?php foreach ($errors ?? [] as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="card shadow-sm" style="max-width:760px"><?= csrf_field() ?>
<div class="card-body"><div class="row g-3">
    <?php foreach ($keys as $k => $label): ?>
        <div class="col-12"><label class="form-label"><?= e($label) ?></label>
            <?php if (in_array($k, ['societe_adresse', 'mention_facture', 'copyright_footer'], true)): ?>
                <textarea name="<?= e($k) ?>" class="form-control" rows="2"><?= e($values[$k]) ?></textarea>
            <?php else: ?>
                <input name="<?= e($k) ?>" class="form-control" value="<?= e($values[$k]) ?>">
            <?php endif; ?></div>
            <?php if ($k === 'societe_titulaire_compte'): ?><div class="col-12 form-text mt-1">Facultatif : si ce champ est vide, le nom de la société sera utilisé pour les paiements.</div><?php endif; ?>
    <?php endforeach; ?>
    <div class="col-12">
        <label class="form-label">Logo des devis et factures</label>
        <?php if ($logoSrc): ?><div class="mb-2"><img src="<?= e($logoSrc) ?>" alt="Logo actuel" class="img-thumbnail" style="max-width:180px;max-height:100px"></div><?php endif; ?>
        <input type="file" name="logo_documents" class="form-control" accept="image/jpeg,image/png,image/gif">
        <div class="form-text">Formats JPG, PNG ou GIF, 10 Mo maximum. Un nouveau logo remplace l’actuel.</div>
    </div>
</div></div>
<div class="card-footer d-flex justify-content-between align-items-center"><button class="btn btn-primary">Enregistrer</button><span class="text-muted small">Version <?= e($version) ?></span></div>
</form>
