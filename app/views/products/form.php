<?php
$selectedCategory = (int) old('categorie_id', 'product', $product === null ? '0' : (string) $product['categorie_id']);
$existingImages = array_map(static fn ($image) => (string) $image['lien'], $images);
?>

<main>
    <div class="page-header">
        <h1 class="page-title"><?= e($title) ?></h1>
        <div class="page-actions">
            <a class="btn btn-ghost" href="<?= $product === null ? '/products' : '/products/' . (int) $product['id'] ?>">← Retour</a>
        </div>
    </div>

    <div class="card" style="max-width: 760px;">
        <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" novalidate>
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>

            <div class="form-group">
                <label for="nom">Nom *</label>
                <input type="text" id="nom" name="nom"
                       value="<?= $product !== null && old('nom', 'product') === '' ? e($product['nom']) : old('nom', 'product') ?>"
                       aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"
                       placeholder="Ex. : Robe fluide">
                <?php if (isset($errors['nom'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['nom']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="prix_unit">Prix unitaire (€) *</label>
                <input type="number" id="prix_unit" name="prix_unit" step="0.01" min="0"
                       value="<?= $product !== null && old('prix_unit', 'product') === '' ? e((string) $product['prix_unit']) : old('prix_unit', 'product') ?>"
                       aria-invalid="<?= isset($errors['prix_unit']) ? 'true' : 'false' ?>"
                       placeholder="0.00">
                <?php if (isset($errors['prix_unit'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['prix_unit']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="stock">Stock *</label>
                <input type="number" id="stock" name="stock" step="1" min="0"
                       value="<?= $product !== null && old('stock', 'product') === '' ? e((string) $product['stock']) : old('stock', 'product') ?>"
                       aria-invalid="<?= isset($errors['stock']) ? 'true' : 'false' ?>"
                       placeholder="0">
                <?php if (isset($errors['stock'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['stock']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="seuil_alerte">Seuil d'alerte stock *</label>
                <input type="number" id="seuil_alerte" name="seuil_alerte" step="1" min="0"
                       value="<?= $product !== null && old('seuil_alerte', 'product') === '' ? e((string) ($product['seuil_alerte'] ?? 5)) : (old('seuil_alerte', 'product') !== '' ? old('seuil_alerte', 'product') : '5') ?>"
                       aria-invalid="<?= isset($errors['seuil_alerte']) ? 'true' : 'false' ?>"
                       placeholder="5">
                <p class="help-text">Le tableau de bord signale le produit quand le stock est inférieur ou égal à ce seuil.</p>
                <?php if (isset($errors['seuil_alerte'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['seuil_alerte']) ?></p>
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
                          placeholder="Description du produit"><?= $product !== null && old('description', 'product') === '' ? e((string) $product['description']) : old('description', 'product') ?></textarea>
            </div>

            <div class="form-group">
                <label>Images du produit</label>

                <?php if ($existingImages !== []): ?>
                    <div class="existing-images">
                        <?php foreach ($existingImages as $lien): ?>
                            <label class="existing-image-item">
                                <img src="<?= e($lien) ?>" alt="Image produit" class="existing-image-preview">
                                <span class="existing-image-remove"><input type="checkbox" name="remove_images[]" value="<?= e($lien) ?>"> Supprimer</span>
                                <input type="hidden" name="existing_images[]" value="<?= e($lien) ?>">
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="help-text">Cochez “Supprimer” pour retirer une image existante.</p>
                <?php endif; ?>

                <div id="images" class="stack">
                    <input type="file" name="new_images[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                </div>
                <div class="form-actions" style="margin-top:8px;">
                    <button type="button" class="btn btn-ghost" data-add-image data-target="images">+ Ajouter une image</button>
                </div>
                <p class="help-text">Formats acceptés : JPG, PNG, WEBP (max 5 Mo). Les fichiers sont enregistrés dans <code>/assets/images/products/</code>.</p>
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

