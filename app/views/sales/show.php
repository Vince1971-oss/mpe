<?php
$isF = $route === 'factures';
$reste = $isF ? round($doc['montant_ttc'] - $doc['paye'], 2) : 0;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0"><?= e($singular === 'devis' ? 'Devis' : 'Facture') ?> <?= e($doc['numero']) ?> <?= badge($doc['statut']) ?></h1>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url($route)) ?>"><i class="bi bi-arrow-left"></i> Liste</a>
        <a class="btn btn-outline-secondary btn-sm" target="_blank" href="<?= e(url($route . '/print', ['id' => $doc['id']])) ?>"><i class="bi bi-printer"></i> Imprimer / PDF</a>
        <a class="btn btn-outline-primary btn-sm" href="<?= e(url($route . '/send', ['id' => $doc['id']])) ?>"><i class="bi bi-envelope"></i> Envoyer par email</a>
        <?php if ($isF && !empty($canRemind)): ?>
            <a class="btn btn-outline-warning btn-sm" href="<?= e(url('factures/rappel', ['id' => $doc['id']])) ?>"><i class="bi bi-bell"></i> Préparer un rappel</a>
        <?php endif; ?>
        <a class="btn btn-outline-primary btn-sm" href="<?= e(url($route . '/edit', ['id' => $doc['id']])) ?>"><i class="bi bi-pencil"></i> Modifier</a>
        <?php if ($route === 'devis' && !$facture): ?>
            <form method="post" action="<?= e(url('devis/convert')) ?>" onsubmit="return confirm('Créer une facture depuis ce devis ?')"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>"><button class="btn btn-success btn-sm"><i class="bi bi-receipt"></i> Convertir en facture</button></form>
        <?php endif; ?>
        <?php if ($isF && $doc['statut'] !== 'brouillon' && $reste > 0): ?>
            <a class="btn btn-success btn-sm" href="<?= e(url('paiements/create', ['facture_id' => $doc['id']])) ?>"><i class="bi bi-cash-coin"></i> Enregistrer un paiement</a>
        <?php endif; ?>
        <?php if (is_role('admin', 'manager')): ?>
            <form method="post" action="<?= e(url($route . '/delete')) ?>" onsubmit="return confirm('Mettre à la corbeille ?')"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>"><button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button></form>
        <?php endif; ?>
    </div>
