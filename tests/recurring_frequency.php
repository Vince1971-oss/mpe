<?php
require dirname(__DIR__) . '/app/bootstrap.php';

$cases = [
    ['hebdomadaire', '2024-01-31', '2024-02-28', '2024-03-06'],
    ['mensuelle', '2024-01-31', '2024-01-31', '2024-02-29'],
    ['mensuelle', '2024-01-31', '2024-02-29', '2024-03-31'],
    ['trimestrielle', '2024-01-31', '2024-01-31', '2024-04-30'],
    ['trimestrielle', '2024-01-31', '2024-04-30', '2024-07-31'],
    ['semestrielle', '2024-08-31', '2024-08-31', '2025-02-28'],
    ['semestrielle', '2024-08-31', '2025-02-28', '2025-08-31'],
    ['annuelle', '2024-02-29', '2024-02-29', '2025-02-28'],
    ['annuelle', '2024-02-29', '2027-02-28', '2028-02-29'],
    ['annuelle', '2024-01-31', '2024-02-29', '2025-02-28'],
];
foreach ($cases as [$frequency, $start, $current, $expected]) {
    $actual = RecurringExpense::nextDate($start, $current, $frequency);
    if ($actual !== $expected) {
        throw new RuntimeException("$frequency : $current → $actual, attendu $expected");
    }
}
try {
    RecurringExpense::nextDate('2024-01-01', '2024-01-01', 'invalide');
    throw new RuntimeException('Une fréquence invalide doit être refusée.');
} catch (InvalidArgumentException $expected) {
}
echo "Fréquences : " . count($cases) . " cas validés.\n";
