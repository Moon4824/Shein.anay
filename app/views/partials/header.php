<?php
$title = $title ?? 'Shein.anay';
$user  = $_SESSION['user'] ?? null;
$path  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$isActive = static function (string $prefix) use ($path): string {
    if ($prefix === '/') {
        return $path === '/' ? ' class="active"' : '';
    }
    return str_starts_with($path, $prefix) ? ' class="active"' : '';
};

$initials = '';
if ($user !== null) {
    $initials = mb_strtoupper(mb_substr((string) $user['prenom'], 0, 1) . mb_substr((string) $user['nom'], 0, 1));
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — Shein.anay</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/app.js" nonce="<?= e(Flight::get('csp_nonce')) ?>" defer></script>
</head>
<body>
<header class="topbar">
    <a class="brand" href="/">shein<span>.anay</span></a>

    <nav class="main-menu" aria-label="Navigation principale">
        <a href="/"<?= $isActive('/') ?>>Accueil</a>
        <?php if ($user !== null): ?>
            <a href="/products"<?= $isActive('/products') ?>>Produits</a>
            <?php if (is_utilisateur() && !is_gestionnaire()): ?>
                <a href="/cart"<?= $isActive('/cart') ?>>Panier (<?= \app\models\Cart::count() ?>)</a>
            <?php endif; ?>
            <a href="/orders"<?= $isActive('/orders') ?>>Commandes</a>
        <?php endif; ?>
        <?php if (is_admin()): ?>
        <a href="/clients"<?= $isActive('/clients') ?>>Clients</a>
            <a href="/admin/users"<?= $isActive('/admin') ?>>Administration</a>
        <?php endif; ?>
        <?php if ($user === null): ?>
            <a href="/login"<?= $isActive('/login') ?>>Connexion</a>
            <a href="/register"<?= $isActive('/register') ?>>Inscription</a>
        <?php endif; ?>
    </nav>

    <?php if ($user !== null): ?>
        <div class="user-zone">
            <span class="badge <?= is_admin() ? 'badge-admin' : 'badge-user' ?>">
                <?= e($_SESSION['user']['role']) ?>
            </span>
            <span class="avatar" aria-hidden="true"><?= e($initials) ?></span>
            <span class="user-name"><?= e($user['prenom'] . ' ' . $user['nom']) ?></span>
            <form method="post" action="/logout" class="logout-form">
                <?= \app\security\Csrf::field() ?>
                <button type="submit">Déconnexion</button>
            </form>
        </div>
    <?php endif; ?>
</header>

<?php if (!empty($_SESSION['flash'])): ?>
    <div id="messages" class="messages" aria-live="polite">
        <?php foreach ($_SESSION['flash'] as $flash): ?>
            <div class="message message--<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"
                 role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <span aria-hidden="true"><?= $flash['type'] === 'error' ? '✖' : '✔' ?></span>
                <span><?= e($flash['message']) ?></span>
            </div>
        <?php endforeach; ?>
        <?php unset($_SESSION['flash']); ?>
    </div>
<?php endif; ?>
