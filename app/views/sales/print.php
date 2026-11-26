<?php
$isF = $route === 'factures';
$reste = $isF ? round($doc['montant_ttc'] - $doc['paye'], 2) : 0;
$template = DocumentTemplate::decode($doc['template_snapshot'] ?? null);
?>
<?php if ($template): ?>
<?php if ($template['disposition'] === 'compact'): ?><style>.template-document .table th,.template-document .table td{padding:2px}.template-document .mb-4{margin-bottom:8px!important}.template-document .mt-5{margin-top:16px!important}</style><?php endif; ?>
<div class="template-document" style="color:<?= e($template['couleur']) ?>;border-top:<?= $template['disposition'] === 'compact' ? '4' : '1' ?>px solid <?= e($template['couleur']) ?>;padding-top:8px"><?php endif; ?>
<div class="d-flex justify-content-between mb-4">
    <div>
        <?php if (!$template || $template['logo']): ?><img src="<?= e($template ? $template['logo'] : ($logoSrc ?? company_logo_data_uri() ?? asset('images/logo.png'))) ?>" alt="" class="print-logo mb-2"><?php endif; ?><h2 class="h4"><?= e(setting('societe_nom')) ?></h2>
        <div class="small"><?= nl2br(e(setting('societe_adresse'))) ?><br><?= e(setting('societe_email')) ?> <?= e(setting('societe_telephone')) ?>
            <?php if (setting('societe_tva')): ?><br>TVA : <?= e(setting('societe_tva')) ?><?php endif; ?></div>
    </div>
    <div class="text-end">
        <h1 class="h3 text-uppercase"><?= $isF ? 'Facture' : 'Devis' ?></h1>
        <div class="fw-bold"><?= e($doc['numero']) ?></div>
        <div class="small">Date : <?= e(dfr($doc[$dateField])) ?><br><?= $isF ? 'Échéance' : 'Validité' ?> : <?= e(dfr($doc[$dueField])) ?: '—' ?></div>
    </div>
</div>
<div class="border rounded p-3 mb-4" style="max-width:360px;margin-left:auto">
    <div class="fw-bold"><?= e($doc['client_label']) ?></div>
    <div class="small"><?= nl2br(e($client['adresse'] ?? '')) ?><br><?= e(trim(($client['code_postal'] ?? '') . ' ' . ($client['ville'] ?? ''))) ?><br><?= e($client['pays'] ?? '') ?></div>
</div>
<?php if ($template && $template['introduction'] !== ''): ?><p><?= nl2br(e(DocumentTemplate::text($template['introduction'], $doc, $client))) ?></p><?php endif; ?>
<table class="table table-sm">
    <thead><tr><th>Description</th><th class="text-end">Qté</th><th class="text-end">PU HT</th><th class="text-end">TVA</th><th class="text-end">Remise</th><th class="text-end">Total HT</th></tr></thead>
    <tbody>
    <?php foreach ($lines as $l): ?>
        <tr><td><?= nl2br(e($l['description'])) ?></td><td class="text-end"><?= e(num($l['quantite'])) ?></td><td class="text-end"><?= e(money($l['prix_unitaire'])) ?></td>
            <td class="text-end"><?= e(num($l['taux_tva'])) ?> %</td><td class="text-end"><?= e(num($l['remise_taux'] ?? 0)) ?> %</td><td class="text-end"><?= e(money($l['montant_ht'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
<table class="table table-sm w-auto ms-auto">
    <tr><td>Sous-total HT après remises par article</td><td class="text-end"><?= e(money((float) $doc['montant_ht'] + (float) ($doc['remise_montant'] ?? 0))) ?></td></tr>
    <?php if (($doc['remise_montant'] ?? 0) > 0): ?><tr><td>Remise générale (<?= e(num($doc['remise_taux'] ?? 0)) ?> %)</td><td class="text-end">- <?= e(money($doc['remise_montant'])) ?></td></tr><?php endif; ?>
    <tr><td>Total HT</td><td class="text-end"><?= e(money($doc['montant_ht'])) ?></td></tr>
    <tr><td>TVA</td><td class="text-end"><?= e(money($doc['montant_tva'])) ?></td></tr>
    <tr class="fw-bold"><td>Total TTC</td><td class="text-end"><?= e(money($doc['montant_ttc'])) ?></td></tr>
    <?php if ($isF && $doc['paye'] > 0): ?>
        <tr><td>Déjà payé</td><td class="text-end"><?= e(money($doc['paye'])) ?></td></tr>
        <tr class="fw-bold"><td>Reste dû</td><td class="text-end"><?= e(money($reste)) ?></td></tr>
    <?php endif; ?>
</table>
<?php if ($isF && !empty($paymentQr)): ?>
<div class="payment-qr">
    <img src="<?= e($paymentQr) ?>" width="160" height="160" alt="QR code de paiement de <?= e(money($reste)) ?>">
    <div class="small">Scannez avec une application bancaire compatible pour payer <?= e(money($reste)) ?> par virement SEPA.<br>
        Bénéficiaire : <?= e(payment_beneficiary()) ?><br>
        IBAN : <?= e(setting('societe_iban')) ?><br>
        Communication : <?= e(PaymentReference::invoice($doc)) ?>
        <?php if (PaymentReference::isBelgianStructured($doc)): ?><br>Le QR transmet cette communication dans le champ libre ; vérifiez sa reconnaissance par votre banque.<?php endif; ?></div>
</div>
<?php elseif ($isF && !empty($paymentQrError)): ?>
<div class="no-print alert alert-warning">QR de paiement indisponible : <?= e($paymentQrError) ?></div>
<?php endif; ?>
<div class="small text-muted mt-5">
    <?php if ($isF && setting('societe_iban')): ?>Paiement par virement sur : <strong><?= e(setting('societe_iban')) ?></strong> — bénéficiaire : <?= e(payment_beneficiary()) ?> — communication : <?= e(PaymentReference::invoice($doc)) ?><br><?php endif; ?>
    <?= nl2br(e($template ? DocumentTemplate::text($template['pied'], $doc, $client) : setting('mention_facture'))) ?>
</div>
<?php if ($template): ?></div><?php endif; ?>
