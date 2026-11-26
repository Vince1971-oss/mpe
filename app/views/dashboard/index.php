<h1 class="h3 mb-4">Dashboard</h1>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><a href="<?= e(url('reports/ca')) ?>" class="text-decoration-none"><div class="card stat border-start border-4 border-success shadow-sm"><div class="card-body">
        <div class="text-muted small">CA du mois (HT)</div><div class="fs-4 fw-bold"><?= e(money($ca)) ?></div></div></div></a></div>
    <div class="col-sm-6 col-xl-3"><a href="<?= e(url('expenses')) ?>" class="text-decoration-none"><div class="card stat border-start border-4 border-warning shadow-sm"><div class="card-body">
        <div class="text-muted small">Dépenses du mois (HT)</div><div class="fs-4 fw-bold"><?= e(money($dep)) ?></div></div></div></a></div>
    <div class="col-sm-6 col-xl-3"><a href="<?= e(url('factures', ['statut' => 'impayee'])) ?>" class="text-decoration-none"><div class="card stat border-start border-4 border-danger shadow-sm"><div class="card-body">
        <div class="text-muted small">Factures impayées (<?= (int) $unpaid['n'] ?>)</div><div class="fs-4 fw-bold"><?= e(money($unpaid['total'])) ?></div></div></div></a></div>
    <div class="col-sm-6 col-xl-3"><a href="<?= e(url('devis', ['statut' => 'envoye'])) ?>" class="text-decoration-none"><div class="card stat border-start border-4 border-info shadow-sm"><div class="card-body">
        <div class="text-muted small">Devis en attente (<?= (int) $devis['n'] ?>)</div><div class="fs-4 fw-bold"><?= e(money($devis['total'])) ?></div></div></div></a></div>
</div>
<div class="row g-3">
    <div class="col-lg-6"><div class="card shadow-sm h-100">
        <div class="card-header d-flex justify-content-between"><span>Tâches à faire <span class="badge text-bg-secondary"><?= (int) $tasksCount ?></span></span>
            <a href="<?= e(url('tasks', ['statut' => 'ouvertes'])) ?>" class="small">Tout voir</a></div>
        <ul class="list-group list-group-flush">
            <?php foreach ($tasks as $t): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <a href="<?= e(url('tasks/edit', ['id' => $t['id']])) ?>" class="text-decoration-none"><?= e($t['titre']) ?></a>
                    <span><?= badge($t['priorite']) ?> <small class="text-muted <?= $t['date_echeance'] && $t['date_echeance'] < date('Y-m-d') ? 'text-danger' : '' ?>"><?= e(dfr($t['date_echeance'])) ?></small></span>
                </li>
            <?php endforeach; ?>
            <?php if (!$tasks): ?><li class="list-group-item text-muted">Rien à faire 🎉</li><?php endif; ?>
        </ul>
    </div></div>
    <div class="col-lg-6"><div class="card shadow-sm h-100">
        <div class="card-header">Dernières actions</div>
        <ul class="list-group list-group-flush small">
            <?php foreach ($logs as $l): ?>
                <li class="list-group-item"><span class="text-muted"><?= e(dfr($l['created_at'])) ?></span>
                    <strong><?= e(trim((string) $l['user_label']) ?: 'Système') ?></strong> — <?= e($l['module']) ?> : <?= e($l['action']) ?> <span class="text-muted"><?= e($l['details']) ?></span></li>
            <?php endforeach; ?>
            <?php if (!$logs): ?><li class="list-group-item text-muted">Aucune action.</li><?php endif; ?>
        </ul>
    </div></div>
</div>
