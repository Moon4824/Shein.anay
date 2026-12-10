<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = $client === null
    ? [
        ['label' => 'Accueil', 'url' => '/products'],
        ['label' => 'Clients', 'url' => '/clients'],
        ['label' => 'Nouveau client'],
    ]
    : [
        ['label' => 'Accueil', 'url' => '/products'],
        ['label' => 'Clients', 'url' => '/clients'],
        ['label' => $client['prenom'] . ' ' . $client['nom'], 'url' => '/clients/' . (int) $client['id']],
        ['label' => 'Modifier'],
    ]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title"><?= e($title) ?></h1>
        <div class="page-actions">
            <a class="btn btn-ghost" href="<?= $client === null ? '/clients' : '/clients/' . (int) $client['id'] ?>">← Retour</a>
        </div>
    </div>

    <div class="card" style="max-width: 760px;">
        <form method="post" action="<?= e($action) ?>" novalidate>
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>

            <div class="form-group">
                <label for="nom">Nom *</label>
                <input type="text" id="nom" name="nom"
                       value="<?= $client !== null && old('nom') === '' ? e($client['nom']) : old('nom') ?>"
                       aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"
                       placeholder="Ex. : Diallo">
                <?php if (isset($errors['nom'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['nom']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="prenom">Prénom *</label>
                <input type="text" id="prenom" name="prenom"
                       value="<?= $client !== null && old('prenom') === '' ? e($client['prenom']) : old('prenom') ?>"
                       aria-invalid="<?= isset($errors['prenom']) ? 'true' : 'false' ?>"
                       placeholder="Ex. : Sami">
                <?php if (isset($errors['prenom'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['prenom']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email"
                       value="<?= $client !== null && old('email') === '' ? e($client['email']) : old('email') ?>"
                       aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>"
                       placeholder="nom@exemple.com">
                <p class="help-text">L'adresse doit être unique.</p>
                <?php if (isset($errors['email'])): ?>
                    <p class="error-text" role="alert"><?= e($errors['email']) ?></p>
                <?php endif; ?>
            </div>

            <?php if ($client === null): ?>
                <div class="form-group">
                    <label for="mot_de_passe">Mot de passe *</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe"
                           aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>"
                           placeholder="Au moins 8 caractères">
                    <p class="help-text">Minimum 8 caractères. Le mot de passe est haché côté serveur.</p>
                    <?php if (isset($errors['mot_de_passe'])): ?>
                        <p class="error-text" role="alert"><?= e($errors['mot_de_passe']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <a class="btn btn-ghost" href="<?= $client === null ? '/clients' : '/clients/' . (int) $client['id'] ?>">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
