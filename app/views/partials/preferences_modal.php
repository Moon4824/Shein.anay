<?php $redirect = e((string) ($_SERVER['REQUEST_URI'] ?? '/products')); ?>
<div class="modal-backdrop" id="preferences-modal" role="dialog" aria-modal="true"
     aria-labelledby="preferences-modal-title" hidden>
    <div class="modal-card">
        <h2 id="preferences-modal-title"><?= e(t('Préférences')) ?></h2>
        <p class="muted">Choisissez votre langue et vos notifications.</p>

        <form method="post" action="/preferences" class="preferences-form">
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>
            <input type="hidden" name="redirect" value="<?= $redirect ?>">

            <label for="modal-langue"><?= e(t('Langue')) ?>
                <select id="modal-langue" name="langue">
                    <option value="fr" selected>Français</option>
                    <option value="en">English</option>
                </select>
            </label>

            <label class="checkbox-label">
                <input type="checkbox" name="notifications" value="1" checked>
                <?= e(t('Notifications')) ?>
            </label>

            <div class="modal-actions">
                <button type="submit" class="btn btn-primary"><?= e(t('Enregistrer')) ?></button>
            </div>
        </form>

        <form method="post" action="/preferences/ignore" class="modal-actions">
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>
            <input type="hidden" name="redirect" value="<?= $redirect ?>">
            <button type="submit" class="btn btn-ghost"><?= e(t('Ignorer')) ?></button>
        </form>

        <noscript>
            <p class="help-text"><a href="/preferences">Ouvrir la page des préférences</a></p>
        </noscript>
    </div>
</div>
