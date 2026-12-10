<?php
$hasFilters = $q !== '' || $statut !== '' || $from !== '' || $to !== '';
$base = ['q' => $q, 'statut' => $statut, 'from' => $from, 'to' => $to, 'sort' => $sort, 'dir' => $dir];

$sortLink = static function (string $col) use ($sort, $dir, $q, $statut, $from, $to): string {
    $nextDir = ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
    return '/orders?' . http_build_query([
        'sort' => $col, 'dir' => $nextDir, 'q' => $q, 'statut' => $statut, 'from' => $from, 'to' => $to,
    ]);
};
$arrow = static function (string $col) use ($sort, $dir): string {
    if ($sort !== $col) { return ''; }
    return $dir === 'desc' ? ' ▼' : ' ▲';
};
$ariaSort = static function (string $col) use ($sort, $dir): string {
    if ($sort !== $col) { return ''; }
    return $dir === 'desc' ? 'aria-sort="descending"' : 'aria-sort="ascending"';
};
$statusLabel = [
    'draft' => 'Brouillon', 'validated' => 'Validée',
    'delivered' => 'Livrée', 'cancelled' => 'Annulée',
];
?>

<?php if ($orders === []): ?>
    <div class="empty-state" role="status">
        <span class="icon" aria-hidden="true">📦</span>
        <p><?= $hasFilters ? 'Aucune commande ne correspond à ces filtres.' : 'Aucune commande à afficher.' ?></p>
        <p class="muted">Essayez un autre terme ou supprimez les filtres.</p>
        <a class="btn btn-ghost" href="/orders">Réinitialiser les filtres</a>
    </div>
<?php else: ?>
    <p class="muted" role="status"><?= (int) $total ?> commande(s) trouvée(s).</p>
    <div class="card">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th <?= $ariaSort('id') ?>><a href="<?= e($sortLink('id')) ?>">N°<?= $arrow('id') ?></a></th>
                        <th <?= $ariaSort('date') ?>><a href="<?= e($sortLink('date')) ?>">Date<?= $arrow('date') ?></a></th>
                        <?php if (is_gestionnaire()): ?>
                            <th <?= $ariaSort('client') ?>><a href="<?= e($sortLink('client')) ?>">Client<?= $arrow('client') ?></a></th>
                        <?php endif; ?>
                        <th <?= $ariaSort('montant') ?>><a href="<?= e($sortLink('montant')) ?>">Montant<?= $arrow('montant') ?></a></th>
                        <th <?= $ariaSort('statut') ?>><a href="<?= e($sortLink('statut')) ?>">Statut<?= $arrow('statut') ?></a></th>
                        <th>Détail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?= (int) $order['id'] ?></td>
                            <td><?= e($order['date']) ?></td>
                            <?php if (is_gestionnaire()): ?>
                                <td><?= e($order['prenom'] . ' ' . $order['nom']) ?></td>
                            <?php endif; ?>
                            <td><?= e(number_format((float) $order['montant'], 2, ',', ' ')) ?> €</td>
                            <td><span class="badge"><?= e($statusLabel[$order['statut']] ?? $order['statut']) ?></span></td>
                            <td><a href="/orders/<?= (int) $order['id'] ?>">Ouvrir</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php $pageUrl = static fn (int $p): string => '/orders?' . http_build_query([
        'page' => $p, 'sort' => $sort, 'dir' => $dir, 'q' => $q, 'statut' => $statut, 'from' => $from, 'to' => $to,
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
