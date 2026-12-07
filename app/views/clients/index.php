<?php include __DIR__ . '/../partials/header.php'; ?>
<main>
    <?php $crumbs = [
        ['label' => 'Accueil', 'url' => '/'],
        ['label' => 'Clients'],
    ]; ?>
    <?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

    <h1>Clients</h1>

    <p>
        <a class="button" href="/clients/create">Nouveau client</a>
    </p>

    <form method="get" action="/clients">
        <label>Rechercher <input type="search" name="q" value="<?= e($q) ?>"></label>
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
        <input type="hidden" name="dir" value="<?= e($dir) ?>">
        <button type="submit">Filtrer</button>
    </form>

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

    <?php if ($clients === []): ?>
        <p role="status">Aucun client ne correspond à cette recherche.</p>
    <?php else: ?>
        <table>
            <thead><tr>
                <th <?= $ariaSort('nom') ?>>
                    <a href="<?= e($sortLink('nom')) ?>">Nom<?= $arrow('nom') ?></a>
                </th>
                <th <?= $ariaSort('email') ?>>
                    <a href="<?= e($sortLink('email')) ?>">Email<?= $arrow('email') ?></a>
                </th>
                <th>Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><?= e($client['prenom'] . ' ' . $client['nom']) ?></td>
                    <td><?= e($client['email']) ?></td>
                    <td>
                        <a href="/clients/<?= (int) $client['id'] ?>">Détail</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php $pageUrl = static fn (int $p): string => '/clients?' . http_build_query([
        'page' => $p,
        'sort' => $sort,
        'dir'  => $dir,
        'q'    => $q,
    ]); ?>
    <nav aria-label="Pagination">
        <?php if ($page > 1): ?>
            <a href="<?= e($pageUrl($page - 1)) ?>" rel="prev">Précédent</a>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $pages; $p++): ?>
            <a href="<?= e($pageUrl($p)) ?>"
               <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
            <a href="<?= e($pageUrl($page + 1)) ?>" rel="next">Suivant</a>
        <?php endif; ?>
    </nav>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
