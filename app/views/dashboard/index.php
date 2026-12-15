<main>
    <div class="page-header">
        <h1 class="page-title"><?= e(t('Tableau de bord')) ?></h1>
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

    <?php if (($_SESSION['user']['notifications'] ?? 1) !== 0): ?>
    <div class="card">
        <h2 class="section-title">Alertes</h2>
        <div class="alerts-grid">
            <div class="alert-panel <?= $lowStockCount > 0 ? 'alert-panel-warning' : 'alert-panel-ok' ?>">
                <div class="alert-panel-header">
                    <span class="alert-panel-icon"><?= icon('warning', 'icon') ?></span>
                    <div>
                        <h3 class="alert-panel-title">Stock bas</h3>
                        <p class="muted">Produits dont le stock est inférieur ou égal au seuil d'alerte.</p>
                    </div>
                </div>
                <?php if ($lowStockCount === 0): ?>
                    <p class="alert-empty">Aucun produit en stock bas.</p>
                <?php else: ?>
                    <p class="alert-count"><strong><?= (int) $lowStockCount ?></strong> produit(s) concerné(s).</p>
                    <ul class="alert-list">
                        <?php foreach ($lowStock as $p): ?>
                            <li>
                                <a href="/products/<?= (int) $p['id'] ?>"><?= e($p['nom']) ?></a>
                                <span class="muted">(stock <?= (int) $p['stock'] ?> / seuil <?= (int) $p['seuil_alerte'] ?>)</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="alert-actions"><a class="btn btn-ghost" href="/products?stock=low">Voir la liste filtrée</a></p>
                <?php endif; ?>
            </div>

            <div class="alert-panel <?= $lateOrdersCount > 0 ? 'alert-panel-danger' : 'alert-panel-ok' ?>">
                <div class="alert-panel-header">
                    <span class="alert-panel-icon"><?= icon('clock', 'icon') ?></span>
                    <div>
                        <h3 class="alert-panel-title">Commandes en retard</h3>
                        <p class="muted">Commandes non livrées/annulées (brouillon ou validée) datant de plus de 3 jours.</p>
                    </div>
                </div>
                <?php if ($lateOrdersCount === 0): ?>
                    <p class="alert-empty">Aucune commande en retard.</p>
                <?php else: ?>
                    <p class="alert-count"><strong><?= (int) $lateOrdersCount ?></strong> commande(s) en retard.</p>
                    <ul class="alert-list">
                        <?php foreach ($lateOrders as $o): ?>
                            <li>
                                <a href="/orders/<?= (int) $o['id'] ?>">Commande #<?= (int) $o['id'] ?></a>
                                <span class="muted">(<?= e($o['prenom'] . ' ' . $o['nom']) ?>, <?= e(substr((string) $o['date'], 0, 10)) ?>, <?= e((string) $o['statut']) ?>)</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="alert-actions"><a class="btn btn-ghost" href="/orders?statut=validated">Voir commandes validées</a> <a class="btn btn-ghost" href="/orders?statut=draft">Voir brouillons</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-label">Commandes du jour</span>
            <strong class="stat-value"><?= (int) $today ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Chiffre d'affaires</span>
            <strong class="stat-value"><?= e(number_format($ca, 2, ',', ' ')) ?> Ar</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Commandes en attente</span>
            <strong class="stat-value"><?= (int) $pending ?></strong>
            <span class="stat-hint">brouillons et validées</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Panier moyen</span>
            <strong class="stat-value"><?= e(number_format($avg, 2, ',', ' ')) ?> Ar</strong>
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
                                <td><?= e(number_format($evolution['values'][$i], 2, ',', ' ')) ?> Ar</td>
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
                                <td><?= e(number_format((float) $order['montant'], 2, ',', ' ')) ?> Ar</td>
                                <td><span class="badge"><?= e(order_status_label((string) $order['statut'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
