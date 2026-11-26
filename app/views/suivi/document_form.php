<h1 class="h3 mb-3">Ajouter un document</h1>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card shadow-sm" style="max-width:720px"><?= csrf_field() ?>
<div class="card-body"><div class="row g-3">
    <div class="col-12"><label class="form-label">Fichier (max <?= round(CONFIG['app']['max_upload'] / 1048576) ?> Mo)</label><input type="file" name="fichier" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label">Catégorie</label><select name="category_id" class="form-select"><option value="">—</option>
        <?php foreach ($categories as $k => $l): ?><option value="<?= (int) $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">Client</label><select name="client_id" class="form-select"><option value="">—</option>
        <?php foreach ($clients as $k => $l): ?><option value="<?= (int) $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">Fournisseur</label><select name="fournisseur_id" class="form-select"><option value="">—</option>
        <?php foreach ($fournisseurs as $k => $l): ?><option value="<?= (int) $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
</div></div>
<div class="card-footer d-flex gap-2"><button class="btn btn-primary">Téléverser</button><a class="btn btn-outline-secondary" href="<?= e(url('documents')) ?>">Annuler</a></div>
</form>
