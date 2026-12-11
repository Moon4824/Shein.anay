<main>
    <div class="page-header">
        <h1 class="page-title">Tableau de bord</h1>
    </div>

    <div class="card">
        <form method="get" action="/dashboard" class="filter-form" aria-label="Choisir la période">
            <label>Du <input type="date" name="from" value="<?= e($from) ?>"></label>
            <label>Au <input type="date" name="to" value="<?= e($to) ?>"></label>
            <button type="submit" class="btn btn-primary">Appliquer</button>
            <a class="btn btn-ghost" href="/dashboard">Mois courant</a>
        </form>
        <p class="muted">Période du <?= e($from) ?> au <?= e($to) ?>. Totaux calculés sur les mêmes commandes que la liste.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-label">Commandes du jour</span>
            <strong class="stat-value"><?= (int) $today ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Chiffre d'affaires</span>
            <strong class="stat-value"><?= e(number_format($ca, 2, ',', ' ')) ?> €</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Commandes en attente</span>
            <strong class="stat-value"><?= (int) $pending ?></strong>
            <span class="stat-hint">brouillons et validées</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Panier moyen</span>
            <strong class="stat-value"><?= e(number_format($avg, 2, ',', ' ')) ?> €</strong>
        </div>
    </div>

    <div class="card chart-card">
        <h2>Évolution du chiffre d'affaires</h2>
        <div class="chart-wrap">
            <canvas id="ca-chart" role="img"
                    aria-label="Courbe du chiffre d'affaires par <?= $evolution['group'] === 'month' ? 'mois' : 'jour' ?> sur la période choisie"></canvas>
        </div>

        <script type="application/json" id="dashboard-chart-data"><?=
            json_encode($evolution, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)
        ?></script>
        <script src="/js/vendor/chart.umd.min.js" nonce="<?= e(Flight::get('csp_nonce')) ?>"></script>
        <script src="/js/dashboard.js" nonce="<?= e(Flight::get('csp_nonce')) ?>" defer></script>

        <details class="chart-fallback">
            <summary>Voir les valeurs (tableau accessible)</summary>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Période</th><th>Chiffre d'affaires</th></tr></thead>
                    <tbody>
                        <?php foreach ($evolution['labels'] as $i => $label): ?>
                            <tr>
                                <td><?= e($label) ?></td>
                                <td><?= e(number_format($evolution['values'][$i], 2, ',', ' ')) ?> €</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    </div>

    <div class="card">
        <h2>Détail des commandes de la période</h2>
        <?php if ($orders === []): ?>
            <div class="empty-state" role="status"><p>Aucune commande sur cette période.</p></div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>N°</th><th>Date</th><th>Client</th><th>Montant</th><th>Statut</th></tr></thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><a href="/orders/<?= (int) $order['id'] ?>">#<?= (int) $order['id'] ?></a></td>
                                <td><?= e($order['date']) ?></td>
                                <td><?= e($order['prenom'] . ' ' . $order['nom']) ?></td>
                                <td><?= e(number_format((float) $order['montant'], 2, ',', ' ')) ?> €</td>
                                <td><span class="badge"><?= e(order_status_label((string) $order['statut'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
