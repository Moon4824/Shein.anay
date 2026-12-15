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
                    <?= icon('image', 'icon') ?>
                    <p>Aucune photo pour ce produit.</p>
                </div>
            <?php else: ?>
                <div class="product-gallery" id="product-gallery">
                    <?php foreach ($images as $index => $image): ?>
                        <button type="button" class="gallery-item" data-gallery-index="<?= (int) $index ?>" aria-label="Voir la photo <?= (int) $index + 1 ?>">
                            <img src="<?= e($image['lien']) ?>" alt="<?= e($product['nom']) ?> - photo <?= (int) $index + 1 ?>" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="lightbox" id="product-lightbox" hidden aria-hidden="true">
                    <div class="lightbox-backdrop" data-lightbox-close></div>
                    <div class="lightbox-dialog" role="dialog" aria-modal="true" aria-label="Photos du produit">
                        <button type="button" class="lightbox-close" data-lightbox-close aria-label="Fermer">×</button>
                        <button type="button" class="lightbox-nav lightbox-prev" data-lightbox-prev aria-label="Photo précédente">‹</button>
                        <figure class="lightbox-figure">
                            <img id="lightbox-image" src="" alt="">
                            <figcaption id="lightbox-caption" class="lightbox-caption"></figcaption>
                        </figure>
                        <button type="button" class="lightbox-nav lightbox-next" data-lightbox-next aria-label="Photo suivante">›</button>
                    </div>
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
                    <dd><?= e(number_format((float) $product['prix_unit'], 2, ',', ' ')) ?> Ar</dd>
                </div>
                <div>
                    <dt>Stock disponible</dt>
                    <dd>
                        <?= (int) $product['stock'] ?>
                        <?php if ((int) $product['stock'] <= (int) ($product['seuil_alerte'] ?? 5)): ?>
                            <span class="status-badge status-danger">Stock bas</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <?php if ($canEdit): ?>
                <div>
                    <dt>Seuil d'alerte</dt>
                    <dd><?= (int) ($product['seuil_alerte'] ?? 5) ?></dd>
                </div>
                <?php endif; ?>
                <div>
                    <dt>Description</dt>
                    <dd><?= e($product['description'] !== null && $product['description'] !== '' ? $product['description'] : '—') ?></dd>
                </div>
            </dl>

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
                                    <td><?= e(number_format((float) $price['PU'], 2, ',', ' ')) ?> Ar</td>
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

