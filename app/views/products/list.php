<?php $hasFilters = $q !== '' || $cat !== 0 || $minPrice !== '' || $maxPrice !== '' || $sort !== 'nom' || $dir !== 'asc'; ?>

<?php if ($products === []): ?>
    <div class="empty-state" role="status">
        <?= icon('product', 'icon') ?>
        <p><?= $hasFilters ? 'Aucun produit ne correspond à ces filtres.' : 'Aucun produit disponible pour le moment.' ?></p>
        <p class="muted">Essayez un autre terme ou supprimez les filtres.</p>
        <a class="btn btn-ghost" href="/products">Réinitialiser les filtres</a>
    </div>
<?php else: ?>
    <p class="muted" role="status"><?= (int) $total ?> produit(s) trouvé(s).</p>

    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <?php $price = number_format((float) $product['prix_unit'], 2, ',', ' '); ?>
            <article class="product-card">
                <a class="product-image" href="/products/<?= (int) $product['id'] ?>">
                    <?php if (!empty($product['image'])): ?>
                        <img src="<?= e($product['image']) ?>" alt="<?= e($product['nom']) ?>" loading="lazy">
                    <?php else: ?>
                        <?= icon('image', 'product-no-image') ?>
                    <?php endif; ?>
                </a>
                <div class="product-body">
                    <p class="product-category"><?= e($product['categorie']) ?></p>
                    <h2 class="product-name">
                        <a href="/products/<?= (int) $product['id'] ?>"><?= e($product['nom']) ?></a>
                    </h2>
                    <p class="product-price"><?= e($price) ?> €</p>
                    <p class="product-stock">Stock disponible : <?= (int) $product['stock'] ?></p>

                    <?php if (!is_gestionnaire()): ?>
                        <?php if ((int) $product['stock'] > 0): ?>
                            <?php if (is_utilisateur()): ?>
                                <form method="post" action="/cart/add/<?= (int) $product['id'] ?>" class="product-cart">
                                    <?= \app\security\Csrf::field() ?>
                                    <?= form_token_field() ?>
                                    <label class="cart-qty-label">Quantité
                                        <input type="number" name="qte" min="1" max="<?= (int) $product['stock'] ?>" value="1">
                                    </label>
                                    <button type="submit" class="btn btn-secondary">Ajouter au panier</button>
                                </form>
                            <?php else: ?>
                                <div class="product-cart">
                                    <a class="btn btn-secondary" href="/login?redirect=<?= e(urlencode('/products/' . (int) $product['id'])) ?>">Ajouter au panier</a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="help-text" role="status">Rupture de stock.</p>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if (is_gestionnaire()): ?>
                        <div class="product-actions">
                            <a class="btn btn-ghost" href="/products/<?= (int) $product['id'] ?>/edit">Modifier</a>
                            <a class="btn btn-danger" href="/products/<?= (int) $product['id'] ?>/delete">Supprimer</a>
                        </div>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php $pageUrl = static fn (int $p): string => '/products?' . http_build_query([
        'page'      => $p,
        'sort'      => $sort,
        'dir'       => $dir,
        'cat'       => $cat,
        'q'         => $q,
        'min_price' => $minPrice,
        'max_price' => $maxPrice,
    ]); ?>
    <nav class="pagination" aria-label="Pagination">
        <?php if ($page > 1): ?>
            <a href="<?= e($pageUrl($page - 1)) ?>" rel="prev">‹ Précédent</a>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $pages; $p++): ?>
            <a href="<?= e($pageUrl($p)) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
            <a href="<?= e($pageUrl($page + 1)) ?>" rel="next">Suivant ›</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
