<?php
$months = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
$days = (int) date('t', $first);
$offset = (int) date('N', $first) - 1;
$today = date('Y-m-d');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Agenda — <?= e($months[(int) date('n', $first)] . ' ' . date('Y', $first)) ?></h1>
    <div class="btn-group">
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('agenda', ['m' => $prev])) ?>"><i class="bi bi-chevron-left"></i></a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('agenda')) ?>">Aujourd'hui</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('agenda', ['m' => $next])) ?>"><i class="bi bi-chevron-right"></i></a>
    </div>
</div>
<?php if (is_role('admin')): ?>
    <div class="d-flex justify-content-end gap-2 mb-3">
        <a class="btn btn-outline-primary btn-sm" href="<?= e(url('settings/calendar')) ?>"><i class="bi bi-gear"></i> Google Calendar</a>
        <?php if ($googleCalendarConnected): ?>
            <form method="post" action="<?= e(url('settings/googlesync')) ?>"><?= csrf_field() ?>
                <button class="btn btn-primary btn-sm"><i class="bi bi-arrow-repeat"></i> Synchroniser</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>
<table class="table table-bordered agenda bg-white">
    <thead class="table-light"><tr><?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $d): ?><th><?= $d ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php for ($cell = 0; $cell < ceil(($days + $offset) / 7) * 7; $cell++):
        if ($cell % 7 === 0) echo '<tr>';
        $day = $cell - $offset + 1;
        if ($day < 1 || $day > $days) { echo '<td class="bg-body-tertiary"></td>'; }
        else {
            $date = $ym . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT); ?>
            <td class="<?= $date === $today ? 'table-primary' : '' ?>"><div class="small fw-bold"><?= $day ?></div>
                <?php foreach ($events[$date] ?? [] as $ev): ?>
                    <a href="<?= e($ev['link']) ?>" class="d-block badge text-bg-<?= e($ev['cls']) ?> text-start text-wrap mb-1 text-decoration-none"><?= e($ev['label']) ?></a>
                <?php endforeach; ?></td>
        <?php }
        if ($cell % 7 === 6) echo '</tr>';
    endfor; ?>
    </tbody>
</table>
