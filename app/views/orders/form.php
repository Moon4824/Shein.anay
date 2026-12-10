<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
    ['label' => 'Commandes', 'url' => '/orders'],
    ['label' => $isEdit ? 'Modifier' : 'Nouvelle commande'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header"><h1 class="page-title"><?= e($title) ?></h1></div>

    <form method="post" action="<?= e($action) ?>" id="order-form">
        <?= \app\security\Csrf::field() ?>
        <?= form_token_field() ?>

        <?php if (is_gestionnaire()): ?>
            <div class="card">
                <label for="client_id">Client
                    <select id="client_id" name="client_id" required>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?= (int) $client['id'] ?>"<?= (int) $client['id'] === $clientId ? ' selected' : '' ?>>
                                <?= e($client['prenom'] . ' ' . $client['nom']) ?> — <?= e($client['email']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php if (isset($errors['client_id'])): ?>
                    <p role="alert"><?= e($errors['client_id']) ?></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p class="help-text">La commande est enregistrée pour votre propre compte.</p>
        <?php endif; ?>

        <?php $productOptions = static function () use ($products): string {
            $html = '<option value="0">— Choisir un produit —</option>';
            foreach ($products as $product) {
                $html .= '<option value="' . (int) $product['id'] . '" data-price="'
                    . e((float) $product['prix_unit']) . '">'
                    . e($product['nom']) . ' — ' . e(number_format((float) $product['prix_unit'], 2, ',', ' '))
                    . ' € (stock ' . (int) $product['stock'] . ')</option>';
            }
            return $html;
        }; ?>

        <div class="card">
            <h2>Lignes de la commande</h2>
            <?php if (isset($errors['lines'])): ?>
                <p role="alert"><?= e($errors['lines']) ?></p>
            <?php endif; ?>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>Produit</th><th>Quantité</th><th>Total ligne</th><th>Action</th></tr>
                    </thead>
                    <tbody id="order-lines">
                        <?php foreach ($lines as $i => $line): ?>
                            <?php $price = 0.0; foreach ($products as $product) { if ((int) $product['id'] === (int) $line['product_id']) { $price = (float) $product['prix_unit']; break; } } ?>
                            <tr class="order-line">
                                <td>
                                    <select name="lines[<?= (int) $i ?>][product_id]" class="line-product" required>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?= (int) $product['id'] ?>" data-price="<?= e((float) $product['prix_unit']) ?>"<?= (int) $product['id'] === (int) $line['product_id'] ? ' selected' : '' ?>>
                                                <?= e($product['nom']) ?> — <?= e(number_format((float) $product['prix_unit'], 2, ',', ' ')) ?> € (stock <?= (int) $product['stock'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="number" name="lines[<?= (int) $i ?>][qte]" class="line-qty" min="1"
                                           value="<?= (int) $line['qte'] ?>" required></td>
                                <td class="line-total"><?= e(number_format($price * (int) $line['qte'], 2, ',', ' ')) ?> €</td>
                                <td><button type="button" class="btn btn-danger remove-line">Retirer</button></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <template id="order-line-template">
                <tr class="order-line">
                    <td><select name="lines[__I__][product_id]" class="line-product" required><?= $productOptions() ?></select></td>
                    <td><input type="number" name="lines[__I__][qte]" class="line-qty" min="1" value="1" required></td>
                    <td class="line-total">0,00 €</td>
                    <td><button type="button" class="btn btn-danger remove-line">Retirer</button></td>
                </tr>
            </template>

            <button type="button" class="btn btn-ghost" id="add-line">+ Ajouter une ligne</button>
            <p class="cart-total">Total de la commande : <strong id="order-total">0,00 €</strong></p>
        </div>

        <div class="page-actions">
            <button type="submit" class="btn btn-primary">Enregistrer la commande</button>
            <a class="btn btn-ghost" href="/orders">Annuler</a>
        </div>
    </form>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
