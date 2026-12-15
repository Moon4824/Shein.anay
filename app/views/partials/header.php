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
<html lang="<?= e($_SESSION['user']['langue'] ?? 'fr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t($title)) ?> — Shein.anay</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/app.js" nonce="<?= e(Flight::get('csp_nonce')) ?>" defer></script>
</head>
<body class="<?= $isBackOffice ? 'layout-admin' : 'layout-shop' ?>">
<?php if ($isBackOffice): ?>
<div class="admin-shell">
    <aside class="sidebar" aria-label="<?= e(t('Menu gestion')) ?>">
        <a class="brand sidebar-brand" href="/products">shein<span>.anay</span></a>

        <nav class="sidebar-menu" aria-label="<?= e(t('Menu gestion')) ?>">
            <p class="sidebar-section"><?= e(t('Boutique')) ?></p>
            <a href="/products"<?= $isActive('/products') ?>><?= e(t('Produits')) ?></a>
            <a href="/categories"<?= $isActive('/categories') ?>><?= e(t('Catégories')) ?></a>
            <a href="/orders"<?= $isActive('/orders') ?>><?= e(t('Commandes')) ?></a>
            <a href="/profile"<?= $isActive('/profile') ?>><?= e(t('Mon profil')) ?></a>
            <?php if (is_admin()): ?>
                <a href="/dashboard"<?= $isActive('/dashboard') ?>><?= e(t('Tableau de bord')) ?></a>
            <?php endif; ?>

            <?php if (is_admin()): ?>
                <p class="sidebar-section"><?= e(t('Administration')) ?></p>
                <a href="/clients"<?= $isActive('/clients') ?>><?= e(t('Clients')) ?></a>
                <a href="/admin/users"<?= $isActive('/admin/users') ?>><?= e(t('Comptes et rôles')) ?></a>
                <a href="/admin/journal"<?= $isActive('/admin/journal') ?>><?= e(t('Journal des actions')) ?></a>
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
            <a class="btn btn-ghost" href="/profile"><?= e(t('Mon profil')) ?></a>
            <?php include __DIR__ . '/notification_toggle.php'; ?>
            <form method="post" action="/logout" class="logout-form">
                <?= \app\security\Csrf::field() ?>
                <button type="submit"><?= e(t('Déconnexion')) ?></button>
            </form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="admin-topbar-title">
                <span class="muted"><?= e(t(is_admin() ? 'Espace administration' : 'Espace gestion')) ?></span>
            </div>
            <a class="btn btn-ghost" href="/products"><?= e(t('Voir la boutique')) ?></a>
        </header>
<?php else: ?>
<header class="topbar">
    <a class="brand" href="/products">shein<span>.anay</span></a>

    <nav class="main-menu" aria-label="<?= e(t('Navigation principale')) ?>">
        <a href="/products"<?= $isActive('/products') ?>><?= e(t('Produits')) ?></a>

        <?php if (is_utilisateur()): ?>
            <a href="/orders"<?= $isActive('/orders') ?>><?= e(t('Mes commandes')) ?></a>
        <?php endif; ?>

        <a href="<?= is_utilisateur() ? '/cart' : '/login?redirect=' . e(urlencode('/cart')) ?>" class="cart-link<?= str_starts_with($path, '/cart') ? ' active' : '' ?>">
            <?= icon('cart') ?>
            <span><?= e(t('Panier')) ?></span>
            <?= $cartBadge() ?>
        </a>

        <?php if ($user === null): ?>
            <a href="/login"<?= $isActive('/login') ?>><?= e(t('Connexion')) ?></a>
            <a href="/register"<?= $isActive('/register') ?>><?= e(t('Inscription')) ?></a>
        <?php endif; ?>
    </nav>

    <?php if ($user !== null): ?>
        <div class="user-menu">
            <button type="button" class="user-menu-trigger" id="profile-menu-button"
                    aria-label="<?= e(t('Menu profil')) ?>" aria-haspopup="menu"
                    aria-expanded="false" aria-controls="profile-menu-panel">
                <span class="avatar" aria-hidden="true"><?= e($initials) ?></span>
                <span class="user-menu-identite">
                    <span class="user-menu-name"><?= e($user['prenom']) ?></span>
                    <span class="user-menu-role"><?= e(t($role)) ?></span>
                </span>
                <span class="user-menu-caret" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7 10 5 5 5-5"/></svg>
                </span>
            </button>

            <div class="user-menu-panel" id="profile-menu-panel" role="menu" aria-labelledby="profile-menu-button" hidden>
                <div class="user-menu-profile">
                    <span class="avatar avatar-large" aria-hidden="true"><?= e($initials) ?></span>
                    <div class="user-menu-profile-copy">
                        <strong><?= e($user['prenom'] . ' ' . $user['nom']) ?></strong>
                        <?php if (!empty($user['email'])): ?>
                            <span><?= e($user['email']) ?></span>
                        <?php endif; ?>
                        <span class="badge <?= is_admin() ? 'badge-admin' : 'badge-user' ?>"><?= e(t($role)) ?></span>
                    </div>
                </div>

                <div class="user-menu-divider" role="separator"></div>

                <div class="user-menu-actions">
                    <a class="user-menu-item" href="/profile" role="menuitem">
                        <?= icon('user') ?>
                        <span><?= e(t('Mon profil')) ?></span>
                        <span class="user-menu-arrow" aria-hidden="true">›</span>
                    </a>

                    <?php if (is_utilisateur()): ?>
                        <a class="user-menu-item" href="/orders" role="menuitem">
                            <?= icon('package') ?>
                            <span><?= e(t('Mes commandes')) ?></span>
                            <span class="user-menu-arrow" aria-hidden="true">›</span>
                        </a>
                    <?php endif; ?>

                    <?php if ($isBackOffice): ?>
                        <a class="user-menu-item" href="/products" role="menuitem">
                            <?= icon('product') ?>
                            <span><?= e(t('Voir la boutique')) ?></span>
                            <span class="user-menu-arrow" aria-hidden="true">›</span>
                        </a>
                    <?php endif; ?>

                    <div class="user-menu-item user-menu-item-static" role="none">
                        <?php include __DIR__ . '/notification_toggle.php'; ?>
                    </div>
                </div>

                <div class="user-menu-divider" role="separator"></div>

                <form method="post" action="/logout" class="logout-form user-menu-logout">
                    <?= \app\security\Csrf::field() ?>
                    <button type="submit" class="user-menu-item user-menu-item-btn" role="menuitem">
                        <?= icon('lock') ?>
                        <span><?= e(t('Déconnexion')) ?></span>
                    </button>
                </form>
            </div>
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
