<h1 class="h3 mb-3"><?= $row['id'] ? 'Modifier' : 'Créer' ?> un modèle</h1>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="card" style="max-width:760px"><?= csrf_field() ?>
<input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
<div class="card-body"><div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="template-name">Nom</label><input id="template-name" class="form-control" name="nom" maxlength="100" required value="<?= e($row['nom']) ?>"></div>
    <div class="col-md-6"><label class="form-label" for="template-type">Type</label><select id="template-type" class="form-select" name="type">
        <?php foreach (DocumentTemplate::TYPES as $key => $label): ?><option value="<?= e($key) ?>" <?= $row['type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label" for="template-layout">Disposition</label><select id="template-layout" name="disposition" class="form-select">
        <?php foreach (['classique' => 'Classique', 'compact' => 'Compacte'] as $key => $label): ?><option value="<?= e($key) ?>" <?= $row['disposition'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label" for="template-color">Couleur du document</label><input id="template-color" type="color" name="couleur" class="form-control form-control-color" value="<?= e($row['couleur']) ?>"></div>
    <div class="col-12"><label><input type="checkbox" name="logo" value="1" <?= $row['logo'] ? 'checked' : '' ?>> Afficher le logo de la société</label></div>
    <?php foreach (['introduction' => 'Introduction du document', 'pied' => 'Texte en pied de document', 'sujet' => 'Objet email par défaut', 'message' => 'Message email par défaut'] as $key => $label): ?>
        <div class="col-12"><label class="form-label" for="template-<?= e($key) ?>"><?= e($label) ?></label>
            <textarea class="form-control" id="template-<?= e($key) ?>" name="<?= e($key) ?>" rows="<?= $key === 'sujet' ? '1' : '3' ?>"><?= e($row[$key]) ?></textarea></div>
    <?php endforeach; ?>
    <div class="col-12 form-text">Variables disponibles : {numero}, {client}, {nom}, {prenom}, {societe}. {nom} et {prenom} correspondent aux champs du client ; ils restent vides si non renseignés. Les champs email vides utilisent les textes habituels. Les rappels utilisent le message email comme texte du rappel.</div>
    <div class="col-12"><label><input type="checkbox" name="actif" value="1" <?= $row['actif'] ? 'checked' : '' ?>> Modèle actif</label></div>
</div></div><div class="card-footer"><button class="btn btn-primary">Enregistrer</button> <a class="btn btn-outline-secondary" href="<?= e(url('templates')) ?>">Annuler</a></div>
</form>
