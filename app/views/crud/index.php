<?php
$canDelete = is_role('admin', 'manager');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0"><?= e($title) ?> <small class="text-muted fs-6">(<?= (int) $res['total'] ?>)</small></h1>
    <div class="d-flex gap-2">
        <form class="d-flex" method="get">
            <input type="hidden" name="r" value="<?= e($route) ?>">
            <?php if (isset($_GET['statut'])): ?><input type="hidden" name="statut" value="<?= e($_GET['statut']) ?>"><?php endif; ?>
            <?php if ($route === 'categories' && $categoryFilter !== ''): ?><input type="hidden" name="type" value="<?= e($categoryFilter) ?>"><?php endif; ?>
            <input class="form-control form-control-sm" name="q" placeholder="Rechercher…" value="<?= e($q) ?>">
        </form>
        <a class="btn btn-primary btn-sm" href="<?= e(url($route . '/create')) ?>"><i class="bi bi-plus-lg"></i> Nouveau</a>
    </div>
</div>
<?php if ($route === 'tasks'): ?>
    <ul class="nav nav-pills mb-3">
        <?php foreach ([''=>'Toutes', 'ouvertes'=>'Ouvertes', 'a_faire'=>'À faire', 'en_cours'=>'En cours', 'termine'=>'Terminées'] as $k => $l): ?>
            <li class="nav-item"><a class="nav-link py-1<?= ($_GET['statut'] ?? '') === (string) $k ? ' active' : '' ?>" href="<?= e(url('tasks', $k !== '' ? ['statut' => $k] : [])) ?>"><?= e($l) ?></a></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php if ($route === 'categories'): ?>
    <ul class="nav nav-pills mb-3">
        <?php foreach (['' => 'Toutes', 'product' => 'Revenus (produits / services)', 'expense' => 'Dépenses'] as $type => $label):
            $params = $q !== '' ? ['q' => $q] : [];
            if ($type !== '') {
                $params['type'] = $type;
            } ?>
            <li class="nav-item"><a class="nav-link py-1<?= $categoryFilter === (string) $type ? ' active' : '' ?>" href="<?= e(url('categories', $params)) ?>"><?= e($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<div class="card shadow-sm"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr>
            <?php foreach ($listCols as $k => $c): ?><th><?= e($c[0]) ?></th><?php endforeach; ?>
            <th class="text-end">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($res['rows'] as $r): ?>
            <tr>
                <?php foreach ($listCols as $k => $c): ?><td><?= cell($r[$k] ?? null, $c[1] ?? 'text') ?></td><?php endforeach; ?>
                <td class="text-end text-nowrap">
                    <?php if ($route === 'tasks' && $r['statut'] !== 'termine'): ?>
                        <form method="post" action="<?= e(url('tasks/status')) ?>" class="d-inline"><?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="statut" value="termine">
                            <button class="btn btn-sm btn-outline-success" title="Terminer"><i class="bi bi-check2"></i></button>
                        </form>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(url($route . '/edit', ['id' => $r['id']])) ?>" title="Modifier"><i class="bi bi-pencil"></i></a>
                    <?php if ($canDelete): ?>
                    <form method="post" action="<?= e(url($route . '/delete')) ?>" class="d-inline" onsubmit="return confirm('Supprimer cet élément ?')">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$res['rows']): ?><tr><td colspan="<?= count($listCols) + 1 ?>" class="text-center text-muted py-4">Aucun résultat.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div></div>
<div class="mt-3"><?= pager($res['page'], $res['pages']) ?></div>
