<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0"><?= e($title) ?> <small class="text-muted fs-6">(<?= (int) $res['total'] ?>)</small></h1>
    <div class="d-flex gap-2">
        <form class="d-flex gap-2" method="get">
            <input type="hidden" name="r" value="<?= e($route) ?>">
            <select name="statut" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Tous statuts</option>
                <?php foreach ($statuses as $k => $l): ?><option value="<?= e($k) ?>" <?= ($_GET['statut'] ?? '') === $k ? 'selected' : '' ?>><?= e($filterLabels[$k] ?? $l) ?></option><?php endforeach; ?>
                <?php foreach ($extraFilters as $k => $f): ?><option value="<?= e($k) ?>" <?= ($_GET['statut'] ?? '') === $k ? 'selected' : '' ?>><?= e($f[0]) ?></option><?php endforeach; ?>
            </select>
            <input class="form-control form-control-sm" name="q" placeholder="N° ou client…" value="<?= e($q) ?>">
        </form>
        <a class="btn btn-primary btn-sm text-nowrap" href="<?= e(url($route . '/create')) ?>"><i class="bi bi-plus-lg"></i> Nouveau</a>
    </div>
</div>
<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr>
        <th>N°</th><th>Client</th><th>Date</th><th><?= $route === 'devis' ? 'Validité' : 'Échéance' ?></th>
        <th class="text-end">HT</th><th class="text-end">TTC</th>
        <?php if ($route === 'factures'): ?><th class="text-end">Reste dû</th><?php endif; ?>
        <th>Statut</th><th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($res['rows'] as $r): ?>
        <tr>
            <td><a href="<?= e(url($route . '/show', ['id' => $r['id']])) ?>" class="fw-semibold text-decoration-none"><?= e($r['numero']) ?></a></td>
            <td><?= e($r['client_label']) ?></td>
            <td><?= e(dfr($r[$dateField])) ?></td>
            <td><?= e(dfr($r[$dueField])) ?></td>
            <td class="text-end"><?= e(money($r['montant_ht'])) ?></td>
            <td class="text-end"><?= e(money($r['montant_ttc'])) ?></td>
            <?php if ($route === 'factures'): ?><td class="text-end"><?= in_array($r['statut'], ['brouillon'], true) ? '' : e(money($r['montant_ttc'] - $r['paye'])) ?></td><?php endif; ?>
            <td><?= badge($r['statut']) ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url($route . '/show', ['id' => $r['id']])) ?>" title="Voir"><i class="bi bi-eye"></i></a>
                <a class="btn btn-sm btn-outline-primary" href="<?= e(url($route . '/edit', ['id' => $r['id']])) ?>" title="Modifier"><i class="bi bi-pencil"></i></a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$res['rows']): ?><tr><td colspan="9" class="text-center text-muted py-4">Aucun résultat.</td></tr><?php endif; ?>
    </tbody>
</table>
</div></div>
<div class="mt-3"><?= pager($res['page'], $res['pages']) ?></div>
