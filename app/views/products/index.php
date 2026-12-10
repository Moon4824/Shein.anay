<main>
    <div class="page-header">
        <h1 class="page-title">Produits</h1>
        <div class="page-actions">
            <?php if (is_gestionnaire()): ?>
                <a class="btn btn-primary" href="/products/create">+ Nouveau produit</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card filter-card">
        <form method="get" action="/products" class="filter-form" id="product-filters"
              aria-label="Trier et filtrer les produits" data-ajax-list="#product-results" data-api="/api/products">
            <div class="filter-grid">
                <label class="filter-field" for="q">
                    <span class="filter-label">Recherche</span>
                    <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nom, catégorie...">
                </label>
                <label class="filter-field" for="cat">
                    <span class="filter-label">Catégorie</span>
                    <select id="cat" name="cat">
                        <option value="0">Toutes</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"<?= (int) $category['id'] === $cat ? ' selected' : '' ?>>
                                <?= e($category['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="filter-field filter-field-price" for="min_price">
                    <span class="filter-label">Prix min</span>
                    <input type="number" id="min_price" name="min_price" min="0" step="0.01" value="<?= e($minPrice) ?>" placeholder="0">
                </label>
                <label class="filter-field filter-field-price" for="max_price">
                    <span class="filter-label">Prix max</span>
                    <input type="number" id="max_price" name="max_price" min="0" step="0.01" value="<?= e($maxPrice) ?>" placeholder="100">
                </label>
                <label class="filter-field" for="sort">
                    <span class="filter-label">Trier par</span>
                    <select id="sort" name="sort">
                        <?php foreach (['nom' => 'Nom', 'prix_unit' => 'Prix', 'stock' => 'Stock', 'categorie' => 'Catégorie'] as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= $value === $sort ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="filter-field" for="dir">
                    <span class="filter-label">Ordre</span>
                    <select id="dir" name="dir">
                        <option value="asc"<?= $dir === 'asc' ? ' selected' : '' ?>>Croissant</option>
                        <option value="desc"<?= $dir === 'desc' ? ' selected' : '' ?>>Décroissant</option>
                    </select>
                </label>
            </div>

            <div class="filter-actions">
                <input type="hidden" name="page" value="<?= (int) $page ?>">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a class="btn btn-ghost" href="/products">Réinitialiser</a>
                <p class="help-text list-loading" id="product-loading" aria-live="polite"></p>
            </div>
        </form>
    </div>

    <div id="product-results" data-list-container>
        <?php include __DIR__ . '/list.php'; ?>
    </div>
</main>

