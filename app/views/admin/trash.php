<h1 class="h3 mb-3">Corbeille</h1>
<?php if (!$groups): ?><div class="alert alert-secondary">La corbeille est vide.</div><?php endif; ?>
<?php foreach ($groups as $table => $g): ?>
<div class="card shadow-sm mb-3"><div class="card-header"><?= e($g['label']) ?> <span class="badge text-bg-secondary"><?= count($g['rows']) ?></span></div>
    <table class="table table-sm align-middle mb-0"><tbody>
    <?php foreach ($g['rows'] as $r): ?>
        <tr><td><?= e($r['label']) ?></td><td class="text-muted small">supprimé le <?= e(dfr($r['deleted_at'])) ?></td>
            <td class="text-end text-nowrap">
                <form method="post" action="<?= e(url('trash/restore')) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <button class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-counterclockwise"></i> Restaurer</button></form>
                <form method="post" action="<?= e(url('trash/purge')) ?>" class="d-inline" onsubmit="return confirm('Suppression définitive, irréversible. Continuer ?')"><?= csrf_field() ?><input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button></form>
            </td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
<?php endforeach; ?>
