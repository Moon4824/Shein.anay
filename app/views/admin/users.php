<?php include __DIR__ . '/../partials/header.php'; ?>
<main>
    <?php $crumbs = [
        ['label' => 'Accueil', 'url' => '/'],
        ['label' => 'Comptes et rôles'],
    ]; ?>
    <?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

    <h1><?= e($title) ?></h1>
    <p role="status">Espace réservé aux administrateurs.</p>
    <p>La gestion détaillée des comptes et des rôles sera ajoutée avec les fonctionnalités produits et commandes.</p>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
