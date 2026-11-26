<?php $amounts = InvoiceReminder::amounts($doc, true); ?>
<h1 class="h3 mb-3">Rappel amiable – facture <?= e($doc['numero']) ?></h1>
<form method="get" class="mb-3" style="max-width:760px">
    <input type="hidden" name="r" value="factures/rappel"><input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
    <label class="form-label" for="reminder-template">Modèle du rappel</label>
    <div class="d-flex gap-2"><select class="form-select" id="reminder-template" name="template_id">
        <option value="">Présentation standard</option>
        <?php foreach ($reminderTemplates as $template): ?><option value="<?= (int) $template['id'] ?>" <?= $templateId === (string) $template['id'] ? 'selected' : '' ?>><?= e($template['nom']) ?></option><?php endforeach; ?>
    </select><button class="btn btn-outline-primary">Charger</button></div>
    <div class="form-text">Charger un modèle remplace le message en cours.</div>
</form>
<div class="alert alert-info" style="max-width:760px">
    Solde de la facture : <strong><?= e(money($amounts['balance'])) ?></strong>.
    Ce rappel ne modifie ni la facture ni son statut. Les frais ne sont pas enregistrés dans le solde de la facture ni suivis comme une créance.
</div>
<?php if (!$mailReady): ?>
    <div class="alert alert-warning">L'envoi d'emails n'est pas configuré. <?php if (is_role('admin')): ?><a href="<?= e(url('settings/mail')) ?>">Configurer le SMTP</a><?php else: ?>Demandez à un administrateur de renseigner les paramètres SMTP.<?php endif; ?> L'impression reste disponible.</div>
<?php endif; ?>
<form method="post" class="card shadow-sm" style="max-width:760px"><?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $doc['id'] ?>">
    <input type="hidden" name="snapshot" value="<?= e(InvoiceReminder::snapshot($doc)) ?>">
    <input type="hidden" name="template_id" value="<?= e($templateId) ?>">
    <input type="hidden" name="template_hash" value="<?= e(hash('sha256', $reminderSnapshot ?? '')) ?>">
    <div class="card-body"><div class="row g-3">
        <div class="col-12"><label class="form-label" for="reminder-to">Destinataire(s) <span class="text-muted small">(séparés par une virgule ; pour l'email uniquement)</span></label>
            <input id="reminder-to" name="to" class="form-control" value="<?= e($form['to']) ?>"></div>
        <div class="col-12"><label class="form-label" for="reminder-subject">Objet de l'email</label>
            <input id="reminder-subject" name="subject" class="form-control" value="<?= e($form['subject']) ?>"></div>
        <div class="col-12"><label class="form-label" for="reminder-message">Message</label>
            <textarea id="reminder-message" name="message" class="form-control" rows="8" required><?= e($form['message']) ?></textarea>
            <div class="form-text">Le détail du solde et les coordonnées de paiement sont ajoutés au message. La facture PDF est jointe à l'email.</div></div>
        <div class="col-12"><div class="form-check">
            <input class="form-check-input" type="checkbox" name="fee" id="reminder-fee" value="1" <?= $form['fee'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="reminder-fee">Ajouter des frais de 2 % du solde (<?= e(money($amounts['fee'])) ?> ; total <?= e(money($amounts['total'])) ?>)</label>
        </div><div class="form-text">À activer seulement après vérification des conditions contractuelles et des règles applicables au client, notamment pour un premier rappel. Le QR de la facture jointe est alors retiré car il ne couvre pas ces frais.</div></div>
    </div></div>
    <div class="card-footer d-flex flex-wrap gap-2">
        <button class="btn btn-primary" name="operation" value="send" <?= $mailReady ? '' : 'disabled' ?>><i class="bi bi-envelope"></i> Envoyer le rappel</button>
        <button class="btn btn-outline-secondary" name="operation" value="print" formtarget="_blank"><i class="bi bi-printer"></i> Imprimer / PDF</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('factures/show', ['id' => $doc['id']])) ?>">Annuler</a>
    </div>
</form>
