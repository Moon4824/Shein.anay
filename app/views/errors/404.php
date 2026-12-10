<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
    ['label' => 'Page introuvable'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="card" style="max-width: 720px; margin: 24px auto; text-align: center; padding: 40px 24px;">
        <p style="font-size: 3rem; margin-bottom: 8px; color: var(--bleu);"><?= icon('search') ?></p>
        <h1 class="page-title" style="border-left: 0; padding-left: 0; text-align: center;">404 — Page introuvable</h1>
        <p class="muted">Cette adresse ou cet identifiant n'existe pas, ou la ressource a été déplacée.</p>
        <div style="margin-top: 20px;">
            <a class="btn btn-primary" href="/">Retour à l'accueil</a>
            <a class="btn btn-ghost" href="/clients">Voir les clients</a>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
