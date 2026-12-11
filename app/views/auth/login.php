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

            <?php if (!empty($showVerifyLink)): ?>
                <p style="margin: 0 0 16px;"><a href="/verify-email/resend">Renvoyer le lien de vérification</a> · <a href="/dev/mailbox">Boîte mail (simulation)</a></p>
            <?php endif; ?>

            <form method="post" action="/login" novalidate>
                <?= \app\security\Csrf::field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect ?? '/products') ?>">

                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?= old('email', 'login') ?>"
                           placeholder="vous@exemple.com"
                           aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" required>
                    <?php if (isset($errors['email'])): ?><p class="error-text" role="alert"><?= e($errors['email']) ?></p><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe"
                           placeholder="Votre mot de passe"
                           aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>" required>
                    <?php if (isset($errors['mot_de_passe'])): ?><p class="error-text" role="alert"><?= e($errors['mot_de_passe']) ?></p><?php endif; ?>
                </div>

                <p style="margin: -6px 0 14px; text-align:right;">
                    <a href="/forgot-password">Mot de passe oublié ?</a>
                </p>

                <div class="form-actions" style="justify-content: space-between;">
                    <a class="btn btn-ghost" href="/register<?= !empty($redirect) && $redirect !== '/products' ? '?redirect=' . e(urlencode($redirect)) : '' ?>">Créer un compte</a>
                    <button type="submit" class="btn btn-primary">Se connecter</button>
                </div>
            </form>
        </div>

        <p class="auth-footer">Pas encore de compte ? <a href="/register<?= !empty($redirect) && $redirect !== '/products' ? '?redirect=' . e(urlencode($redirect)) : '' ?>">Inscrivez-vous</a></p>
    </div>
</main>
