<?php $readOnly = !is_gestionnaire(); ?>
<main>
    <div class="page-header"><h1 class="page-title"><?= e($title) ?></h1></div>

    <form method="post" action="<?= e($action) ?>" id="order-form">
        <?= \app\security\Csrf::field() ?>
        <?= form_token_field() ?>

        <?php if (is_gestionnaire()): ?>
            <div class="card">
                <label for="client_id">Client
                    <select id="client_id" name="client_id" required aria-invalid="<?= isset($errors['client_id']) ? 'true' : 'false' ?>">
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
            <p class="help-text">Vérifiez le contenu de votre panier avant de confirmer la commande.</p>
        <?php endif; ?>

        <?php $productOptions = static function () use ($products): string {
            $html = '<option value="0">— Choisir un produit —</option>';
            foreach ($products as $product) {
                $html .= '<option value="' . (int) $product['id'] . '" data-price="'
                    . e((float) $product['prix_unit']) . '">'
                    . e($product['nom']) . ' — ' . e(number_format((float) $product['prix_unit'], 2, ',', ' '))
                    . ' Ar (stock ' . (int) $product['stock'] . ')</option>';
            }
            return $html;
        }; ?>

        <div class="card">
            <h2><?= $readOnly ? 'Récapitulatif' : 'Lignes de la commande' ?></h2>
            <?php if (isset($errors['lines'])): ?>
                <p role="alert"><?= e($errors['lines']) ?></p>
            <?php endif; ?>

            <div class="table-wrapper">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Quantité</th>
                            <th>Total ligne</th>
                            <?php if (!$readOnly): ?><th>Action</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="order-lines">
                        <?php $orderTotal = 0.0; ?>
                        <?php foreach ($lines as $i => $line): ?>
                            <?php
                                $price = 0.0;
                                $productName = 'Produit';
                                foreach ($products as $product) {
                                    if ((int) $product['id'] === (int) $line['product_id']) {
                                        $price = (float) $product['prix_unit'];
                                        $productName = (string) $product['nom'];
                                        break;
                                    }
                                }
                                $lineTotal = $price * (int) $line['qte'];
                                $orderTotal += $lineTotal;
                            ?>
                            <tr class="order-line">
                                <td>
                                    <?php if ($readOnly): ?>
                                        <?= e($productName) ?>
                                        <input type="hidden" name="lines[<?= (int) $i ?>][product_id]" value="<?= (int) $line['product_id'] ?>">
                                    <?php else: ?>
                                        <select name="lines[<?= (int) $i ?>][product_id]" class="line-product" required>
                                            <?php foreach ($products as $product): ?>
                                                <option value="<?= (int) $product['id'] ?>" data-price="<?= e((float) $product['prix_unit']) ?>"<?= (int) $product['id'] === (int) $line['product_id'] ? ' selected' : '' ?>>
                                                    <?= e($product['nom']) ?> — <?= e(number_format((float) $product['prix_unit'], 2, ',', ' ')) ?> Ar (stock <?= (int) $product['stock'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($readOnly): ?>
                                        <?= (int) $line['qte'] ?>
                                        <input type="hidden" name="lines[<?= (int) $i ?>][qte]" value="<?= (int) $line['qte'] ?>">
                                    <?php else: ?>
                                        <input type="number" name="lines[<?= (int) $i ?>][qte]" class="line-qty" min="1"
                                               value="<?= (int) $line['qte'] ?>" required>
                                    <?php endif; ?>
                                </td>
                                <td class="line-total"><?= e(number_format($lineTotal, 2, ',', ' ')) ?> Ar</td>
                                <?php if (!$readOnly): ?>
                                    <td><button type="button" class="btn btn-danger remove-line">Retirer</button></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <?php if ($readOnly): ?>
                        <tfoot>
                            <tr class="cart-total-row">
                                <td colspan="1"></td>
                                <td class="cart-total-label">Total</td>
                                <td class="cart-total-value"><?= e(number_format($orderTotal, 2, ',', ' ')) ?> Ar</td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>

            <?php if (!$readOnly): ?>
                <template id="order-line-template">
                    <tr class="order-line">
                        <td><select name="lines[__I__][product_id]" class="line-product" required><?= $productOptions() ?></select></td>
                        <td><input type="number" name="lines[__I__][qte]" class="line-qty" min="1" value="1" required></td>
                        <td class="line-total">0,00 Ar</td>
                        <td><button type="button" class="btn btn-danger remove-line">Retirer</button></td>
                    </tr>
                </template>

                <button type="button" class="btn btn-ghost" id="add-line">+ Ajouter une ligne</button>
                <p class="cart-total">Total de la commande : <strong id="order-total">0,00 Ar</strong></p>
            <?php endif; ?>
        </div>

        <div class="page-actions">
            <button type="submit" class="btn btn-primary"><?= $readOnly ? 'Passer la commande' : 'Enregistrer la commande' ?></button>
            <a class="btn btn-ghost" href="<?= $readOnly ? '/cart' : '/orders' ?>">Annuler</a>
        </div>
    </form>
</main>
