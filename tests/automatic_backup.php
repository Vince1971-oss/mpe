<?php
require dirname(__DIR__) . '/app/bootstrap.php';

function assertBackup(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$base = ['backup_enabled' => '1', 'backup_frequency' => 'daily', 'backup_time' => '02:00', 'backup_retention' => '30'];
assertBackup(AutomaticBackup::validate($base) === [], 'Les paramètres valides doivent être acceptés.');
foreach ([
    ['backup_enabled' => '2'],
    ['backup_frequency' => 'invalid'],
    ['backup_time' => '25:00'],
    ['backup_retention' => '0'],
    ['backup_retention' => '1001'],
    ['backup_retention' => '1.5'],
] as $invalid) {
    assertBackup(AutomaticBackup::validate(array_replace($base, $invalid)) !== [], 'Les paramètres invalides doivent être refusés.');
}

$cases = [
    [$base, '2026-12-01 01:59:00', false],
    [$base, '2026-12-01 02:00:00', true],
    [array_replace($base, ['backup_enabled' => '0']), '2026-12-01 03:00:00', false],
    [array_replace($base, ['backup_last_success' => '2026-12-01 02:00:00']), '2026-12-01 03:00:00', false],
    [array_replace($base, ['backup_last_success' => '2026-11-30 02:00:00']), '2026-12-01 03:00:00', true],
    [array_replace($base, ['backup_last_success' => '2026-11-29 02:00:00']), '2026-12-01 01:00:00', true],
    [array_replace($base, ['backup_last_success' => '2026-11-30 02:00:00']), '2026-12-01 01:00:00', false],
    [array_replace($base, ['backup_frequency' => 'weekly', 'backup_last_success' => '2026-11-30 02:01:00']), '2026-12-01 03:00:00', false],
    [array_replace($base, ['backup_frequency' => 'weekly', 'backup_last_success' => '2026-11-23 02:01:00']), '2026-12-01 03:00:00', true],
    [array_replace($base, ['backup_frequency' => 'monthly', 'backup_last_success' => '2026-11-01 02:00:00']), '2026-12-01 02:00:00', true],
    [array_replace($base, ['backup_frequency' => 'monthly', 'backup_last_success' => '2026-12-01 02:00:00']), '2026-12-20 03:00:00', false],
];
foreach ($cases as [$settings, $date, $expected]) {
    assertBackup(AutomaticBackup::isDue($settings, new DateTimeImmutable($date)) === $expected, "Échéance incorrecte : $date");
}
echo "Paramètres et échéances des sauvegardes : tests réussis.\n";
