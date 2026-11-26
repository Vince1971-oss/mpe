<?php
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$rows = $isPost ? array_values((array) ($_POST['lines'] ?? [])) : $lines;
if (!$rows) {
    $rows = [['product_id' => '', 'description' => '', 'quantite' => 1, 'prix_unitaire' => '', 'taux_tva' => setting('taux_tva_defaut', '21')]];
}
$prodJson = array_map(fn($p) => ['id' => (int) $p['id'], 'nom' => $p['nom'], 'description' => $p['description'] ?: $p['nom'], 'prix' => (float) $p['prix_ht'], 'tva' => (float) $p['taux_tva']], $products);
?>
<h1 class="h3 mb-3"><?= $id ? 'Modifier' : 'Nouveau' ?> <?= e($singular) ?><?= $id ? ' ' . e($doc['numero'] ?? '') : '' ?></h1>
<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="post" id="doc-form"><?= csrf_field() ?>
<div class="card shadow-sm mb-3"><div class="card-body"><div class="row g-3">
    <div class="col-md-5"><label class="form-label">Client <span class="text-danger">*</span></label>
        <select name="client_id" class="form-select" required>
            <option value="">— Choisir —</option>
            <?php foreach ($clients as $cid => $cl): ?><option value="<?= (int) $cid ?>" <?= (int) ($doc['client_id'] ?? 0) === (int) $cid ? 'selected' : '' ?>><?= e($cl) ?></option><?php endforeach; ?>
        </select></div>
    <div class="col-md-2"><label class="form-label">Date</label><input type="date" name="<?= e($dateField) ?>" class="form-control" required value="<?= e($doc[$dateField] ?? '') ?>"></div>
    <div class="col-md-2"><label class="form-label"><?= $route === 'devis' ? 'Validité' : 'Échéance' ?></label><input type="date" name="<?= e($dueField) ?>" class="form-control" value="<?= e($doc[$dueField] ?? '') ?>"></div>
    <div class="col-md-3"><label class="form-label">Statut</label>
        <select name="statut" class="form-select">
            <?php foreach ($manualStatuses as $s): ?><option value="<?= e($s) ?>" <?= ($doc['statut'] ?? 'brouillon') === $s ? 'selected' : '' ?>><?= e($statuses[$s]) ?></option><?php endforeach; ?>
        </select></div>
    <div class="col-md-4"><label class="form-label">Type d’opération TVA</label>
        <select name="type_operation" class="form-select">
            <?php foreach (['national' => 'Vente nationale', 'intracom_goods' => 'Livraison intracommunautaire de biens', 'intracom_services' => 'Service intracommunautaire', 'export_goods' => 'Exportation hors UE', 'other_exempt' => 'Autre opération exonérée'] as $op => $label): ?>
                <option value="<?= e($op) ?>" <?= ($doc['type_operation'] ?? 'national') === $op ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="form-text">Ce choix sert à préparer les grilles TVA et les listings.</div>
    </div>
    <div class="col-md-4"><label class="form-label" for="template-choice">Modèle du document</label>
        <?php $templateChoice = $isPost ? (string) ($_POST['template_choice'] ?? '') : ($id ? 'keep' : ''); ?>
        <select id="template-choice" name="template_choice" class="form-select">
            <?php if ($id): ?><option value="keep" <?= $templateChoice === 'keep' ? 'selected' : '' ?>>Conserver le modèle actuel</option><?php endif; ?>
            <option value="" <?= $templateChoice === '' ? 'selected' : '' ?>>Présentation standard</option>
            <?php foreach ($templates as $template): ?><option value="<?= (int) $template['id'] ?>" <?= $templateChoice === (string) $template['id'] ? 'selected' : '' ?>><?= e($template['nom']) ?></option><?php endforeach; ?>
        </select><div class="form-text">Le modèle choisi est copié dans ce document.</div>
    </div>
</div></div></div>

