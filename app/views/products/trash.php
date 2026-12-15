<main>
    <div class="page-header">
        <h1 class="page-title">Corbeille des produits</h1>
        <div class="page-actions"><a class="btn btn-ghost" href="/products">← Retour aux produits</a></div>
    </div>

    <div class="card">
        <p class="help-text" role="note">
            <?= icon('lock') ?>
            La corbeille n'est pas vidée automatiquement. La suppression définitive est réservée à l'administrateur et irréversible.
        </p>
    </div>

    <?php if ($products === []): ?>
        <div class="empty-state" role="status">
            <span class="icon" aria-hidden="true">🗑</span>
            <p>La corbeille est vide.</p>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Produit</th><th>Catégorie</th><th>Supprimé le</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?= e($product['nom']) ?></td>
                                <td><?= e($product['categorie']) ?></td>
                                <td><?= e($product['deleted_at']) ?></td>
                                <td>
                                    <form method="post" action="/products/<?= (int) $product['id'] ?>/restore" class="inline-form">
                                        <?= \app\security\Csrf::field() ?>
                                        <?= form_token_field() ?>
                                        <button type="submit" class="btn btn-ghost">Restaurer</button>
                                    </form>
                                    <?php if (is_admin()): ?>
                                        <a class="btn btn-danger" href="/products/<?= (int) $product['id'] ?>/delete-permanent">Supprimer définitivement</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</main>
