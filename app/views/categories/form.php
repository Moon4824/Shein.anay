<main>
    <div class="page-header">
        <h1 class="page-title"><?= e($title) ?></h1>
        <div class="page-actions">
            <a class="btn btn-ghost" href="/categories">← Retour</a>
        </div>
    </div>

    <div class="card" style="max-width: 640px;">
        <form method="post" action="<?= e($action) ?>" novalidate>
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>

            <div class="form-group">
                <label for="nom">Nom *</label>
                <input type="text" id="nom" name="nom"
                       value="<?= $category !== null && old('nom', 'category') === '' ? e($category['nom']) : old('nom', 'category') ?>"
                       aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"
                       placeholder="Ex. : Robes">
                <?php if (isset($errors['nom'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['nom']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <a class="btn btn-ghost" href="/categories">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</main>
