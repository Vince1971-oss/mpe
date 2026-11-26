<?php

require dirname(__DIR__) . '/app/services/PaymentReference.php';

function checkReference(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

checkReference(PaymentReference::normalize('structuree', '123456789002') === '+++123/4567/89002+++', 'Normalisation incorrecte.');
checkReference(PaymentReference::normalize('structuree', '000000009797') === '+++000/0000/09797+++', 'La clé 97 doit être acceptée pour un reste nul.');
checkReference(PaymentReference::normalize('libre', '  Maintenance-2026  ') === 'Maintenance-2026', 'Communication libre incorrecte.');
foreach ([['structuree', '123456789003'], ['structuree', '+++123/4567/89003+++'], ['structuree', '123'],
    ['libre', "test\ninjection"], ['libre', ''], ['libre', str_repeat('a', 141)], ['invalide', '123456789002']] as [$type, $reference]) {
    try {
        PaymentReference::normalize($type, $reference);
        throw new RuntimeException('Communication invalide acceptée.');
    } catch (InvalidArgumentException $expected) {
    }
}
for ($i = 0; $i < 100; $i++) {
    $generated = PaymentReference::generate();
    checkReference(PaymentReference::normalize('structuree', $generated) === $generated, 'Communication générée invalide.');
}
checkReference(PaymentReference::invoice(['numero' => 'FAC-1']) === 'FAC-1', 'Facture existante modifiée.');
checkReference(PaymentReference::invoice(['numero' => 'FAC-1', 'communication_paiement' => 'ABO-1']) === 'ABO-1', 'Communication de facture ignorée.');
echo "Communications libres et structurées : validation et génération vérifiées.\n";
