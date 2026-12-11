<main>
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= e($title ?? 'Changer mon adresse e-mail') ?></h1>
            <p class="muted">La nouvelle adresse ne remplace l’ancienne qu’après confirmation du lien reçu.</p>
        </div>
    </div>

    <div class="card" style="max-width: 640px;">
        <p><strong>Adresse actuelle :</strong> <?= e((string) ($user['email'] ?? '')) ?></p>
        <?php if (!empty($user['pending_email'])): ?>
            <p><strong>Nouvelle adresse en attente :</strong> <?= e((string) $user['pending_email']) ?> <span class="muted">(en attente de vérification)</span></p>
        <?php endif; ?>

        <form method="post" action="/profile/email" novalidate style="margin-top:16px;">
            <?= \app\security\Csrf::field() ?>

            <div class="form-group">
                <label for="email">Nouvelle adresse e-mail</label>
                <input type="email" id="email" name="email" value="<?= old('email', 'profile_email') ?>"
                       aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" required>
                <?php if (isset($errors['email'])): ?><p class="error-text" role="alert"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="mot_de_passe">Mot de passe actuel (confirmation)</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe"
                       aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>" required>
                <?php if (isset($errors['mot_de_passe'])): ?><p class="error-text" role="alert"><?= e($errors['mot_de_passe']) ?></p><?php endif; ?>
            </div>

            <div class="form-actions">
                <a class="btn btn-ghost" href="/products">Annuler</a>
                <button type="submit" class="btn btn-primary">Envoyer la vérification</button>
            </div>
        </form>

        <p class="muted" style="margin-top: 16px; font-size:.9rem;">Mode simulation (local) : <a href="/dev/mailbox">ouvrir la boîte mail</a>.</p>
    </div>
</main>
