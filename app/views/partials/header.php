<?php
$title = $title ?? 'Shein.anay';
$user  = $_SESSION['user'] ?? null;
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
        <?php if ($user !== null): ?>
            <?php if (is_admin()): ?>
                <a href="/clients">Clients</a>
                <a href="/admin/users">Comptes et rôles</a>
            <?php endif; ?>
            <span class="user-identity"><?= e($user['prenom'] . ' ' . $user['nom']) ?></span>
            <form method="post" action="/logout" class="logout-form">
                <?= \app\security\Csrf::field() ?>
                <button type="submit">Déconnexion</button>
            </form>
        <?php else: ?>
            <a href="/login">Connexion</a>
            <a href="/register">Inscription</a>
        <?php endif; ?>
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
