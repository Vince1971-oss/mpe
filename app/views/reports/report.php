<?php
$tabs = ['ca' => "Chiffre d'affaires", 'depenses' => 'Dépenses', 'benefice' => 'Bénéfice', 'tva' => 'TVA'];
$max = !empty($chart) ? max(1, max(array_map('abs', $chart))) : 1;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Rapport : <?= e($title) ?></h1>
    <div class="d-flex gap-2">
    <?php if ($name === 'tva'): ?>
        <form method="get" action="<?= e(url()) ?>" class="d-flex gap-2">
            <input type="hidden" name="r" value="reports/export">
            <input type="hidden" name="year" value="<?= (int) $year ?>">
            <select name="quarter" class="form-select form-select-sm">
                <?php for ($q = 1; $q <= 4; $q++): ?><option value="<?= $q ?>">T<?= $q ?></option><?php endfor; ?>
            </select>
            <button class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Export Excel</button>
        </form>
    <?php endif; ?>
    <form method="get" class="d-flex gap-2"><input type="hidden" name="r" value="reports/<?= e($name) ?>">
        <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
            <?php for ($y = (int) date('Y') + 1; $y >= (int) date('Y') - 6; $y--): ?><option <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?>
        </select></form></div>
</div>
<ul class="nav nav-tabs mb-3">
    <?php foreach ($tabs as $k => $l): ?><li class="nav-item"><a class="nav-link<?= $k === $name ? ' active' : '' ?>" href="<?= e(url('reports/' . $k, ['year' => $year])) ?>"><?= e($l) ?></a></li><?php endforeach; ?>
</ul>
<div class="row g-3 mb-3">
    <?php foreach ($cards as $l => $v): ?><div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small"><?= e($l) ?></div><div class="fs-5 fw-bold"><?= e($v) ?></div></div></div></div><?php endforeach; ?>
</div>
<?php if (!empty($chart)): ?>
<div class="card shadow-sm mb-3"><div class="card-body">
    <div class="d-flex align-items-end gap-1" style="height:160px">
        <?php foreach ($chart as $i => $v): ?>
            <div class="flex-fill text-center" title="<?= e(money($v)) ?>">
                <div class="<?= $v < 0 ? 'bg-danger' : 'bg-primary' ?> rounded-top" style="height:<?= round(abs($v) / $max * 140) ?>px;min-height:2px"></div>
                <div class="small text-muted"><?= $i + 1 ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div></div>
<?php endif; ?>
<?php foreach ($tables as $t): ?>
<div class="card shadow-sm mb-3"><div class="card-header"><?= e($t['title']) ?></div>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead class="table-light"><tr><?php foreach ($t['head'] as $i => $h): ?><th class="<?= $i ? 'text-end' : '' ?>"><?= e($h) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($t['rows'] as $r): ?><tr><?php foreach ($r as $i => $c): ?><td class="<?= $i ? 'text-end' : '' ?>"><?= e($c) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
        <?php if (!$t['rows']): ?><tr><td colspan="<?= count($t['head']) ?>" class="text-muted text-center">Aucune donnée.</td></tr><?php endif; ?>
        </tbody>
        <?php if (!empty($t['foot'])): ?><tfoot class="fw-bold"><tr><?php foreach ($t['foot'] as $i => $c): ?><td class="<?= $i ? 'text-end' : '' ?>"><?= e($c) ?></td><?php endforeach; ?></tr></tfoot><?php endif; ?>
    </table></div></div>
<?php endforeach; ?>
<?php if (!empty($note)): ?><p class="text-muted small"><?= e($note) ?></p><?php endif; ?>
