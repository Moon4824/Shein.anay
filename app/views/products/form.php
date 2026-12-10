<?php
$oldImages   = $_SESSION['old']['images'] ?? null;
$imageValues = $oldImages !== null
    ? array_values((array) $oldImages)
    : array_map(static fn ($image) => (string) $image['lien'], $images);
if ($imageValues === []) {
    $imageValues = ['', ''];
} else {
    $imageValues[] = ''; // un champ libre pour ajouter une image
}
$selectedCategory = (int) old('categorie_id', $product === null ? '0' : (string) $product['categorie_id']);
?>
<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
    ['label' => 'Produits', 'url' => '/products'],
]; ?>
<?php if ($product === null): ?>
    <?php $crumbs[] = ['label' => 'Nouveau produit']; ?>
<?php else: ?>
    <?php $crumbs[] = ['label' => $product['nom'], 'url' => '/products/' . (int) $product['id']]; ?>
    <?php $crumbs[] = ['label' => 'Modifier']; ?>
<?php endif; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title"><?= e($title) ?></h1>
        <div class="page-actions">
            <a class="btn btn-ghost" href="<?= $product === null ? '/products' : '/products/' . (int) $product['id'] ?>">← Retour</a>
        </div>
    </div>

    <div class="card" style="max-width: 760px;">
        <form method="post" action="<?= e($action) ?>" novalidate>
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>

            <div class="form-group">
                <label for="nom">Nom *</label>
                <input type="text" id="nom" name="nom"
                       value="<?= $product !== null && old('nom') === '' ? e($product['nom']) : old('nom') ?>"
                       aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"
                       placeholder="Ex. : Robe fluide">
                <?php if (isset($errors['nom'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['nom']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="prix_unit">Prix unitaire (€) *</label>
                <input type="number" id="prix_unit" name="prix_unit" step="0.01" min="0"
                       value="<?= $product !== null && old('prix_unit') === '' ? e((string) $product['prix_unit']) : old('prix_unit') ?>"
                       aria-invalid="<?= isset($errors['prix_unit']) ? 'true' : 'false' ?>"
                       placeholder="0.00">
                <?php if (isset($errors['prix_unit'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['prix_unit']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="stock">Stock *</label>
                <input type="number" id="stock" name="stock" step="1" min="0"
                       value="<?= $product !== null && old('stock') === '' ? e((string) $product['stock']) : old('stock') ?>"
                       aria-invalid="<?= isset($errors['stock']) ? 'true' : 'false' ?>"
                       placeholder="0">
                <?php if (isset($errors['stock'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['stock']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="categorie_id">Catégorie *</label>
                <select id="categorie_id" name="categorie_id"
                        aria-invalid="<?= isset($errors['categorie_id']) ? 'true' : 'false' ?>">
                    <option value="0">— Choisir une catégorie —</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"<?= (int) $category['id'] === $selectedCategory ? ' selected' : '' ?>>
                            <?= e($category['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['categorie_id'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['categorie_id']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4"
                          placeholder="Description du produit"><?= $product !== null && old('description') === '' ? e((string) $product['description']) : old('description') ?></textarea>
            </div>

            <div class="form-group">
                <label>Images (URL)</label>
                <div id="images" class="stack">
                    <?php foreach ($imageValues as $lien): ?>
                        <input type="text" name="images[]" value="<?= e($lien) ?>"
                               placeholder="/assets/images/products/robe-fluide-1.svg">
                    <?php endforeach; ?>
                </div>
                <p class="help-text">Chemin local sous <code>/assets/images/products/</code> (fichier existant) ou URL complète. Laissez un champ vide pour supprimer l’image correspondante.</p>
                <button type="button" class="btn btn-ghost" data-add-image data-target="images">+ Ajouter une image</button>
                <?php if (isset($errors['images'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['images']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <a class="btn btn-ghost" href="<?= $product === null ? '/products' : '/products/' . (int) $product['id'] ?>">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
