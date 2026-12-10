<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
    ['label' => 'Clients', 'url' => '/clients'],
    ['label' => $client['prenom'] . ' ' . $client['nom']],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title"><?= e($client['prenom'] . ' ' . $client['nom']) ?></h1>
        <div class="page-actions">
            <a class="btn btn-ghost" href="/clients">← Retour</a>
            <a class="btn btn-secondary" href="/clients/<?= (int) $client['id'] ?>/edit">Modifier</a>
            <a class="btn btn-danger" href="/clients/<?= (int) $client['id'] ?>/delete">Supprimer</a>
        </div>
    </div>

    <div class="detail-grid">
        <div class="card">
            <h2>Informations du client</h2>
            <dl>
                <div class="detail-item">
                    <dt class="k">Nom complet</dt>
                    <dd class="v"><?= e($client['prenom'] . ' ' . $client['nom']) ?></dd>
                </div>
                <div class="detail-item">
                    <dt class="k">Email</dt>
                    <dd class="v"><?= e($client['email']) ?></dd>
                </div>
                <div class="detail-item">
                    <dt class="k">Ajouté le</dt>
                    <dd class="v"><?= e($client['date_ajout']) ?></dd>
                </div>
            </dl>

            <h2>Commandes</h2>
            <?php if ($orders === []): ?>
                <p role="status">Aucune commande pour ce client.</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>N° commande</th>
                                <th>Montant</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?= e((string) $order['id']) ?></td>
                                <td><?= e((string) $order['montant']) ?> €</td>
                                <td><?= e((string) $order['date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div>
            <div class="card">
                <h2>Actions</h2>
                <div class="stack">
                    <a class="btn btn-secondary" href="/clients/<?= (int) $client['id'] ?>/edit">Modifier le client</a>
                    <a class="btn btn-danger" href="/clients/<?= (int) $client['id'] ?>/delete">Désactiver le client</a>
                    <a class="btn btn-ghost" href="/clients">Retour à la liste</a>
                </div>
            </div>

            <div class="card">
                <h2>Récapitulatif</h2>
                <div class="detail-item">
                    <div class="k">Nombre de commandes</div>
                    <div class="v"><?= count($orders) ?></div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
