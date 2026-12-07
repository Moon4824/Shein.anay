<?php include __DIR__ . '/../partials/header.php'; ?>
<main>
    <h1>Clients</h1>

    <form method="get" action="/clients">
        <label>Rechercher <input type="search" name="q" value="<?= e($q) ?>"></label>
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
        <button type="submit">Filtrer</button>
    </form>

    <?php if ($clients === []): ?>
        <p role="status">Aucun client ne correspond à cette recherche.</p>
    <?php else: ?>
        <table>
            <thead><tr>
                <th><a href="/clients?sort=nom&amp;q=<?= urlencode($q) ?>">Nom</a></th>
                <th>Email</th>
                <th>Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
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

    <nav aria-label="Pagination">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
            <a href="/clients?page=<?= $p ?>&amp;sort=<?= e($sort) ?>&amp;q=<?= urlencode($q) ?>"
               <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
        <?php endfor; ?>
    </nav>
</main>
<?php include __DIR__ . '/../partials/footer.php'; ?>
