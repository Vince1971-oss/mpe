<?php
$isF = $route === 'factures';
$reste = $isF ? round($doc['montant_ttc'] - $doc['paye'], 2) : 0;
$th = 'style="text-align:left;border-bottom:2px solid #ccc;padding:6px"';
$thr = 'style="text-align:right;border-bottom:2px solid #ccc;padding:6px"';
$td = 'style="border-bottom:1px solid #eee;padding:6px;vertical-align:top"';
$tdr = 'style="border-bottom:1px solid #eee;padding:6px;text-align:right;white-space:nowrap"';
$template = DocumentTemplate::decode($doc['template_snapshot'] ?? null);
?>
<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#222;max-width:680px">
    <div style="margin-bottom:16px"><?= nl2br(e($message)) ?></div>
    <?php if ($template && $template['introduction'] !== ''): ?><p><?= nl2br(e(DocumentTemplate::text($template['introduction'], $doc, $client))) ?></p><?php endif; ?>
    <h2 style="margin:0 0 4px;color:<?= e($template['couleur'] ?? '#222222') ?>"><?= $isF ? 'Facture' : 'Devis' ?> <?= e($doc['numero']) ?></h2>
    <div style="color:#666;margin-bottom:12px">Date : <?= e(dfr($doc[$dateField])) ?> — <?= $isF ? 'Échéance' : 'Validité' ?> : <?= e(dfr($doc[$dueField])) ?: '—' ?></div>
    <table style="border-collapse:collapse;width:100%">
        <tr><th <?= $th ?>>Description</th><th <?= $thr ?>>Qté</th><th <?= $thr ?>>PU HT</th><th <?= $thr ?>>TVA</th><th <?= $thr ?>>Total HT</th></tr>
        <?php foreach ($lines as $l): ?>
            <tr><td <?= $td ?>><?= nl2br(e($l['description'])) ?></td><td <?= $tdr ?>><?= e(num($l['quantite'])) ?></td><td <?= $tdr ?>><?= e(money($l['prix_unitaire'])) ?></td>
                <td <?= $tdr ?>><?= e(num($l['taux_tva'])) ?> %</td><td <?= $tdr ?>><?= e(money($l['montant_ht'])) ?></td></tr>
        <?php endforeach; ?>
    </table>
    <table style="border-collapse:collapse;margin:12px 0 0 auto">
        <tr><td style="padding:3px 12px">Sous-total HT après remises par article</td><td style="text-align:right"><?= e(money((float) $doc['montant_ht'] + (float) ($doc['remise_montant'] ?? 0))) ?></td></tr>
        <?php if (($doc['remise_montant'] ?? 0) > 0): ?><tr><td style="padding:3px 12px">Remise générale (<?= e(num($doc['remise_taux'] ?? 0)) ?> %)</td><td style="text-align:right">- <?= e(money($doc['remise_montant'])) ?></td></tr><?php endif; ?>
        <tr><td style="padding:3px 12px">Total HT</td><td style="text-align:right"><?= e(money($doc['montant_ht'])) ?></td></tr>
        <tr><td style="padding:3px 12px">TVA</td><td style="text-align:right"><?= e(money($doc['montant_tva'])) ?></td></tr>
        <tr><td style="padding:3px 12px"><strong>Total TTC</strong></td><td style="text-align:right"><strong><?= e(money($doc['montant_ttc'])) ?></strong></td></tr>
        <?php if ($isF && $doc['paye'] > 0): ?>
            <tr><td style="padding:3px 12px">Déjà payé</td><td style="text-align:right"><?= e(money($doc['paye'])) ?></td></tr>
            <tr><td style="padding:3px 12px"><strong>Reste dû</strong></td><td style="text-align:right"><strong><?= e(money($reste)) ?></strong></td></tr>
        <?php endif; ?>
    </table>
    <div style="margin-top:20px;color:#666;font-size:12px">
        <?php if ($isF && setting('societe_iban')): ?>Paiement par virement sur : <strong><?= e(setting('societe_iban')) ?></strong> — bénéficiaire : <?= e(payment_beneficiary()) ?> — communication : <?= e(PaymentReference::invoice($doc)) ?><br><?php endif; ?>
        <?= nl2br(e($template ? DocumentTemplate::text($template['pied'], $doc, $client) : setting('mention_facture'))) ?>
    </div>
    <div style="margin-top:20px;border-top:1px solid #ddd;padding-top:10px;color:#666;font-size:12px">
        <strong><?= e(setting('societe_nom')) ?></strong><br><?= nl2br(e(setting('societe_adresse'))) ?><br>
        <?= e(setting('societe_email')) ?> <?= e(setting('societe_telephone')) ?>
        <?php if (setting('societe_tva')): ?><br>TVA : <?= e(setting('societe_tva')) ?><?php endif; ?>
    </div>
</div>
