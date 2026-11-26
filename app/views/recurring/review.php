<h1 class="h3 mb-3">Traiter l’échéance — <?= e($row['nom']) ?></h1>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="card shadow-sm" style="max-width:760px"><?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
    <input type="hidden" name="echeance" value="<?= e($row['prochaine_echeance']) ?>">
    <input type="hidden" name="version" value="<?= e($version) ?>">
    <div class="card-body">
        <p>Échéance : <strong><?= e(dfr($row['prochaine_echeance'])) ?></strong><br>
            Catégorie : <?= e($row['category_nom']) ?><br>Fournisseur : <?= e($row['fournisseur_nom'] ?: '—') ?><br>
            TVA : <?= e(num($row['taux_tva'])) ?> %</p>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="date_depense">Date de la dépense</label>
                <input class="form-control" id="date_depense" name="date_depense" type="date" required value="<?= e($form['date_depense']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="montant">Montant TTC (€)</label>
                <input class="form-control" id="montant" name="montant" type="number" step="0.01" min="0.01" required value="<?= e($form['montant']) ?>"></div>
        </div>
        <p class="form-text mt-2">Ces changements concernent uniquement cette dépense. La TVA est calculée automatiquement.</p>
    </div>
    <div class="card-footer d-flex flex-wrap gap-2">
        <button class="btn btn-primary" name="decision" value="valider">Valider et créer la dépense</button>
        <button class="btn btn-outline-danger" name="decision" value="rejeter" formnovalidate onclick="return confirm('Rejeter cette échéance sans créer de dépense ?')">Rejeter</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('recurringexpenses')) ?>">Annuler</a>
    </div>
</form>
