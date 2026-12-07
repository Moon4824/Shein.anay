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
</head>
<body>
<header>
    <a href="/">Shein.anay</a>
    <nav>
        <?php if ($user !== null): ?>
            <a href="/clients">Clients</a>
            <span><?= e($user['prenom'] . ' ' . $user['nom']) ?></span>
            <?php if (($user['role'] ?? '') === 'administrateur'): ?>
                <a href="/admin/users">Comptes</a>
            <?php endif; ?>
            <form method="post" action="/logout" style="display:inline">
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
    <div id="messages">
        <?php foreach ($_SESSION['flash'] as $flash): ?>
            <div role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <span aria-hidden="true"><?= $flash['type'] === 'error' ? '✖' : '✔' ?></span>
                <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>
        <?php unset($_SESSION['flash']); ?>
    </div>
<?php endif; ?>
