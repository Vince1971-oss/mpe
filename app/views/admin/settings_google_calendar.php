<h1 class="h3 mb-3">Paramètres</h1>
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings')) ?>">Société</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings/mail')) ?>">Email (SMTP)</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('settings/backup')) ?>">Sauvegardes automatiques</a></li>
    <li class="nav-item"><a class="nav-link active" href="<?= e(url('settings/calendar')) ?>">Google Calendar</a></li>
</ul>
<h2 class="h5">Synchronisation des tâches</h2>
<p>Les tâches datées sont synchronisées dans les deux sens avec un agenda Google dédié. La synchronisation ne couvre pas les factures ni les devis.</p>

<?php if ($configurationError !== null): ?>
    <div class="alert alert-warning"><?= e($configurationError) ?>
        <a href="https://github.com/Vince1971-oss/mpe#synchronisation-google-calendar" target="_blank" rel="noopener noreferrer">Voir les étapes de configuration</a>.
    </div>
<?php elseif ($status['connected']): ?>
    <div class="alert alert-success">
        Connecté à <strong><?= e($status['calendar_name']) ?></strong>.
        Dernière synchronisation : <?= $status['last_sync'] !== '' ? e($status['last_sync']) : 'jamais' ?>.
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <form method="post" action="<?= e(url('settings/googlesync')) ?>"><?= csrf_field() ?>
            <button class="btn btn-primary"><i class="bi bi-arrow-repeat"></i> Synchroniser maintenant</button>
        </form>
        <form method="post" action="<?= e(url('settings/googledisconnect')) ?>" onsubmit="return confirm('Déconnecter Google Calendar ? Les événements et tâches existants ne seront pas supprimés.');"><?= csrf_field() ?>
            <button class="btn btn-outline-danger">Déconnecter</button>
        </form>
    </div>
<?php else: ?>
    <div class="alert alert-info">La connexion OAuth n’est pas encore établie.</div>
    <form method="post" action="<?= e(url('settings/googleconnect')) ?>" class="mb-3">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label for="calendar_name" class="form-label">Nom de l’agenda à créer</label>
            <input type="text" class="form-control" id="calendar_name" name="calendar_name" value="<?= e($status['calendar_name'] ?: GoogleCalendarService::DEFAULT_CALENDAR_NAME) ?>" maxlength="255" required>
            <?php if ($status['calendar_name'] !== ''): ?>
                <div class="form-text">L’agenda déjà associé sera réutilisé s’il existe encore ; ce nom ne sera utilisé que si un nouvel agenda doit être créé.</div>
            <?php endif; ?>
        </div>
        <button class="btn btn-primary"><i class="bi bi-google"></i> Connecter Google Calendar</button>
    </form>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <h3 class="h6">Ce qui est synchronisé</h3>
        <ul class="mb-0">
            <li>Les tâches avec une échéance sont créées comme événements Google ; les événements ajoutés dans cet agenda deviennent des tâches.</li>
            <li>Le titre, la description et la date sont synchronisés. Une tâche n’ayant qu’une date, les heures des événements Google ne sont pas conservées.</li>
            <li>Les statuts des tâches sont indiqués par la couleur Google : bleu pour « À faire », jaune pour « En cours », vert pour « Terminé ». La priorité et l’assignation restent gérées dans MPE.</li>
            <li>Supprimer un événement Google place la tâche dans la corbeille MPE ; supprimer une tâche dans MPE annule son événement. Les tâches sans échéance et les événements récurrents ne sont pas synchronisés.</li>
            <li>Une synchronisation manuelle est disponible dans l’agenda MPE. Pour une mise à jour automatique, planifiez <code>php scripts/google_calendar_sync.php</code> toutes les cinq minutes.</li>
        </ul>
    </div>
</div>
