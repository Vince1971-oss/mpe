<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Documents <small class="text-muted fs-6">(<?= (int) $res['total'] ?>)</small></h1>
    <div class="d-flex gap-2">
        <form class="d-flex gap-2" method="get"><input type="hidden" name="r" value="documents">
            <select name="category_id" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Toutes catégories</option>
                <?php foreach ($categories as $k => $l): ?><option value="<?= (int) $k ?>" <?= (int) ($_GET['category_id'] ?? 0) === (int) $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            <input class="form-control form-control-sm" name="q" placeholder="Rechercher…" value="<?= e($q) ?>"></form>
        <a class="btn btn-primary btn-sm text-nowrap" href="<?= e(url('documents/create')) ?>"><i class="bi bi-upload"></i> Ajouter</a>
    </div>
</div>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>Fichier</th><th>Catégorie</th><th>Client</th><th>Fournisseur</th><th>Taille</th><th>Ajouté</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($res['rows'] as $d): ?>
        <tr><td><a href="<?= e(url('documents/download', ['id' => $d['id']])) ?>" target="_blank"><i class="bi bi-file-earmark"></i> <?= e($d['nom_fichier']) ?></a></td>
            <td><?= cell($d['category_nom']) ?></td><td><?= cell($d['client_nom']) ?></td><td><?= cell($d['fournisseur_nom']) ?></td>
            <td><?= e(num($d['taille'] / 1024, 0)) ?> Ko</td><td><?= e(dfr($d['created_at'])) ?><br><small class="text-muted"><?= e($d['user_label']) ?></small></td>
            <td class="text-end"><?php if (is_role('admin', 'manager')): ?>
                <form method="post" action="<?= e(url('documents/delete')) ?>" onsubmit="return confirm('Supprimer ce document ?')"><?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$res['rows']): ?><tr><td colspan="7" class="text-center text-muted py-4">Aucun document.</td></tr><?php endif; ?>
    </tbody></table></div></div>
<div class="mt-3"><?= pager($res['page'], $res['pages']) ?></div>
