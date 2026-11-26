<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Dépenses récurrentes</h1>
    <a class="btn btn-primary" href="<?= e(url('recurringexpenses/create')) ?>"><i class="bi bi-plus-lg"></i> Ajouter</a>
</div>
<p class="text-muted">Échéances à traiter une par une, de la plus ancienne à la plus récente. Les dépenses ne sont créées qu’après validation. Une modification de fréquence s’applique après la prochaine échéance prévue.</p>
<div class="card shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Nom</th><th>Catégorie</th><th>Fournisseur</th><th>Montant TTC</th><th>Fréquence</th><th>Prochaine échéance</th><th>Fin</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row):
        $finished = $row['date_fin'] && $row['prochaine_echeance'] > $row['date_fin'];
        $due = $row['actif'] && !$finished && $row['prochaine_echeance'] <= $today;
    ?>
        <tr><td><?= e($row['nom']) ?></td><td><?= e($row['category_nom']) ?></td><td><?= e($row['fournisseur_nom']) ?></td>
            <td><?= e(money($row['montant'])) ?></td><td><?= e(RecurringExpense::FREQUENCIES[$row['frequence']]) ?></td><td><?= $finished ? '—' : e(dfr($row['prochaine_echeance'])) ?></td>
            <td><?= e(dfr($row['date_fin'])) ?: '—' ?></td>
            <td><?= $finished ? 'Terminé' : (!$row['actif'] ? 'Suspendu' : ($due ? 'À traiter' : 'Actif')) ?></td>
            <td class="text-nowrap">
                <?php if ($due): ?><a class="btn btn-sm btn-primary" href="<?= e(url('recurringexpenses/review', ['id' => $row['id']])) ?>">Traiter</a><?php endif; ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('recurringexpenses/edit', ['id' => $row['id']])) ?>">Modifier</a>
            </td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="9" class="text-muted text-center">Aucune dépense récurrente.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<h2 class="h5 mt-4">Dernières échéances traitées</h2>
<div class="card shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Échéance</th><th>Dépense récurrente</th><th>Décision</th><th>Par</th><th>Dépense créée</th></tr></thead>
    <tbody>
    <?php foreach ($history as $item): ?>
        <tr><td><?= e(dfr($item['date_echeance'])) ?></td><td><?= e($item['nom']) ?></td>
            <td><?= $item['statut'] === 'validee' ? 'Validée' : 'Rejetée' ?></td>
            <td><?= e(trim($item['user_nom']) ?: '—') ?></td>
            <td><?php if ($item['expense_id'] && !$item['deleted_at']): ?>
                <a href="<?= e(url('expenses/edit', ['id' => $item['expense_id']])) ?>">Dépense #<?= (int) $item['expense_id'] ?></a>
                <?php elseif ($item['statut'] === 'validee'): ?>Supprimée ou dans la corbeille<?php else: ?>—<?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$history): ?><tr><td colspan="5" class="text-muted text-center">Aucune échéance traitée.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
