<div class="d-flex justify-content-between mb-3"><h1 class="h3">Modèles de documents</h1>
    <a class="btn btn-primary" href="<?= e(url('templates/edit')) ?>">Créer un modèle</a></div>
<p>Les documents conservent une copie du modèle choisi. Modifier ou désactiver un modèle ne modifie pas les documents existants.</p>
<div class="table-responsive"><table class="table"><thead><tr><th>Nom</th><th>Type</th><th>Disposition</th><th>État</th><th></th></tr></thead><tbody>
<?php foreach ($templates as $template): ?>
    <tr><td><?= e($template['nom']) ?></td><td><?= e(DocumentTemplate::TYPES[$template['type']] ?? $template['type']) ?></td>
        <td><?= e($template['disposition']) ?></td><td><?= $template['actif'] ? 'Actif' : 'Désactivé' ?></td>
        <td><a href="<?= e(url('templates/edit', ['id' => $template['id']])) ?>">Modifier</a></td></tr>
<?php endforeach; ?>
</tbody></table></div>
