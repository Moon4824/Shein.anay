<?php include __DIR__ . '/../partials/header.php'; ?>
<main>
    <?php $crumbs = [
        ['label' => 'Accueil', 'url' => '/'],
        ['label' => 'Clients', 'url' => '/clients'],
        ['label' => $client['prenom'] . ' ' . $client['nom']],
    ]; ?>
    <?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

    <h1><?= e($client['prenom'] . ' ' . $client['nom']) ?></h1>
    <dl>
        <dt>Email</dt><dd><?= e($client['email']) ?></dd>
        <dt>Ajouté le</dt><dd><?= e($client['date_ajout']) ?></dd>
    </dl>

    <p>
        <a class="button" href="/clients/<?= (int) $client['id'] ?>/edit">Modifier</a>
        <a class="button button--danger" href="/clients/<?= (int) $client['id'] ?>/delete">Supprimer</a>
    </p>

    <h2>Commandes</h2>
    <?php if ($orders === []): ?>
        <p role="status">Aucune commande pour ce client.</p>
    <?php else: ?>
        <ul><?php foreach ($orders as $order): ?>
            <li>#<?= e($order['id']) ?> — <?= e($order['montant']) ?> € — <?= e($order['date']) ?></li>
        <?php endforeach; ?></ul>
    <?php endif; ?>
    <a href="/clients">Retour à la liste</a>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
