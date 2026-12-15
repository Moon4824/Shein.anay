<?php
$notifOn = (int) ($_SESSION['user']['notifications'] ?? 1) === 1;
$notifLabel = $notifOn ? 'Désactiver les notifications' : 'Activer les notifications';
?>
<form method="post" action="/preferences/notifications/toggle" class="notif-toggle-form">
    <?= \app\security\Csrf::field() ?>
    <?= form_token_field() ?>
    <input type="hidden" name="redirect" value="<?= e((string) ($_SERVER['REQUEST_URI'] ?? '/products')) ?>">
    <button type="submit" class="notif-toggle-btn<?= $notifOn ? ' is-on' : ' is-off' ?>"
            aria-label="<?= e(t($notifLabel)) ?>" title="<?= e(t($notifLabel)) ?>"
            aria-pressed="<?= $notifOn ? 'true' : 'false' ?>">
        <?= icon($notifOn ? 'bell' : 'bell_off') ?>
        <span class="notif-toggle-text"><?= e(t($notifOn ? 'Notifications activées' : 'Notifications désactivées')) ?></span>
    </button>
</form>
