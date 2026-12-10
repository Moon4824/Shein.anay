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

    <div class="card">
        <form method="get" action="/products" class="filter-form" aria-label="Trier et filtrer les produits">
            <label for="cat">Catégorie
                <select id="cat" name="cat">
                    <option value="0">Toutes les catégories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"<?= (int) $category['id'] === $cat ? ' selected' : '' ?>>
                            <?= e($category['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label for="sort">Trier par
                <select id="sort" name="sort">
                    <?php foreach (['nom' => 'Nom', 'prix_unit' => 'Prix', 'stock' => 'Stock', 'categorie' => 'Catégorie'] as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $value === $sort ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label for="dir">Ordre
                <select id="dir" name="dir">
                    <option value="asc"<?= $dir === 'asc' ? ' selected' : '' ?>>Croissant</option>
                    <option value="desc"<?= $dir === 'desc' ? ' selected' : '' ?>>Décroissant</option>
                </select>
            </label>
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <?php if ($cat !== 0 || $sort !== 'nom' || $dir !== 'asc'): ?>
                <a class="btn btn-ghost" href="/products">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($products === []): ?>
        <div class="empty-state" role="status">
            <span class="icon" aria-hidden="true">👗</span>
            <p><?= $cat > 0 ? 'Aucun produit dans cette catégorie.' : 'Aucun produit disponible pour le moment.' ?></p>
            <p class="muted">Essayez une autre catégorie ou réinitialisez les filtres.</p>
            <a class="btn btn-ghost" href="/products">Réinitialiser les filtres</a>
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

                        <?php if (is_utilisateur() && !is_gestionnaire()): ?>
                            <?php if ((int) $product['stock'] > 0): ?>
                                <form method="post" action="/cart/add/<?= (int) $product['id'] ?>" class="product-cart">
                                    <?= \app\security\Csrf::field() ?>
                                    <?= form_token_field() ?>
                                    <label class="cart-qty-label">Quantité
                                        <input type="number" name="qte" min="1" max="<?= (int) $product['stock'] ?>" value="1">
                                    </label>
                                    <button type="submit" class="btn btn-secondary">Ajouter au panier</button>
                                </form>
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
            'page' => $p,
            'sort' => $sort,
            'dir'  => $dir,
            'cat'  => $cat,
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
