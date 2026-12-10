<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/'],
    ['label' => 'Produits', 'url' => '/products'],
    ['label' => 'Panier'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title">Mon panier</h1>
        <?php if ($items !== []): ?>
            <div class="page-actions"><a class="btn btn-primary" href="/orders/create">Valider la commande</a></div>
        <?php endif; ?>
    </div>

    <?php if ($items === []): ?>
        <div class="empty-state" role="status">
            <span class="icon" aria-hidden="true">🛒</span>
            <p>Votre panier est vide.</p>
            <p class="muted">Ajoutez des produits depuis la liste pour préparer une commande.</p>
            <a class="btn btn-ghost" href="/products">Voir les produits</a>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Prix unitaire</th>
                            <th>Quantité</th>
                            <th>Total ligne</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= e($item['nom']) ?></td>
                                <td><?= e(number_format($item['prix_unit'], 2, ',', ' ')) ?> €</td>
                                <td>
                                    <form method="post" action="/cart/update/<?= (int) $item['id'] ?>" class="inline-form">
                                        <?= \app\security\Csrf::field() ?>
                                        <?= form_token_field() ?>
                                        <input type="number" name="qte" min="1" max="<?= (int) $item['stock'] ?>"
                                               value="<?= (int) $item['qte'] ?>" aria-label="Quantité pour <?= e($item['nom']) ?>">
                                        <button type="submit" class="btn btn-ghost">Modifier</button>
                                    </form>
                                </td>
                                <td><?= e(number_format($item['total'], 2, ',', ' ')) ?> €</td>
                                <td>
                                    <form method="post" action="/cart/remove/<?= (int) $item['id'] ?>" class="inline-form">
                                        <?= \app\security\Csrf::field() ?>
                                        <?= form_token_field() ?>
                                        <button type="submit" class="btn btn-danger">Retirer</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="cart-total">Total du panier : <strong><?= e(number_format($total, 2, ',', ' ')) ?> €</strong></p>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
