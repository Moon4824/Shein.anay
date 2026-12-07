<?php include __DIR__ . '/../partials/header.php'; ?>
<main>
    <?php $crumbs = [
        ['label' => 'Accueil', 'url' => '/'],
        ['label' => 'Inscription'],
    ]; ?>
    <?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

    <h1><?= e($title) ?></h1>

    <form method="post" action="/register">
        <?= \app\security\Csrf::field() ?>

        <?php foreach (['nom', 'prenom', 'email', 'mot_de_passe'] as $field): ?>
            <label><?= $field === 'mot_de_passe' ? 'Mot de passe' : ucfirst($field) ?>
                <input type="<?= $field === 'email' ? 'email' : ($field === 'mot_de_passe' ? 'password' : 'text') ?>"
                       name="<?= $field ?>"
                       value="<?= $field === 'mot_de_passe' ? '' : old($field) ?>"
                       aria-invalid="<?= isset($errors[$field]) ? 'true' : 'false' ?>"
                       required>
            </label>
            <?php if (isset($errors[$field])): ?>
                <p role="alert"><?= e($errors[$field]) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>

        <button type="submit">Créer mon compte</button>
        <a href="/login">Déjà inscrit ?</a>
    </form>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
