<h1 class="h3 mb-3"><?= $id ? 'Modifier' : 'Nouveau' ?> — <?= e($singular) ?></h1>
<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="post" class="card shadow-sm" autocomplete="off"><?= csrf_field() ?>
    <div class="card-body"><div class="row g-3">
    <?php foreach ($fields as $f):
        $name = $f['name'];
        $type = $f['type'] ?? 'text';
        $old = $_SESSION['old'] ?? null;
        if ($old !== null) {
            $val = $old[$name] ?? '';
        } elseif ($id) {
            $val = $row[$name] ?? '';
        } else {
            $val = $f['default'] ?? '';
        }
        $req = !empty($f['required']) && !($type === 'password' && $id);
        $col = $f['col'] ?? 12;
        ?>
        <div class="col-md-<?= (int) $col ?>">
        <?php if ($type === 'checkbox'): ?>
            <div class="form-check form-switch mt-4">
                <input class="form-check-input" type="checkbox" name="<?= e($name) ?>" id="f_<?= e($name) ?>" value="1" <?= $val ? 'checked' : '' ?>>
                <label class="form-check-label" for="f_<?= e($name) ?>"><?= e($f['label']) ?></label>
            </div>
        <?php else: ?>
            <label class="form-label" for="f_<?= e($name) ?>"><?= e($f['label']) ?><?= $req ? ' <span class="text-danger">*</span>' : '' ?></label>
            <?php if ($type === 'textarea'): ?>
                <textarea class="form-control" id="f_<?= e($name) ?>" name="<?= e($name) ?>" rows="<?= (int) ($f['rows'] ?? 4) ?>"><?= e($val) ?></textarea>
            <?php elseif ($type === 'select'): ?>
                <select class="form-select" id="f_<?= e($name) ?>" name="<?= e($name) ?>" <?= $req ? 'required' : '' ?>>
                    <option value="">—</option>
                    <?php foreach ($f['options'] as $ov => $ol): ?>
                        <option value="<?= e($ov) ?>" <?= (string) $val === (string) $ov ? 'selected' : '' ?>><?= e($ol) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ($type === 'number'): ?>
                <input class="form-control" type="number" step="<?= e($f['step'] ?? '0.01') ?>" id="f_<?= e($name) ?>" name="<?= e($name) ?>" value="<?= e($val) ?>" <?= $req ? 'required' : '' ?>>
            <?php elseif ($type === 'password'): ?>
                <input class="form-control" type="password" id="f_<?= e($name) ?>" name="<?= e($name) ?>" minlength="8" autocomplete="new-password" <?= $req ? 'required' : '' ?>>
            <?php else: ?>
                <input class="form-control<?= $type === 'color' ? ' form-control-color' : '' ?>" type="<?= e($type) ?>" id="f_<?= e($name) ?>" name="<?= e($name) ?>" value="<?= e($val) ?>" <?= $req ? 'required' : '' ?> <?= !empty($f['readonly']) ? 'readonly' : '' ?>>
            <?php endif; ?>
        <?php endif; ?>
        </div>
    <?php endforeach; ?>
    </div></div>
    <div class="card-footer d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a class="btn btn-outline-secondary" href="<?= e(url($route)) ?>">Annuler</a>
    </div>
</form>
<?php if (isset($recurringProducts)): ?>
<p class="form-text mt-2">Le service choisi préremplit la description, le prix et la TVA ; vous pouvez les ajuster. Ces valeurs sont fixes et ne suivent pas les modifications du catalogue.</p>
<p class="form-text">Une communication structurée belge est proposée à la création. Vous pouvez la remplacer ou choisir une communication libre. Elle sera copiée dans chaque nouvelle facture ; les factures existantes ne changent pas.</p>
<script>
const recurringProducts = <?= json_encode(array_values(array_map(fn($p) => ['id' => (string) $p['id'], 'description' => $p['description'] ?: $p['nom'], 'prix' => $p['prix_ht'], 'tva' => $p['taux_tva']], $recurringProducts)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
document.getElementById('f_product_id').addEventListener('change', function () {
    const product = recurringProducts.find(item => item.id === this.value);
    if (product) {
        document.getElementById('f_description').value = product.description;
        document.getElementById('f_prix_unitaire').value = product.prix;
        document.getElementById('f_taux_tva').value = product.tva;
    }
});
</script>
<?php endif; ?>
