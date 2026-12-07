<?php include __DIR__ . '/../partials/header.php'; ?>
<main>
    <h1><?= e($client['prenom'] . ' ' . $client['nom']) ?></h1>
    <dl>
        <dt>Email</dt><dd><?= e($client['email']) ?></dd>
        <dt>Ajouté le</dt><dd><?= e($client['date_ajout']) ?></dd>
    </dl>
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