</div>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm mb-3"><div class="card-body"><div class="row">
            <div class="col-md-6"><div class="text-muted small">Client</div>
                <a href="<?= e(url('clients/edit', ['id' => $client['id']])) ?>" class="fw-semibold text-decoration-none"><?= e($doc['client_label']) ?></a>
                <div class="small"><?= nl2br(e($client['adresse'] ?? '')) ?><br><?= e(trim(($client['code_postal'] ?? '') . ' ' . ($client['ville'] ?? ''))) ?></div></div>
            <div class="col-md-3"><div class="text-muted small">Date</div><?= e(dfr($doc[$dateField])) ?></div>
            <div class="col-md-3"><div class="text-muted small"><?= $route === 'devis' ? 'Validité' : 'Échéance' ?></div><?= e(dfr($doc[$dueField])) ?: '—' ?></div>
        </div>
        <?php if (!empty($facture)): ?><div class="mt-2 small">Facture liée : <a href="<?= e(url('factures/show', ['id' => $facture['id']])) ?>"><?= e($facture['numero']) ?></a></div><?php endif; ?>
        <?php if (!empty($devis)): ?><div class="mt-2 small">Devis d'origine : <a href="<?= e(url('devis/show', ['id' => $devis['id']])) ?>"><?= e($devis['numero']) ?></a></div><?php endif; ?>
        <?php if ($isF): ?><div class="mt-2 small">Communication de paiement : <strong><?= e(PaymentReference::invoice($doc)) ?></strong></div><?php endif; ?>
        </div></div>
        <div class="card shadow-sm mb-3"><div class="table-responsive"><table class="table mb-0">
            <thead class="table-light"><tr><th>Description</th><th class="text-end">Qté</th><th class="text-end">PU HT</th><th class="text-end">TVA</th><th class="text-end">Remise</th><th class="text-end">Total HT</th></tr></thead>
            <tbody>
            <?php foreach ($lines as $l): ?>
                <tr><td><?= nl2br(e($l['description'])) ?></td><td class="text-end"><?= e(num($l['quantite'])) ?></td><td class="text-end"><?= e(money($l['prix_unitaire'])) ?></td>
                    <td class="text-end"><?= e(num($l['taux_tva'])) ?> %</td><td class="text-end"><?= e(num($l['remise_taux'] ?? 0)) ?> %</td><td class="text-end"><?= e(money($l['montant_ht'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="5" class="text-end">Sous-total HT après remises par article</td><td class="text-end"><?= e(money((float) $doc['montant_ht'] + (float) ($doc['remise_montant'] ?? 0))) ?></td></tr>
                <?php if (($doc['remise_montant'] ?? 0) > 0): ?><tr><td colspan="5" class="text-end">Remise générale (<?= e(num($doc['remise_taux'] ?? 0)) ?> %)</td><td class="text-end">- <?= e(money($doc['remise_montant'])) ?></td></tr><?php endif; ?>
                <tr><td colspan="5" class="text-end">Total HT</td><td class="text-end"><?= e(money($doc['montant_ht'])) ?></td></tr>
                <tr><td colspan="5" class="text-end">TVA</td><td class="text-end"><?= e(money($doc['montant_tva'])) ?></td></tr>
                <tr class="fw-bold"><td colspan="5" class="text-end">Total TTC</td><td class="text-end"><?= e(money($doc['montant_ttc'])) ?></td></tr>
                <?php if ($isF): ?>
                    <tr><td colspan="5" class="text-end">Déjà payé</td><td class="text-end"><?= e(money($doc['paye'])) ?></td></tr>
                    <tr class="fw-bold"><td colspan="5" class="text-end">Reste dû</td><td class="text-end"><?= e(money($reste)) ?></td></tr>
                <?php endif; ?>
            </tfoot>
        </table></div></div>

        <?php if ($isF): ?>
        <?php if (!empty($reminderArchives)): ?>
        <div class="card shadow-sm mb-3"><div class="card-header">Rappels envoyés</div><ul class="list-group list-group-flush">
            <?php foreach ($reminderArchives as $archive): ?><li class="list-group-item">
                <a target="_blank" href="<?= e(url('factures/rappelarchive', ['id' => $archive['id']])) ?>"><?= e($archive['sujet']) ?></a>
                <span class="text-muted small"> — <?= e(dfr($archive['created_at'])) ?> — <?= e($archive['destinataires']) ?></span>
            </li><?php endforeach; ?>
        </ul></div>
        <?php endif; ?>
        <div class="card shadow-sm mb-3"><div class="card-header">Paiements</div>
            <table class="table mb-0 align-middle"><tbody>
            <?php foreach ($paiements as $p): ?>
                <tr><td><?= e(dfr($p['date_paiement'])) ?></td><td><?= e(ucfirst((string) $p['mode_paiement'])) ?></td><td><?= e($p['reference_paiement']) ?></td>
                    <td class="text-end"><?= e(money($p['montant'])) ?></td>
                    <td class="text-end"><?php if (is_role('admin', 'manager')): ?>
                        <form method="post" action="<?= e(url('paiements/delete')) ?>" class="d-inline" onsubmit="return confirm('Supprimer ce paiement ?')"><?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$paiements): ?><tr><td class="text-muted">Aucun paiement.</td></tr><?php endif; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>
    <div class="col-lg-4">
        <?php if ($isF && !empty($paymentQr)): ?>
        <div class="card shadow-sm mb-3"><div class="card-header">Paiement par virement SEPA</div><div class="card-body text-center">
            <img src="<?= e($paymentQr) ?>" width="180" height="180" alt="QR code de paiement de <?= e(money($reste)) ?>">
            <div class="small">Reste dû : <strong><?= e(money($reste)) ?></strong><br>
                Bénéficiaire : <?= e(payment_beneficiary()) ?><br>IBAN : <?= e(setting('societe_iban')) ?><br>Communication : <?= e(PaymentReference::invoice($doc)) ?></div>
            <?php if (PaymentReference::isBelgianStructured($doc)): ?><div class="small text-warning">Le QR transmet la communication dans le champ libre ; vérifiez sa reconnaissance par votre banque.</div><?php endif; ?>
        </div></div>
        <?php elseif ($isF && !empty($paymentQrError)): ?>
        <div class="alert alert-warning">QR de paiement indisponible : <?= e($paymentQrError) ?></div>
        <?php endif; ?>
        <div class="card shadow-sm mb-3"><div class="card-header">Changer le statut</div><div class="card-body">
            <form method="post" action="<?= e(url($route . '/status')) ?>"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
                <select name="statut" class="form-select mb-2">
                    <?php foreach ($manualStatuses as $s): ?><option value="<?= e($s) ?>" <?= $doc['statut'] === $s ? 'selected' : '' ?>><?= e($statuses[$s]) ?></option><?php endforeach; ?>
                </select>
                <input name="commentaire" class="form-control mb-2" placeholder="Commentaire (optionnel)">
                <button class="btn btn-primary btn-sm w-100">Mettre à jour</button>
            </form>
            <?php if ($isF): ?><div class="form-text mt-2">Les statuts « payée » et « partielle » sont gérés automatiquement par les paiements.</div><?php endif; ?>
        </div></div>
        <div class="card shadow-sm"><div class="card-header">Historique</div>
            <ul class="list-group list-group-flush small">
            <?php foreach ($history as $h): ?>
                <li class="list-group-item"><span class="text-muted"><?= e(dfr($h['created_at'])) ?></span><br>
                    <?= $h['ancien_statut'] ? badge($h['ancien_statut']) . ' → ' : '' ?><?= badge($h['nouveau_statut']) ?>
                    <?php if ($h['commentaire']): ?><br><em><?= e($h['commentaire']) ?></em><?php endif; ?>
                    <?php if (trim((string) $h['user_label'])): ?><br><span class="text-muted">par <?= e($h['user_label']) ?></span><?php endif; ?></li>
            <?php endforeach; ?>
            </ul></div>
    </div>
</div>
