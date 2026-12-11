<?php
$title = $title ?? 'Shein.anay';
$user  = $_SESSION['user'] ?? null;
$path  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$role  = (string) ($_SESSION['user']['role'] ?? 'visiteur');
$isBackOffice = is_gestionnaire();
$cartCount = cart_count();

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

$cartBadge = static function () use ($cartCount): string {
    if ($cartCount <= 0) {
        return '';
    }
    return '<span class="cart-badge" aria-label="' . e((string) $cartCount) . ' article(s)">' . e((string) $cartCount) . '</span>';
};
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
<body class="<?= $isBackOffice ? 'layout-admin' : 'layout-shop' ?>">
<?php if ($isBackOffice): ?>
<div class="admin-shell">
    <aside class="sidebar" aria-label="Menu gestion">
        <a class="brand sidebar-brand" href="/products">shein<span>.anay</span></a>

        <nav class="sidebar-menu" aria-label="Navigation gestion">
            <p class="sidebar-section">Boutique</p>
            <a href="/products"<?= $isActive('/products') ?>>Produits</a>
            <a href="/categories"<?= $isActive('/categories') ?>>Catégories</a>
            <a href="/orders"<?= $isActive('/orders') ?>>Commandes</a>
            <a href="/profile"<?= $isActive('/profile') ?>>Mon profil</a>
            <?php if (is_admin()): ?>
                <a href="/dashboard"<?= $isActive('/dashboard') ?>>Tableau de bord</a>
            <?php endif; ?>

            <?php if (is_admin()): ?>
                <p class="sidebar-section">Administration</p>
                <a href="/clients"<?= $isActive('/clients') ?>>Clients</a>
                <a href="/admin/users"<?= $isActive('/admin/users') ?>>Comptes et rôles</a>
                <a href="/admin/journal"<?= $isActive('/admin/journal') ?>>Journal des actions</a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-user">
            <div class="sidebar-user-info">
                <span class="avatar" aria-hidden="true"><?= e($initials) ?></span>
                <div>
                    <a class="user-name" href="/profile"><?= e($user['prenom'] . ' ' . $user['nom']) ?></a>
                    <span class="badge <?= is_admin() ? 'badge-admin' : 'badge-user' ?>"><?= e($role) ?></span>
                </div>
            </div>
            <a class="btn btn-ghost" href="/profile">Mon profil</a>
            <form method="post" action="/logout" class="logout-form">
                <?= \app\security\Csrf::field() ?>
                <button type="submit">Déconnexion</button>
            </form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="admin-topbar-title">
                <span class="muted">Espace <?= e(is_admin() ? 'administration' : 'gestion') ?></span>
            </div>
            <a class="btn btn-ghost" href="/products">Voir la boutique</a>
        </header>
<?php else: ?>
<header class="topbar">
    <a class="brand" href="/products">shein<span>.anay</span></a>

    <form class="topbar-search" method="get" action="/products" role="search">
        <label class="sr-only" for="nav-q">Rechercher un produit</label>
        <input type="search" id="nav-q" name="q" placeholder="Rechercher..." value="<?= e((string) (Flight::request()->query['q'] ?? '')) ?>">
        <button type="submit" class="topbar-search-btn" aria-label="Rechercher">
            <?= icon('search') ?>
        </button>
    </form>

    <nav class="main-menu" aria-label="Navigation principale">
        <a href="/products"<?= $isActive('/products') ?>>Produits</a>

        <?php if (is_utilisateur()): ?>
            <a href="/orders"<?= $isActive('/orders') ?>>Mes commandes</a>
        <?php endif; ?>
        <?php if ($user !== null): ?>
            <a href="/profile"<?= $isActive('/profile') ?>>Mon profil</a>
        <?php endif; ?>

        <a href="<?= is_utilisateur() ? '/cart' : '/login?redirect=' . e(urlencode('/cart')) ?>" class="cart-link<?= str_starts_with($path, '/cart') ? ' active' : '' ?>">
            <?= icon('cart') ?>
            <span>Panier</span>
            <?= $cartBadge() ?>
        </a>

        <?php if ($user === null): ?>
            <a href="/login"<?= $isActive('/login') ?>>Connexion</a>
            <a href="/register"<?= $isActive('/register') ?>>Inscription</a>
        <?php endif; ?>
    </nav>

    <?php if ($user !== null): ?>
        <div class="user-zone">
            <span class="avatar" aria-hidden="true"><?= e($initials) ?></span>
            <a class="user-name" href="/profile"><?= e($user['prenom']) ?></a>
            <a class="btn btn-ghost" href="/profile">Mon profil</a>
            <form method="post" action="/logout" class="logout-form">
                <?= \app\security\Csrf::field() ?>
                <button type="submit">Déconnexion</button>
            </form>
        </div>
    <?php endif; ?>
</header>
<?php endif; ?>

<?php if (!empty($_SESSION['flash'])): ?>
    <div id="messages" class="messages" aria-live="polite">
        <?php foreach ($_SESSION['flash'] as $flash): ?>
            <div class="message message--<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"
                 role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= icon($flash['type'] === 'error' ? 'error' : 'check') ?>
                <span><?= e($flash['message']) ?></span>
            </div>
        <?php endforeach; ?>
        <?php unset($_SESSION['flash']); ?>
    </div>
<?php endif; ?>