<div class="card shadow-sm mb-3">
    <div class="card-header d-flex justify-content-between"><span>Lignes</span>
        <button type="button" class="btn btn-sm btn-outline-primary" id="add-line"><i class="bi bi-plus"></i> Ajouter une ligne</button></div>
    <div class="table-responsive"><table class="table align-middle mb-0" id="lines">
        <thead class="table-light"><tr><th style="width:16%">Produit</th><th>Description</th><th style="width:8%">Qté</th><th style="width:11%">PU HT</th><th style="width:8%">TVA %</th><th style="width:15%">Remise</th><th class="text-end" style="width:11%">Net HT</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $i => $l): ?>
            <?php $lineNet = isset($l['remise_net']) ? $l['remise_net'] : ($l['montant_ht'] ?? ((float) ($l['quantite'] ?? 0) * (float) ($l['prix_unitaire'] ?? 0) - (float) ($l['remise_montant'] ?? 0))); ?>
            <tr class="line">
                <td><select class="form-select form-select-sm prod" name="lines[<?= $i ?>][product_id]">
                    <option value="">—</option>
                    <?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) ($l['product_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nom']) ?></option><?php endforeach; ?>
                </select></td>
                <td><textarea class="form-control form-control-sm desc" rows="1" name="lines[<?= $i ?>][description]"><?= e($l['description'] ?? '') ?></textarea></td>
                <td><input class="form-control form-control-sm qty" type="number" step="0.01" min="0" name="lines[<?= $i ?>][quantite]" value="<?= e($l['quantite'] ?? 1) ?>"></td>
                <td><input class="form-control form-control-sm pu" type="number" step="0.01" min="0" name="lines[<?= $i ?>][prix_unitaire]" value="<?= e($l['prix_unitaire'] ?? '') ?>"></td>
                <td><input class="form-control form-control-sm tva" type="number" step="0.01" min="0" max="100" name="lines[<?= $i ?>][taux_tva]" value="<?= e($l['taux_tva'] ?? 21) ?>"></td>
                <td><input class="form-control form-control-sm discount-rate" type="number" step="0.01" min="0" max="100" name="lines[<?= $i ?>][remise_taux]" value="<?= e($l['remise_taux'] ?? 0) ?>" placeholder="%">
                    <input class="form-control form-control-sm discount-net mt-1" type="number" step="0.01" min="0" name="lines[<?= $i ?>][remise_net]" value="<?= e($lineNet) ?>" placeholder="Net HT">
                    <input type="hidden" class="discount-source" name="lines[<?= $i ?>][remise_source]" value="<?= e($l['remise_source'] ?? 'rate') ?>"></td>
                <td class="text-end line-total">0,00 €</td>
                <td><button type="button" class="btn btn-sm btn-outline-danger rm-line"><i class="bi bi-x"></i></button></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><td colspan="6" class="text-end">Sous-total HT</td><td class="text-end" id="t-subtotal">0,00 €</td><td></td></tr>
            <tr><td colspan="6" class="text-end">Remise générale <div class="d-inline-flex gap-1 align-middle">
                <input class="form-control form-control-sm document-discount-rate" type="number" step="0.01" min="0" max="100" name="remise_taux" value="<?= e($doc['remise_taux'] ?? 0) ?>" placeholder="%">
                <input class="form-control form-control-sm document-discount-net" type="number" step="0.01" min="0" name="remise_net" value="<?= e($doc['remise_net'] ?? '') ?>" placeholder="Net HT" style="width:110px">
                <input type="hidden" class="document-discount-source" name="remise_source" value="<?= e($doc['remise_source'] ?? 'rate') ?>">
            </div></td><td class="text-end" id="t-discount">0,00 €</td><td></td></tr>
            <tr><td colspan="6" class="text-end">Total HT</td><td class="text-end" id="t-ht">0,00 €</td><td></td></tr>
            <tr><td colspan="6" class="text-end">TVA</td><td class="text-end" id="t-tva">0,00 €</td><td></td></tr>
            <tr class="fw-bold"><td colspan="6" class="text-end">Total TTC</td><td class="text-end" id="t-ttc">0,00 €</td><td></td></tr>
        </tfoot>
    </table></div>
</div>
<div class="d-flex gap-2">
    <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
    <a class="btn btn-outline-secondary" href="<?= e($id ? url($route . '/show', ['id' => $id]) : url($route)) ?>">Annuler</a>
</div>
</form>
<script>window.MPE_PRODUCTS = <?= json_encode($prodJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;</script>
