<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Notifications</h1>
    <div class="d-flex gap-2">
        <form method="post" action="<?= e(url('notifications/read')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary">Tout marquer comme lu</button></form>
        <form method="post" action="<?= e(url('notifications/clear')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Supprimer les lues</button></form>
    </div>
</div>
<div class="list-group shadow-sm">
<?php foreach ($items as $n): ?>
    <div class="list-group-item d-flex justify-content-between align-items-start <?= $n['lu'] ? 'text-muted' : 'list-group-item-warning' ?>">
        <div><div class="fw-semibold"><?= e($n['titre']) ?></div><div><?= e($n['message']) ?></div><small><?= e(dfr($n['created_at'])) ?></small></div>
        <?php if (!$n['lu']): ?><form method="post" action="<?= e(url('notifications/read')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
            <button class="btn btn-sm btn-outline-secondary" title="Marquer comme lu"><i class="bi bi-check2"></i></button></form><?php endif; ?>
    </div>
<?php endforeach; ?>
<?php if (!$items): ?><div class="list-group-item text-muted">Aucune notification.</div><?php endif; ?>
</div>
