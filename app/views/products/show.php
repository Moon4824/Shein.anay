<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/'],
    ['label' => 'Produits', 'url' => '/products'],
    ['label' => $product['nom']],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title"><?= e($product['nom']) ?></h1>
        <div class="page-actions">
            <a class="btn btn-ghost" href="/products">← Retour à la liste</a>
            <?php if ($canEdit): ?>
                <a class="btn btn-ghost" href="/products/<?= (int) $product['id'] ?>/edit">Modifier</a>
                <a class="btn btn-danger" href="/products/<?= (int) $product['id'] ?>/delete">Supprimer</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="detail-grid">
        <div class="card">
            <h2>Photos</h2>
            <?php if ($images === []): ?>
                <div class="empty-state" role="status">
                    <span class="icon" aria-hidden="true">📷</span>
                    <p>Aucune photo pour ce produit.</p>
                </div>
            <?php else: ?>
                <div class="product-gallery">
                    <?php foreach ($images as $image): ?>
                        <img src="<?= e($image['lien']) ?>" alt="<?= e($product['nom']) ?>">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Fiche produit</h2>
            <dl>
                <div>
                    <dt>Catégorie</dt>
                    <dd><?= e($product['categorie']) ?></dd>
                </div>
                <div>
                    <dt>Prix</dt>
                    <dd><?= e(number_format((float) $product['prix_unit'], 2, ',', ' ')) ?> €</dd>
                </div>
                <div>
                    <dt>Stock disponible</dt>
                    <dd><?= (int) $product['stock'] ?></dd>
                </div>
                <div>
                    <dt>Description</dt>
                    <dd><?= e($product['description'] !== null && $product['description'] !== '' ? $product['description'] : '—') ?></dd>
                </div>
            </dl>

            <div class="product-cart" aria-label="Ajout au panier">
                <button type="button" class="btn btn-ghost cart-btn" disabled aria-label="Diminuer la quantité">−</button>
                <span class="cart-qty" aria-label="Quantité">0</span>
                <button type="button" class="btn btn-ghost cart-btn" disabled aria-label="Augmenter la quantité">+</button>
                <button type="button" class="btn btn-secondary" disabled>Ajouter au panier</button>
            </div>
            <p class="help-text">Le panier sera disponible à l’étape suivante.</p>
        </div>
    </div>

    <?php if ($canEdit): ?>
        <div class="card">
            <h2>Historique des prix</h2>
            <?php if ($history === []): ?>
                <div class="empty-state" role="status">
                    <p>Aucun prix enregistré pour ce produit.</p>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Prix</th>
                                <th>Fin de validité</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $price): ?>
                                <tr>
                                    <td><?= e(number_format((float) $price['PU'], 2, ',', ' ')) ?> €</td>
                                    <td><?= $price['date_fin'] === null ? 'En cours' : e($price['date_fin']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
