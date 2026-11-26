<?php if (!empty($reminderTemplate)): ?>
<div style="font-family:Arial,sans-serif;color:<?= e($reminderTemplate['couleur']) ?>;border-top:<?= $reminderTemplate['disposition'] === 'compact' ? '4' : '1' ?>px solid <?= e($reminderTemplate['couleur']) ?>;padding-top:8px">
<?php if ($reminderTemplate['logo']): ?><img src="<?= e($reminderTemplate['logo']) ?>" width="70" height="70" alt=""><?php endif; ?>
<?php if ($reminderTemplate['introduction'] !== ''): ?><p><?= nl2br(e(DocumentTemplate::text($reminderTemplate['introduction'], $doc, $client))) ?></p><?php endif; ?>
<?php endif; ?>
<p><?= nl2br(e($form['message'])) ?></p>
<p>Client : <?= e($doc['client_label']) ?><br>
    <strong>Facture <?= e($doc['numero']) ?></strong><br>
    Date de facture : <?= e(dfr($doc['date_facture'])) ?><br>
    Échéance : <?= e(dfr($doc['date_echeance'])) ?><br>
    Montant initial TTC : <?= e(money($doc['montant_ttc'])) ?><br>
    Paiements reçus : <?= e(money($doc['paye'])) ?><br>
    Solde de la facture : <?= e(money($amounts['balance'])) ?><br>
    <?php if ($form['fee']): ?>Frais de rappel (2 % du solde) : <?= e(money($amounts['fee'])) ?><br><?php endif; ?>
    <strong>Total demandé : <?= e(money($amounts['total'])) ?></strong>
</p>
<?php if (setting('societe_iban')): ?>
<p>Paiement par virement<br>
    Bénéficiaire : <?= e(payment_beneficiary()) ?><br>
    IBAN : <?= e(setting('societe_iban')) ?><br>
    Communication : <?= e(PaymentReference::invoice($doc)) ?>
</p>
<?php endif; ?>
<?php if (!empty($reminderTemplate)): ?>
<?php if ($reminderTemplate['pied'] !== ''): ?><p><?= nl2br(e(DocumentTemplate::text($reminderTemplate['pied'], $doc, $client))) ?></p><?php endif; ?>
</div>
<?php endif; ?>
