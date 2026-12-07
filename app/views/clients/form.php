<?php include __DIR__ . '/../partials/header.php'; ?>
<main>
    <?php $crumbs = $client === null
        ? [
            ['label' => 'Accueil', 'url' => '/'],
            ['label' => 'Clients', 'url' => '/clients'],
            ['label' => 'Nouveau'],
        ]
        : [
            ['label' => 'Accueil', 'url' => '/'],
            ['label' => 'Clients', 'url' => '/clients'],
            ['label' => $client['prenom'] . ' ' . $client['nom'], 'url' => '/clients/' . (int) $client['id']],
            ['label' => 'Modifier'],
        ]; ?>
    <?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

    <h1><?= e($title) ?></h1>
    <form method="post" action="<?= e($action) ?>">
        <?= \app\security\Csrf::field() ?>
        <?= form_token_field() ?>

        <?php foreach (['nom', 'prenom', 'email'] as $field): ?>
            <label><?= e(ucfirst($field)) ?>
                <input type="<?= $field === 'email' ? 'email' : 'text' ?>"
                       name="<?= $field ?>"
                       value="<?= $client !== null && old($field) === ''
                                    ? e($client[$field])
                                    : old($field) ?>"
                       aria-invalid="<?= isset($errors[$field]) ? 'true' : 'false' ?>">
            </label>
            <?php if (isset($errors[$field])): ?>
                <p role="alert"><?= e($errors[$field]) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($client === null): ?>
            <label>Mot de passe <input type="password" name="mot_de_passe"></label>
            <?php if (isset($errors['mot_de_passe'])): ?>
                <p role="alert"><?= e($errors['mot_de_passe']) ?></p>
            <?php endif; ?>
        <?php endif; ?>

        <button type="submit">Enregistrer</button>
        <a href="/clients">Annuler</a>
    </form>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
