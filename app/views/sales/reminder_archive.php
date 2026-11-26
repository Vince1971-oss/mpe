<h1 class="h3">Rappel envoyé</h1>
<p>Destinataires : <?= e($archive['destinataires']) ?><br>Objet : <?= e($archive['sujet']) ?><br>Date : <?= e(dfr($archive['created_at'])) ?></p>
<?= $archive['contenu'] ?>
