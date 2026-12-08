<?php include __DIR__ . '/partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil'],
]; ?>
<?php include __DIR__ . '/partials/breadcrumb.php'; ?>

<main>
    <h1 class="page-title">Bienvenue sur Shein.anay</h1>

    <div class="card">
        <p>Application de vente en ligne réalisée avec <strong>FlightPHP</strong> et <strong>SQLite</strong>.</p>
        <p class="muted">Gérez les clients, consultez leurs commandes et suivez l'activité depuis une interface simple.</p>
        <div class="toolbar" style="margin-top: 16px;">
            <a class="btn btn-primary" href="/clients">Voir les clients</a>
            <a class="btn btn-secondary" href="/clients/create">+ Nouveau client</a>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi">
            <div class="label">Module</div>
            <div class="value" style="font-size:1.3rem;">Clients</div>
            <div class="trend">CRUD complet disponible</div>
        </div>
        <div class="kpi">
            <div class="label">Base de données</div>
            <div class="value" style="font-size:1.3rem;">SQLite</div>
            <div class="trend">Connexion PDO</div>
        </div>
        <div class="kpi">
            <div class="label">Framework</div>
            <div class="value" style="font-size:1.3rem;">FlightPHP</div>
            <div class="trend">Architecture MVC</div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
