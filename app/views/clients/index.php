<?php include __DIR__ . '/../partials/header.php'; ?>
<main>
    <?php $crumbs = [
        ['label' => 'Accueil', 'url' => '/'],
        ['label' => 'Clients'],
    ]; ?>
    <?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

    <h1>Clients</h1>

    <form method="get" action="/clients">
        <label>Rechercher <input type="search" name="q" value="<?= e($q) ?>"></label>
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
        <button type="submit">Filtrer</button>
    </form>

    <?php if ($clients === []): ?>
        <p role="status">Aucun client ne correspond à cette recherche.</p>
    <?php else: ?>
        <?php $sortUrl = static fn (string $col): string => '/clients?' . http_build_query([
            'sort' => $col,
            'q'    => $q,
        ]); ?>
        <table>
            <thead><tr>
                <th <?= $sort === 'id' ? 'aria-sort="ascending"' : '' ?>>
                    <a href="<?= e($sortUrl('id')) ?>">#</a>
                </th>
                <th <?= $sort === 'nom' ? 'aria-sort="ascending"' : '' ?>>
                    <a href="<?= e($sortUrl('nom')) ?>">Nom</a>
                </th>
                <th <?= $sort === 'email' ? 'aria-sort="ascending"' : '' ?>>
                    <a href="<?= e($sortUrl('email')) ?>">Email</a>
                </th>
                <th>Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><?= e($client['id']) ?></td>
                    <td><?= e($client['prenom'] . ' ' . $client['nom']) ?></td>
                    <td><?= e($client['email']) ?></td>
                    <td>
                        <a href="/clients/<?= (int) $client['id'] ?>">Détail</a>
                        <a href="/clients/<?= (int) $client['id'] ?>/edit">Modifier</a>
                        <a href="/clients/<?= (int) $client['id'] ?>/delete">Supprimer</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php $pageUrl = static fn (int $p): string => '/clients?' . http_build_query([
        'page' => $p,
        'sort' => $sort,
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
