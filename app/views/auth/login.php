<?php include __DIR__ . '/../partials/header.php'; ?>
<main>
    <?php $crumbs = [
        ['label' => 'Accueil', 'url' => '/'],
        ['label' => 'Connexion'],
    ]; ?>
    <?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

    <h1><?= e($title) ?></h1>
    <?php if ($error !== null): ?>
        <p role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="/login">
        <?= \app\security\Csrf::field() ?>
        <label>Email
            <input type="email" name="email" value="<?= old('email') ?>" required>
        </label>
        <label>Mot de passe
            <input type="password" name="mot_de_passe" required>
        </label>
        <button type="submit">Se connecter</button>
    </form>

    <p>Pas encore de compte ? <a href="/register">Inscris-toi</a>.</p>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
