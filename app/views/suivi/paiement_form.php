<h1 class="h3 mb-3">Nouveau paiement</h1>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="card shadow-sm" style="max-width:720px"><?= csrf_field() ?>
<div class="card-body"><div class="row g-3">
    <div class="col-12"><label class="form-label">Facture</label>
        <select name="facture_id" class="form-select" required onchange="if(this.value)location='<?= e(url('paiements/create')) ?>&facture_id='+this.value">
            <option value="">— Choisir —</option>
            <?php foreach ($open as $f): ?><option value="<?= (int) $f['id'] ?>" <?= $facture && (int) $facture['id'] === (int) $f['id'] ? 'selected' : '' ?>>
                <?= e($f['numero'] . ' — ' . $f['client_label'] . ' — reste ' . money($f['montant_ttc'] - $f['paye'])) ?></option><?php endforeach; ?>
        </select></div>
    <?php $reste = $facture ? round($facture['montant_ttc'] - $facture['paye'], 2) : ''; ?>
    <div class="col-md-4"><label class="form-label">Montant (€)</label><input type="number" step="0.01" min="0.01" name="montant" class="form-control" required value="<?= e(old('montant', $reste)) ?>"></div>
    <div class="col-md-4"><label class="form-label">Date</label><input type="date" name="date_paiement" class="form-control" required value="<?= e(old('date_paiement', date('Y-m-d'))) ?>"></div>
    <div class="col-md-4"><label class="form-label">Mode</label>
        <select name="mode_paiement" class="form-select" required>
            <?php foreach ($modes as $k => $l): ?><option value="<?= e($k) ?>" <?= old('mode_paiement', 'virement') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select></div>
    <div class="col-md-6"><label class="form-label">Référence</label><input name="reference_paiement" class="form-control" value="<?= e(old('reference_paiement')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Commentaire</label><input name="commentaire" class="form-control" value="<?= e(old('commentaire')) ?>"></div>
</div></div>
<div class="card-footer d-flex gap-2"><button class="btn btn-primary">Enregistrer</button><a class="btn btn-outline-secondary" href="<?= e(url('paiements')) ?>">Annuler</a></div>
</form>
