<main>
    <div class="page-header">
        <h1 class="page-title">Supprimer la catégorie</h1>
        <div class="page-actions">
            <a class="btn btn-ghost" href="/categories">← Retour</a>
        </div>
    </div>

    <div class="card" style="max-width: 640px;">
        <p>Voulez-vous supprimer la catégorie <strong><?= e($category['nom']) ?></strong> ?</p>
        <p class="muted">La suppression sera refusée si des produits utilisent encore cette catégorie.</p>

        <form method="post" action="/categories/<?= (int) $category['id'] ?>/delete">
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>
            <div class="form-actions">
                <a class="btn btn-ghost" href="/categories">Annuler</a>
                <button type="submit" class="btn btn-danger">Supprimer</button>
            </div>
        </form>
    </div>
</main>
