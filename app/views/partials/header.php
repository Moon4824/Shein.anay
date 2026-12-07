<?php
$title = $title ?? 'Shein.anay';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/app.js" nonce="<?= e(Flight::get('csp_nonce')) ?>" defer></script>
</head>
<body>
<header class="site-header">
    <a class="brand" href="/">Shein.anay</a>
    <nav>
        <a href="/clients">Clients</a>
    </nav>
</header>

<?php if (!empty($_SESSION['flash'])): ?>
    <div id="messages" class="messages">
        <?php foreach ($_SESSION['flash'] as $flash): ?>
            <div class="message message--<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"
                 role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <span aria-hidden="true"><?= $flash['type'] === 'error' ? '✖' : '✔' ?></span>
                <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>
        <?php unset($_SESSION['flash']); ?>
    </div>
<?php endif; ?>
