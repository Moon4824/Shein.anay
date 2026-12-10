<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
    ['label' => 'Accès refusé'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="card" style="max-width: 720px; margin: 24px auto; text-align: center; padding: 40px 24px;">
        <p style="font-size: 3rem; margin-bottom: 8px; color: var(--bleu);"><?= icon('lock') ?></p>
        <h1 class="page-title" style="border-left: 0; padding-left: 0; text-align: center;">403 — Accès refusé</h1>
        <p class="muted">Votre rôle ne vous autorise pas à accéder à cette page ou à effectuer cette action.</p>
        <div style="margin-top: 20px;">
            <a class="btn btn-primary" href="/">Retour à l'accueil</a>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
