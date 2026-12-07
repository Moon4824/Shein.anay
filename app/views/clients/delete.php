<?php include __DIR__ . '/../partials/header.php'; ?>
<main>
    <?php $crumbs = [
        ['label' => 'Accueil', 'url' => '/'],
        ['label' => 'Clients', 'url' => '/clients'],
        ['label' => $client['prenom'] . ' ' . $client['nom'], 'url' => '/clients/' . (int) $client['id']],
        ['label' => 'Supprimer'],
    ]; ?>
    <?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

    <h1>Supprimer <?= e($client['prenom'] . ' ' . $client['nom']) ?> ?</h1>
    <p role="alert">Le client sera désactivé (historique conservé). Cette action est définitive depuis l'interface.</p>

    <?php if ($orders !== []): ?>
        <p role="status">
            Ce client a <?= count($orders) ?> commande(s) enregistrée(s). La suppression physique est
            interdite par la contrainte <code>RESTRICT</code> : le compte sera désactivé et l'historique
            des commandes conservé.
        </p>
    <?php endif; ?>

    <form method="post" action="/clients/<?= (int) $client['id'] ?>/delete">
        <?= \app\security\Csrf::field() ?>
        <?= form_token_field() ?>
        <button type="submit">Confirmer la suppression</button>
        <a href="/clients">Annuler</a>
    </form>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
