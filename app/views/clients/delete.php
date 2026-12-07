<?php include __DIR__ . '/../partials/header.php'; ?>
<main>
    <h1>Supprimer <?= e($client['prenom'] . ' ' . $client['nom']) ?> ?</h1>
    <p role="alert">Le client sera désactivé (historique conservé). Cette action est définitive depuis l'interface.</p>
    <form method="post" action="/clients/<?= (int) $client['id'] ?>/delete">
        <?= \app\security\Csrf::field() ?>
        <button type="submit">Confirmer la suppression</button>
        <a href="/clients">Annuler</a>
    </form>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
