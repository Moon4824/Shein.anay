<main>
    <div class="page-header">
        <h1 class="page-title">Suppression définitive de la commande #<?= (int) $order['id'] ?></h1>
        <div class="page-actions"><a class="btn btn-ghost" href="/orders/trash">← Retour à la corbeille</a></div>
    </div>

    <div class="card" style="max-width: 640px;">
        <div class="alert alert-error" role="alert">
            La commande, ses lignes et son historique de statuts seront effacés. Cette action est irréversible.
        </div>
        <p>Les produits concernés ne sont pas modifiés : ils restent disponibles pour d'autres commandes.</p>

        <form method="post" action="/orders/<?= (int) $order['id'] ?>/delete-permanent" novalidate>
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>
            <div class="form-actions">
                <a class="btn btn-ghost" href="/orders/trash">Annuler</a>
                <button type="submit" class="btn btn-danger">Confirmer la suppression définitive</button>
            </div>
        </form>
    </div>
</main>
