<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Paiements <small class="text-muted fs-6">(<?= (int) $res['total'] ?>)</small></h1>
    <div class="d-flex gap-2">
        <form class="d-flex" method="get"><input type="hidden" name="r" value="paiements">
            <input class="form-control form-control-sm" name="q" placeholder="Rechercher…" value="<?= e($q) ?>"></form>
        <a class="btn btn-primary btn-sm" href="<?= e(url('paiements/create')) ?>"><i class="bi bi-plus-lg"></i> Nouveau</a>
    </div>
</div>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>Date</th><th>Facture</th><th>Client</th><th>Mode</th><th>Référence</th><th class="text-end">Montant</th></tr></thead>
    <tbody>
    <?php foreach ($res['rows'] as $p): ?>
        <tr><td><?= e(dfr($p['date_paiement'])) ?></td>
            <td><a href="<?= e(url('factures/show', ['id' => $p['facture_id']])) ?>"><?= e($p['facture_numero']) ?></a></td>
            <td><?= e($p['client_label']) ?></td><td><?= e($modes[$p['mode_paiement']] ?? '') ?></td><td><?= e($p['reference_paiement']) ?></td>
            <td class="text-end"><?= e(money($p['montant'])) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$res['rows']): ?><tr><td colspan="6" class="text-center text-muted py-4">Aucun paiement.</td></tr><?php endif; ?>
    </tbody></table></div></div>
<div class="mt-3"><?= pager($res['page'], $res['pages']) ?></div>
