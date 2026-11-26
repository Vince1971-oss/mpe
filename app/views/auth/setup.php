<div class="card shadow-sm"><div class="card-body p-4">
    <h2 class="h5 mb-3">Première installation : créer l'administrateur</h2>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post"><?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-6"><label class="form-label">Nom</label><input name="nom" class="form-control" required value="<?= e($_POST['nom'] ?? '') ?>"></div>
            <div class="col-6"><label class="form-label">Prénom</label><input name="prenom" class="form-control" value="<?= e($_POST['prenom'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label">Mot de passe (8 caractères min.)</label><input type="password" name="password" class="form-control" required minlength="8"></div>
        </div>
        <button class="btn btn-primary w-100 mt-3">Créer le compte</button>
    </form>
</div></div>
