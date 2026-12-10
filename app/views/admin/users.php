<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
    ['label' => 'Administration'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title"><?= e($title ?? 'Comptes et rôles') ?></h1>
    </div>

    <div class="card" style="max-width: 760px;">
        <div class="alert alert-info">
            Espace réservé aux administrateurs.
        </div>
        <p>La gestion détaillée des comptes et des rôles sera ajoutée avec les fonctionnalités produits et commandes.</p>
        <p>
            <a class="btn btn-ghost" href="/">Retour à l'accueil</a>
        </p>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
