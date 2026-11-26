<div class="text-center py-5">
    <h1 class="display-4"><?= (int) $code ?></h1>
    <p class="lead"><?= e($msg) ?></p>
    <a class="btn btn-primary" href="<?= e(url(current_user() ? 'dashboard' : 'auth/login')) ?>"><?= current_user() ? 'Retour au dashboard' : 'Se connecter' ?></a>
</div>
