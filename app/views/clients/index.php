<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/'],
    ['label' => 'Clients'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title">Clients</h1>
        <div class="page-actions">
            <a class="btn btn-primary" href="/clients/create">+ Nouveau client</a>
        </div>
    </div>

    <div class="card">
        <form method="get" action="/clients" class="filter-form" aria-label="Filtrer les clients">
            <label for="q">Recherche
                <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nom, prénom ou e-mail">
            </label>
            <input type="hidden" name="sort" value="<?= e($sort) ?>">
            <input type="hidden" name="dir" value="<?= e($dir) ?>">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <?php if ($q !== ''): ?>
                <a class="btn btn-ghost" href="/clients?sort=<?= e($sort) ?>&dir=<?= e($dir) ?>">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <?php
    $sortLink = static function (string $col) use ($sort, $dir, $q): string {
        $nextDir = ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
        return '/clients?' . http_build_query([
            'sort' => $col,
            'dir'  => $nextDir,
            'q'    => $q,
        ]);
    };
    $arrow = static function (string $col) use ($sort, $dir): string {
        if ($sort !== $col) {
            return '';
        }
        return $dir === 'desc' ? ' ▼' : ' ▲';
    };
    $ariaSort = static function (string $col) use ($sort, $dir): string {
        if ($sort !== $col) {
            return '';
        }
        return $dir === 'desc' ? 'aria-sort="descending"' : 'aria-sort="ascending"';
    };
    ?>

    <div class="card">
        <?php if ($clients === []): ?>
            <div class="empty-state">
                <span class="icon" aria-hidden="true">👤</span>
                <p>Aucun client ne correspond à cette recherche.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th <?= $ariaSort('nom') ?>>
                                <a href="<?= e($sortLink('nom')) ?>">Nom<?= $arrow('nom') ?></a>
                            </th>
                            <th <?= $ariaSort('email') ?>>
                                <a href="<?= e($sortLink('email')) ?>">Email<?= $arrow('email') ?></a>
                            </th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($clients as $client): ?>
                        <tr>
                            <td><?= e($client['prenom'] . ' ' . $client['nom']) ?></td>
                            <td><?= e($client['email']) ?></td>
                            <td class="actions">
                                <a class="btn btn-ghost" href="/clients/<?= (int) $client['id'] ?>">Voir le détail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php $pageUrl = static fn (int $p): string => '/clients?' . http_build_query([
                'page' => $p,
                'sort' => $sort,
                'dir'  => $dir,
                'q'    => $q,
            ]); ?>
            <nav class="pagination" aria-label="Pagination">
                <?php if ($page > 1): ?>
                    <a href="<?= e($pageUrl($page - 1)) ?>" rel="prev">‹ Précédent</a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pages; $p++): ?>
                    <a href="<?= e($pageUrl($p)) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($page < $pages): ?>
                    <a href="<?= e($pageUrl($page + 1)) ?>" rel="next">Suivant ›</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
