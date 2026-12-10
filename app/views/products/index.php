<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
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
        <form method="get" action="/products" class="filter-form" id="product-filters"
              aria-label="Trier et filtrer les produits" data-ajax-list="#product-results" data-api="/api/products">
            <label for="q">Recherche
                <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nom, description, catégorie">
            </label>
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
            <label for="min_price">Prix min
                <input type="number" id="min_price" name="min_price" min="0" step="0.01" value="<?= e($minPrice) ?>" placeholder="0">
            </label>
            <label for="max_price">Prix max
                <input type="number" id="max_price" name="max_price" min="0" step="0.01" value="<?= e($maxPrice) ?>" placeholder="100">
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
            <input type="hidden" name="page" value="<?= (int) $page ?>">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a class="btn btn-ghost" href="/products">Réinitialiser</a>
            <p class="help-text list-loading" id="product-loading" aria-live="polite"></p>
        </form>
    </div>

    <div id="product-results" data-list-container>
        <?php include __DIR__ . '/list.php'; ?>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
