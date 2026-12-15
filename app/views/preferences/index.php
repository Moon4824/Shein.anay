<main>
    <div class="page-header">
        <h1 class="page-title"><?= e(t($title ?? 'Préférences')) ?></h1>
    </div>

    <div class="card">
        <form method="post" action="/preferences" class="preferences-form">
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>
            <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

            <label for="pref-langue"><?= e(t('Langue')) ?>
                <select id="pref-langue" name="langue">
                    <option value="fr"<?= $langue === 'fr' ? ' selected' : '' ?>>Français</option>
                    <option value="en"<?= $langue === 'en' ? ' selected' : '' ?>>English</option>
                </select>
            </label>

            <label class="checkbox-label">
                <input type="checkbox" name="notifications" value="1"<?= $notifications ? ' checked' : '' ?>>
                <?= e(t('Activer les notifications')) ?>
            </label>

            <button type="submit" class="btn btn-primary"><?= e(t('Enregistrer')) ?></button>
        </form>
        <p class="help-text">Les préférences sont enregistrées sur le serveur et retrouvées lors d'une prochaine connexion, même depuis un autre navigateur.</p>
    </div>
</main>
