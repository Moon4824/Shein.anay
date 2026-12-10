<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
    ['label' => 'Produits', 'url' => '/products'],
    ['label' => $product['nom'], 'url' => '/products/' . (int) $product['id']],
    ['label' => 'Supprimer'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title">Supprimer le produit</h1>
        <div class="page-actions">
            <a class="btn btn-ghost" href="/products/<?= (int) $product['id'] ?>">← Retour</a>
        </div>
    </div>

    <div class="card" style="max-width: 640px;">
        <div class="alert alert-info" role="status">
            <strong><?= e($product['nom']) ?></strong> sera retiré des listes mais restera dans l’historique.
        </div>

        <form method="post" action="/products/<?= (int) $product['id'] ?>/delete" novalidate>
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>

            <div class="form-actions">
                <a class="btn btn-ghost" href="/products/<?= (int) $product['id'] ?>">Annuler</a>
                <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
            </div>
        </form>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
