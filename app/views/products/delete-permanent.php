<main>
    <div class="page-header">
        <h1 class="page-title">Suppression définitive</h1>
        <div class="page-actions"><a class="btn btn-ghost" href="/products/trash">← Retour à la corbeille</a></div>
    </div>

    <div class="card" style="max-width: 640px;">
        <div class="alert alert-error" role="alert">
            Le produit <strong><?= e($product['nom']) ?></strong> sera effacé de la base. Cette action est irréversible.
        </div>
        <p>Si ce produit apparaît dans une ligne de commande, la suppression sera refusée : l'historique des commandes doit rester lisible.</p>

        <form method="post" action="/products/<?= (int) $product['id'] ?>/delete-permanent" novalidate>
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>
            <div class="form-actions">
                <a class="btn btn-ghost" href="/products/trash">Annuler</a>
                <button type="submit" class="btn btn-danger">Confirmer la suppression définitive</button>
            </div>
        </form>
    </div>
</main>
