<main>
    <div class="page-header">
        <h1 class="page-title"><?= e(t('Mon profil')) ?></h1>
        <div class="page-actions">
            <a class="btn btn-ghost" href="/profile/password">Changer mon mot de passe</a>
        </div>
    </div>

    <div class="card" style="max-width: 680px;">
        <p class="muted">Rôle : <span class="badge"><?= e($role) ?></span> (non modifiable depuis le profil).</p>

        <form method="post" action="/profile" novalidate>
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>

            <?php foreach (['nom', 'prenom', 'email'] as $field): ?>
                <label for="profile-<?= $field ?>"><?= $field === 'email' ? 'E-mail' : ucfirst($field) ?></label>
                <input type="<?= $field === 'email' ? 'email' : 'text' ?>"
                       id="profile-<?= $field ?>"
                       name="<?= $field ?>"
                       value="<?= old($field, 'profile', (string) $user[$field]) ?>"
                       aria-invalid="<?= isset($errors[$field]) ? 'true' : 'false' ?>"
                       required>
                <?php if (isset($errors[$field])): ?>
                    <p role="alert"><?= e($errors[$field]) ?></p>
                <?php endif; ?>
            <?php endforeach; ?>

            <label for="mot-de-passe-actuel">Mot de passe actuel (obligatoire pour valider)</label>
            <input type="password" id="mot-de-passe-actuel" name="mot_de_passe_actuel"
                   aria-invalid="<?= isset($errors['mot_de_passe_actuel']) ? 'true' : 'false' ?>" required>
            <?php if (isset($errors['mot_de_passe_actuel'])): ?>
                <p role="alert"><?= e($errors['mot_de_passe_actuel']) ?></p>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </div>
        </form>
    </div>
</main>
