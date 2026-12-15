<?php include __DIR__ . '/partials/header.php'; ?>
<?php if (($_SESSION['user'] ?? null) !== null && !empty($_SESSION['need_preferences'])): ?>
    <?php include __DIR__ . '/partials/preferences_modal.php'; ?>
<?php endif; ?>
<?php include __DIR__ . '/partials/breadcrumb.php'; ?>
<div id="network-status" class="network-status" role="status" aria-live="polite" hidden></div>
<?= $body ?? '' ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
