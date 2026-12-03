<h1 class="h3 mb-3">Paramètres</h1>
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings')) ?>">Société</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings/mail')) ?>">Email (SMTP)</a></li>
    <li class="nav-item"><a class="nav-link active" href="<?= e(url('settings/backup')) ?>">Sauvegardes automatiques</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings/calendar')) ?>">Google Calendar</a></li>
</ul>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="card shadow-sm" style="max-width:760px"><?= csrf_field() ?>
    <div class="card-body">
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="backup_enabled" name="backup_enabled" value="1" <?= $values['backup_enabled'] === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="backup_enabled">Activer les sauvegardes automatiques</label>
        </div>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="backup_frequency">Fréquence</label>
                <select class="form-select" id="backup_frequency" name="backup_frequency">
                    <?php foreach (AutomaticBackup::FREQUENCIES as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $values['backup_frequency'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6"><label class="form-label" for="backup_time">Heure</label>
                <input class="form-control" type="time" id="backup_time" name="backup_time" value="<?= e($values['backup_time']) ?>" required>
                <div class="form-text">Fuseau horaire : <?= e(CONFIG['app']['timezone']) ?>.</div>
            </div>
            <div class="col-md-6"><label class="form-label" for="backup_retention">Nombre de sauvegardes à conserver</label>
                <input class="form-control" type="number" id="backup_retention" name="backup_retention" min="1" max="1000" value="<?= e($values['backup_retention']) ?>" required>
                <div class="form-text">Les plus anciennes sont supprimées après une sauvegarde, y compris les sauvegardes manuelles.</div>
            </div>
        </div>
        <p class="mt-3 mb-1">Dernière sauvegarde automatique réussie : <?= e($values['backup_last_success'] ?? 'aucune') ?>.</p>
        <p class="text-muted small mb-0">Une tâche cron doit lancer le script chaque minute. Seule la base de données est sauvegardée ; les documents téléversés ne sont pas inclus.</p>
    </div>
    <div class="card-footer"><button class="btn btn-primary">Enregistrer</button></div>
</form>
