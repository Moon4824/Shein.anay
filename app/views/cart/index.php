<main>
    <div class="page-header">
        <h1 class="page-title"><?= e(t('Mon panier')) ?></h1>
        <?php if ($items !== []): ?>
            <div class="page-actions"><a class="btn btn-primary" href="/orders/create">Valider la commande</a></div>
        <?php endif; ?>
    </div>

    <?php if ($items === []): ?>
        <div class="empty-state" role="status">
            <?= icon('cart', 'icon') ?>
            <p>Votre panier est vide.</p>
            <p class="muted">Ajoutez des produits depuis la liste pour préparer une commande.</p>
            <a class="btn btn-ghost" href="/products">Voir les produits</a>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="table-wrapper">
                <table class="cart-table">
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
                            <?php
                                $qty   = (int) $item['qte'];
                                $stock = (int) $item['stock'];
                                $minus = max(1, $qty - 1);
                                $plus  = min($stock, $qty + 1);
                            ?>
                            <tr>
                                <td><?= e($item['nom']) ?></td>
                                <td><?= e(number_format($item['prix_unit'], 2, ',', ' ')) ?> Ar</td>
                                <td>
                                    <form method="post" action="/cart/update/<?= (int) $item['id'] ?>" class="qty-control" aria-label="Quantité pour <?= e($item['nom']) ?>">
                                        <?= \app\security\Csrf::field() ?>
                                        <?= form_token_field() ?>
                                        <button type="submit" name="qte" value="<?= $minus ?>" class="qty-btn" aria-label="Diminuer la quantité"<?= $qty <= 1 ? ' disabled' : '' ?>>−</button>
                                        <span class="qty-value" aria-live="polite"><?= $qty ?></span>
                                        <button type="submit" name="qte" value="<?= $plus ?>" class="qty-btn" aria-label="Augmenter la quantité"<?= $qty >= $stock ? ' disabled' : '' ?>>+</button>
                                    </form>
                                </td>
                                <td><?= e(number_format($item['total'], 2, ',', ' ')) ?> Ar</td>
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
                    <tfoot>
                        <tr class="cart-total-row">
                            <td colspan="3"></td>
                            <td class="cart-total-label">Total</td>
                            <td class="cart-total-value"><?= e(number_format($total, 2, ',', ' ')) ?> Ar</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endif; ?>
</main>

