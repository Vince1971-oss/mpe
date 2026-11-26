<h1 class="h3 mb-3">Envoyer <?= e($singular === 'devis' ? 'le devis' : 'la facture') ?> <?= e($doc['numero']) ?></h1>
<?php if (!$mailReady): ?>
    <div class="alert alert-warning">L'envoi d'emails n'est pas configuré. <?php if (is_role('admin')): ?><a href="<?= e(url('settings/mail')) ?>">Configurer le SMTP</a><?php else: ?>Demandez à un administrateur de renseigner les paramètres SMTP.<?php endif; ?></div>
<?php endif; ?>
<form method="post" class="card shadow-sm" style="max-width:760px"><?= csrf_field() ?>
<input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
<div class="card-body"><div class="row g-3">
    <div class="col-12"><label class="form-label">Destinataire(s) <span class="text-muted small">(séparés par une virgule)</span></label>
        <input name="to" class="form-control" required value="<?= e($form['to']) ?>"></div>
    <div class="col-12"><label class="form-label">Objet</label>
        <input name="subject" class="form-control" required value="<?= e($form['subject']) ?>"></div>
    <div class="col-12"><label class="form-label">Message</label>
        <textarea name="message" class="form-control" rows="6"><?= e($form['message']) ?></textarea>
        <div class="form-text">Le détail du document est ajouté sous le message et un PDF est joint automatiquement.</div></div>
    <?php if ($canMark): ?>
        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="mark" id="mark" value="1" checked>
            <label class="form-check-label" for="mark">Passer le statut à « <?= e($statuses[$sentStatus]) ?> » après l'envoi</label></div></div>
    <?php endif; ?>
</div></div>
<div class="card-footer d-flex gap-2"><button class="btn btn-primary" <?= $mailReady ? '' : 'disabled' ?>><i class="bi bi-envelope"></i> Envoyer</button>
    <a class="btn btn-outline-secondary" href="<?= e(url($route . '/show', ['id' => $doc['id']])) ?>">Annuler</a></div>
</form>
