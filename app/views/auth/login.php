<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
    ['label' => 'Connexion'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div style="max-width: 480px; margin: 24px auto;">
        <div class="card">
            <div style="text-align:center; margin-bottom: 20px;">
                <div class="brand" style="color: var(--bleu); font-size: 1.8rem;">shein<span style="color:#c9a400;">.anay</span></div>
                <p class="muted" style="margin-top: 6px;">Connectez-vous à votre espace</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="/login" novalidate>
                <?= \app\security\Csrf::field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect ?? '/products') ?>">

                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>" placeholder="vous@exemple.com" required>
                </div>

                <div class="form-group">
                    <label for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" placeholder="Votre mot de passe" required>
                </div>

                <div class="form-actions" style="justify-content: space-between;">
                    <a class="btn btn-ghost" href="/register<?= !empty($redirect) && $redirect !== '/products' ? '?redirect=' . e(urlencode($redirect)) : '' ?>">Créer un compte</a>
                    <button type="submit" class="btn btn-primary">Se connecter</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
