<main>
    <div style="max-width: 480px; margin: 24px auto;">
        <div class="card">
            <div style="text-align:center; margin-bottom: 20px;">
                <div class="brand" style="color: var(--bleu); font-size: 1.8rem;">shein<span style="color:#c9a400;">.anay</span></div>
                <p class="muted" style="margin-top: 6px;">Réinitialiser votre mot de passe</p>
            </div>

            <p class="muted" style="margin-bottom: 16px;">Saisissez votre adresse e-mail. Si un compte correspond, un lien de réinitialisation sera envoyé.</p>
            <p class="muted" style="margin-bottom: 16px; font-size:.9rem;">Mode simulation (local) : <a href="/dev/mailbox">ouvrir la boîte mail</a>.</p>

            <form method="post" action="/forgot-password" novalidate>
                <?= \app\security\Csrf::field() ?>

                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?= old('email', 'forgot_password') ?>"
                           placeholder="vous@exemple.com"
                           aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" required>
                    <?php if (isset($errors['email'])): ?><p class="error-text" role="alert"><?= e($errors['email']) ?></p><?php endif; ?>
                </div>

                <div class="form-actions" style="justify-content: space-between;">
                    <a class="btn btn-ghost" href="/login">Retour à la connexion</a>
                    <button type="submit" class="btn btn-primary">Envoyer le lien</button>
                </div>
            </form>
        </div>
    </div>
</main>
