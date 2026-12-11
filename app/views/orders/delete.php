<main>
    <div class="page-header">
        <h1 class="page-title">Supprimer la commande #<?= (int) $order['id'] ?></h1>
        <div class="page-actions"><a class="btn btn-ghost" href="/orders/<?= (int) $order['id'] ?>">← Retour</a></div>
    </div>

    <div class="card" style="max-width: 640px;">
        <div class="alert alert-info" role="status">
            La commande sera retirée des listes mais restera dans l'historique et dans la corbeille.
        </div>

        <form method="post" action="/orders/<?= (int) $order['id'] ?>/delete" novalidate>
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>
            <div class="form-actions">
                <a class="btn btn-ghost" href="/orders/<?= (int) $order['id'] ?>">Annuler</a>
                <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
            </div>
        </form>
    </div>
</main>
