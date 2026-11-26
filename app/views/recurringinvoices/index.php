<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Facturation récurrente</h1>
    <a class="btn btn-primary" href="<?= e(url('recurringinvoices/create')) ?>">Ajouter un abonnement</a>
</div>
<p>Les visites authentifiées sur les autres pages créent jusqu’à cinq factures brouillon par visite, sans envoi. Les échéances en attente sont rattrapées progressivement. Les modifications s’appliquent aux échéances non encore générées.</p>
<div class="card shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>Abonnement</th><th>Client</th><th>Service</th><th>Communication</th><th>Prix HT</th><th>Fréquence</th><th>Prochaine échéance</th><th>État</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $row):
    $finished = $row['date_fin'] && $row['prochaine_echeance'] > $row['date_fin'];
    $due = $row['actif'] && !$finished && $row['prochaine_echeance'] <= $today;
?>
<tr><td><?= e($row['nom']) ?></td><td><?= e($row['client_label']) ?><?= $row['client_deleted'] ? ' (supprimé)' : '' ?></td>
<td><?= e($row['product_nom']) ?><?= $row['product_deleted'] ? ' (supprimé)' : '' ?></td>
<td><?= e($row['communication_paiement']) ?></td>
<td><?= e(num($row['quantite'])) ?> × <?= e(money($row['prix_unitaire'])) ?></td><td><?= e(RecurringExpense::FREQUENCIES[$row['frequence']]) ?></td>
<td><?= $finished ? '—' : e(dfr($row['prochaine_echeance'])) ?></td>
<td><?= !$row['actif'] ? 'Suspendu' : ($finished ? 'Terminé' : ($due ? 'En attente' : 'Actif')) ?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('recurringinvoices/edit', ['id' => $row['id']])) ?>">Modifier</a>
<?php if ($row['actif']): ?><form class="d-inline" method="post" action="<?= e(url('recurringinvoices/suspend')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn btn-sm btn-outline-warning">Suspendre</button></form><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted">Aucun abonnement.</td></tr><?php endif; ?>
</tbody></table></div></div>
<h2 class="h5 mt-4">Dernières factures générées</h2>
<div class="card shadow-sm"><div class="table-responsive"><table class="table mb-0">
<thead><tr><th>Échéance prévue</th><th>Abonnement</th><th>Facture</th></tr></thead><tbody>
<?php foreach ($history as $item): ?><tr><td><?= e(dfr($item['date_echeance'])) ?></td><td><?= e($item['nom']) ?></td><td>
<?php if ($item['facture_id'] && !$item['deleted_at']): ?><a href="<?= e(url('factures/show', ['id' => $item['facture_id']])) ?>"><?= e($item['numero']) ?></a>
<?php else: ?>Supprimée ou dans la corbeille<?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$history): ?><tr><td colspan="3" class="text-center text-muted">Aucune facture générée.</td></tr><?php endif; ?>
</tbody></table></div></div>
