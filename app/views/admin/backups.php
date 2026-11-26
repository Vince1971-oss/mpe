<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Sauvegardes</h1>
    <form method="post" action="<?= e(url('backups/create')) ?>"><?= csrf_field() ?><button class="btn btn-primary btn-sm"><i class="bi bi-database-add"></i> Nouvelle sauvegarde</button></form>
</div>
<div class="card shadow-sm"><table class="table align-middle mb-0">
    <thead class="table-light"><tr><th>Fichier</th><th>Date</th><th>Taille</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($files as $f): ?>
        <tr><td><?= e($f['name']) ?></td><td><?= e(dfr($f['date'])) ?></td><td><?= e(num($f['size'] / 1024, 0)) ?> Ko</td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="<?= e(url('backups/download', ['file' => $f['name']])) ?>"><i class="bi bi-download"></i></a>
                <form method="post" action="<?= e(url('backups/delete')) ?>" class="d-inline" onsubmit="return confirm('Supprimer cette sauvegarde ?')"><?= csrf_field() ?>
                    <input type="hidden" name="file" value="<?= e($f['name']) ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
            </td></tr>
    <?php endforeach; ?>
    <?php if (!$files): ?><tr><td colspan="4" class="text-center text-muted py-4">Aucune sauvegarde.</td></tr><?php endif; ?>
    </tbody></table></div>
<p class="text-muted small mt-2">Les sauvegardes (structure + données) sont stockées dans <code>storage/backups</code>. Les fichiers téléversés (<code>storage/documents</code>) ne sont pas inclus.</p>
