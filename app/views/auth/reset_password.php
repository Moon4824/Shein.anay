<main>
    <div style="max-width: 480px; margin: 24px auto;">
        <div class="card">
            <div style="text-align:center; margin-bottom: 20px;">
                <div class="brand" style="color: var(--bleu); font-size: 1.8rem;">shein<span style="color:#c9a400;">.anay</span></div>
                <p class="muted" style="margin-top: 6px;">Choisissez un nouveau mot de passe</p>
            </div>

            <form method="post" action="/reset-password" novalidate>
                <?= \app\security\Csrf::field() ?>
                <input type="hidden" name="token" value="<?= e($token ?? '') ?>">

                <div class="form-group">
                    <label for="mot_de_passe">Nouveau mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe"
                           aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>" required>
                    <?php if (isset($errors['mot_de_passe'])): ?><p class="error-text" role="alert"><?= e($errors['mot_de_passe']) ?></p><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="mot_de_passe_confirmation">Confirmer le mot de passe</label>
                    <input type="password" id="mot_de_passe_confirmation" name="mot_de_passe_confirmation"
                           aria-invalid="<?= isset($errors['mot_de_passe_confirmation']) ? 'true' : 'false' ?>" required>
                    <?php if (isset($errors['mot_de_passe_confirmation'])): ?><p class="error-text" role="alert"><?= e($errors['mot_de_passe_confirmation']) ?></p><?php endif; ?>
                </div>

                <div class="form-actions" style="justify-content: space-between;">
                    <a class="btn btn-ghost" href="/login">Annuler</a>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</main>
