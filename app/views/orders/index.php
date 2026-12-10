<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
    ['label' => 'Commandes'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title">Commandes</h1>
        <div class="page-actions">
            <?php if (is_utilisateur() && !is_gestionnaire()): ?>
                <a class="btn btn-primary" href="/orders/create">Nouvelle commande</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <form method="get" action="/orders" class="filter-form" id="order-filters"
              aria-label="Filtrer les commandes" data-ajax-list="#order-results" data-api="/api/orders">
            <label for="q">Recherche
                <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Client ou n° de commande">
            </label>
            <label for="statut">Statut
                <select id="statut" name="statut">
                    <option value="">Tous les statuts</option>
                    <?php foreach (['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'] as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $statut === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label for="from">Du
                <input type="date" id="from" name="from" value="<?= e($from) ?>">
            </label>
            <label for="to">Au
                <input type="date" id="to" name="to" value="<?= e($to) ?>">
            </label>
            <label for="sort">Trier par
                <select id="sort" name="sort">
                    <?php foreach (['date' => 'Date', 'id' => 'Numéro', 'montant' => 'Montant', 'client' => 'Client', 'statut' => 'Statut'] as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $sort === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label for="dir">Ordre
                <select id="dir" name="dir">
                    <option value="desc"<?= $dir === 'desc' ? ' selected' : '' ?>>Décroissant</option>
                    <option value="asc"<?= $dir === 'asc' ? ' selected' : '' ?>>Croissant</option>
                </select>
            </label>
            <input type="hidden" name="page" value="<?= (int) $page ?>">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a class="btn btn-ghost" href="/orders">Réinitialiser</a>
            <p class="help-text list-loading" id="order-loading" aria-live="polite"></p>
        </form>
    </div>

    <div id="order-results" data-list-container>
        <?php include __DIR__ . '/list.php'; ?>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
