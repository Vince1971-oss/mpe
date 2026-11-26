<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Logs <small class="text-muted fs-6">(<?= (int) $total ?>)</small></h1>
    <form method="get" class="d-flex gap-2"><input type="hidden" name="r" value="logs">
        <select name="module" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Tous modules</option>
            <?php foreach ($modules as $mod): ?><option <?= $m === $mod ? 'selected' : '' ?>><?= e($mod) ?></option><?php endforeach; ?></select>
        <input name="q" class="form-control form-control-sm" placeholder="Rechercher…" value="<?= e($q) ?>"></form>
</div>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead class="table-light"><tr><th>Date</th><th>Utilisateur</th><th>Module</th><th>Action</th><th>Détails</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $l): ?>
        <tr><td class="text-nowrap"><?= e(dfr($l['created_at'])) ?></td><td><?= e(trim((string) $l['user_label']) ?: '—') ?></td><td><?= e($l['module']) ?></td>
            <td><?= e($l['action']) ?></td><td><?= e($l['details']) ?></td><td><?= e($l['adresse_ip']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div></div>
<div class="mt-3"><?= pager($page, $pages) ?></div>
