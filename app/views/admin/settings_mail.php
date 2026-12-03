<h1 class="h3 mb-3">Paramètres</h1>
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings')) ?>">Société</a></li>
    <li class="nav-item"><a class="nav-link active" href="<?= e(url('settings/mail')) ?>">Email (SMTP)</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings/backup')) ?>">Sauvegardes automatiques</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings/calendar')) ?>">Google Calendar</a></li>
</ul>
<form method="post" class="card shadow-sm" style="max-width:760px"><?= csrf_field() ?>
<div class="card-body"><div class="row g-3">
    <div class="col-md-8"><label class="form-label">Serveur SMTP</label>
        <input name="smtp_host" class="form-control" value="<?= e($values['smtp_host']) ?>" placeholder="smtp.exemple.be"></div>
    <div class="col-md-2"><label class="form-label">Port</label>
        <input name="smtp_port" type="number" class="form-control" value="<?= e($values['smtp_port'] ?: '587') ?>"></div>
    <div class="col-md-2"><label class="form-label">Sécurité</label>
        <select name="smtp_secure" class="form-select">
            <?php foreach (['tls' => 'STARTTLS', 'ssl' => 'SSL/TLS', 'none' => 'Aucune'] as $k => $l): ?>
                <option value="<?= e($k) ?>" <?= ($values['smtp_secure'] ?: 'tls') === $k ? 'selected' : '' ?>><?= e($l) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="col-md-6"><label class="form-label">Utilisateur</label>
        <input name="smtp_user" class="form-control" autocomplete="off" value="<?= e($values['smtp_user']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Mot de passe</label>
        <input name="smtp_pass" type="password" class="form-control" autocomplete="new-password"
               placeholder="<?= $hasPass ? '•••••••• (inchangé si laissé vide)' : '' ?>"></div>
    <div class="col-md-6"><label class="form-label">Email expéditeur</label>
        <input name="mail_from_email" type="email" class="form-control" value="<?= e($values['mail_from_email']) ?>" placeholder="<?= e(setting('societe_email')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Nom expéditeur</label>
        <input name="mail_from_name" class="form-control" value="<?= e($values['mail_from_name']) ?>" placeholder="<?= e(setting('societe_nom')) ?>"></div>
    <div class="col-12"><label class="form-label">Copie cachée (BCC) de chaque envoi</label>
        <input name="mail_bcc" type="email" class="form-control" value="<?= e($values['mail_bcc']) ?>" placeholder="optionnel"></div>
    <div class="col-12 small text-muted">Le mot de passe est enregistré en clair dans la table <code>settings</code> : utilisez un compte dédié à l'envoi.</div>
</div></div>
<div class="card-footer"><button class="btn btn-primary">Enregistrer</button></div>
</form>

<form method="post" action="<?= e(url('settings/mailtest')) ?>" class="card shadow-sm mt-3" style="max-width:760px"><?= csrf_field() ?>
<div class="card-body"><h2 class="h6">Envoyer un email de test</h2>
    <div class="input-group"><input name="to" type="email" class="form-control" required value="<?= e(current_user()['email'] ?? '') ?>">
        <button class="btn btn-outline-primary">Envoyer</button></div>
    <div class="form-text">Enregistrez d'abord les paramètres ci-dessus.</div></div>
</form>
