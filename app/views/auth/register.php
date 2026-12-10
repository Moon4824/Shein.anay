<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
    ['label' => 'Inscription'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div style="max-width: 560px; margin: 24px auto;">
        <div class="card">
            <div style="text-align:center; margin-bottom: 20px;">
                <div class="brand" style="color: var(--bleu); font-size: 1.8rem;">shein<span style="color:#c9a400;">.anay</span></div>
                <p class="muted" style="margin-top: 6px;">Créez votre compte</p>
            </div>

            <form method="post" action="/register" novalidate>
                <?= \app\security\Csrf::field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect ?? '/products') ?>">

                <div class="form-group">
                    <label for="nom">Nom *</label>
                    <input type="text" id="nom" name="nom" value="<?= old('nom') ?>"
                           aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>" required>
                    <?php if (isset($errors['nom'])): ?><p class="error-text" role="alert"><?= e($errors['nom']) ?></p><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="prenom">Prénom *</label>
                    <input type="text" id="prenom" name="prenom" value="<?= old('prenom') ?>"
                           aria-invalid="<?= isset($errors['prenom']) ? 'true' : 'false' ?>" required>
                    <?php if (isset($errors['prenom'])): ?><p class="error-text" role="alert"><?= e($errors['prenom']) ?></p><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>"
                           aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" required>
                    <?php if (isset($errors['email'])): ?><p class="error-text" role="alert"><?= e($errors['email']) ?></p><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="mot_de_passe">Mot de passe *</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe"
                           aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>" required>
                    <p class="help-text">Minimum 8 caractères.</p>
                    <?php if (isset($errors['mot_de_passe'])): ?><p class="error-text" role="alert"><?= e($errors['mot_de_passe']) ?></p><?php endif; ?>
                </div>

                <div class="form-actions" style="justify-content: space-between;">
                    <a class="btn btn-ghost" href="/login">Déjà inscrit ?</a>
                    <button type="submit" class="btn btn-primary">Créer mon compte</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
