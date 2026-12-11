<main>
    <div class="page-header">
        <h1 class="page-title">Changer mon mot de passe</h1>
        <div class="page-actions"><a class="btn btn-ghost" href="/profile">← Retour au profil</a></div>
    </div>

    <div class="card" style="max-width: 680px;">
        <form method="post" action="/profile/password" novalidate>
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>

            <label for="mot-de-passe-actuel">Mot de passe actuel</label>
            <input type="password" id="mot-de-passe-actuel" name="mot_de_passe_actuel"
                   autocomplete="current-password"
                   aria-invalid="<?= isset($errors['mot_de_passe_actuel']) ? 'true' : 'false' ?>" required>
            <?php if (isset($errors['mot_de_passe_actuel'])): ?>
                <p role="alert"><?= e($errors['mot_de_passe_actuel']) ?></p>
            <?php endif; ?>

            <label for="nouveau-mot-de-passe">Nouveau mot de passe (8 caractères minimum)</label>
            <input type="password" id="nouveau-mot-de-passe" name="mot_de_passe"
                   autocomplete="new-password" minlength="8"
                   aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>" required>
            <?php if (isset($errors['mot_de_passe'])): ?>
                <p role="alert"><?= e($errors['mot_de_passe']) ?></p>
            <?php endif; ?>

            <label for="confirmation">Confirmer le nouveau mot de passe</label>
            <input type="password" id="confirmation" name="confirmation"
                   autocomplete="new-password"
                   aria-invalid="<?= isset($errors['confirmation']) ? 'true' : 'false' ?>" required>
            <?php if (isset($errors['confirmation'])): ?>
                <p role="alert"><?= e($errors['confirmation']) ?></p>
            <?php endif; ?>

            <div class="form-actions">
                <a class="btn btn-ghost" href="/profile">Annuler</a>
                <button type="submit" class="btn btn-primary">Modifier le mot de passe</button>
            </div>
        </form>
    </div>
</main>
