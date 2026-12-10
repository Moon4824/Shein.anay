<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/'],
    ['label' => 'Commandes'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title">Commandes</h1>
        <div class="page-actions">
            <?php if (is_utilisateur() && !is_gestionnaire()): ?>
                <a class="btn btn-primary" href="/orders/create">Nouvelle commande</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($orders === []): ?>
        <div class="empty-state" role="status">
            <span class="icon" aria-hidden="true">📦</span>
            <p>Aucune commande à afficher.</p>
            <p class="muted">Créez une commande depuis votre panier pour la voir apparaître ici.</p>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Date</th>
                            <?php if (is_gestionnaire()): ?><th>Client</th><?php endif; ?>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Détail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?= (int) $order['id'] ?></td>
                                <td><?= e($order['date']) ?></td>
                                <?php if (is_gestionnaire()): ?>
                                    <td><?= e($order['prenom'] . ' ' . $order['nom']) ?></td>
                                <?php endif; ?>
                                <td><?= e(number_format((float) $order['montant'], 2, ',', ' ')) ?> €</td>
                                <td><span class="badge"><?= e($order['statut']) ?></span></td>
                                <td><a href="/orders/<?= (int) $order['id'] ?>">Ouvrir</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
