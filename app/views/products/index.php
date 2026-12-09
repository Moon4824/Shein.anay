<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/'],
    ['label' => 'Produits'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title">Produits</h1>
        <div class="page-actions">
            <?php if (is_gestionnaire()): ?>
                <a class="btn btn-primary" href="/products/create">+ Nouveau produit</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($products === []): ?>
        <div class="empty-state" role="status">
            <span class="icon" aria-hidden="true">👗</span>
            <p>Aucun produit ne correspond à cette liste.</p>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <?php $price = number_format((float) $product['prix_unit'], 2, ',', ' '); ?>
                <article class="product-card">
                    <a class="product-image" href="/products/<?= (int) $product['id'] ?>">
                        <?php if (!empty($product['image'])): ?>
                            <img src="<?= e($product['image']) ?>" alt="<?= e($product['nom']) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="product-no-image" aria-hidden="true">📷</span>
                        <?php endif; ?>
                    </a>
                    <div class="product-body">
                        <p class="product-category"><?= e($product['categorie']) ?></p>
                        <h2 class="product-name">
                            <a href="/products/<?= (int) $product['id'] ?>"><?= e($product['nom']) ?></a>
                        </h2>
                        <p class="product-price"><?= e($price) ?> €</p>
                        <p class="product-stock">Stock disponible : <?= (int) $product['stock'] ?></p>

                        <div class="product-cart" aria-label="Ajout au panier">
                            <button type="button" class="btn btn-ghost cart-btn" disabled
                                    aria-label="Diminuer la quantité">−</button>
                            <span class="cart-qty" aria-label="Quantité">0</span>
                            <button type="button" class="btn btn-ghost cart-btn" disabled
                                    aria-label="Augmenter la quantité">+</button>
                            <button type="button" class="btn btn-secondary" disabled>Ajouter au panier</button>
                        </div>
                        <p class="help-text">Le panier sera disponible à l’étape suivante.</p>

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
            'page' => $p,
            'sort' => $sort,
            'dir'  => $dir,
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
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
