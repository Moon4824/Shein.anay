<main>
    <div class="page-header">
        <h1 class="page-title"><?= e(t('Catégories')) ?></h1>
        <div class="page-actions">
            <a class="btn btn-primary" href="/categories/create">+ Nouvelle catégorie</a>
        </div>
    </div>

    <div class="card">
        <?php if ($categories === []): ?>
            <div class="empty-state" role="status">
                <p>Aucune catégorie.</p>
                <p class="muted">Créez une catégorie pour classer les produits.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?= e($category['nom']) ?></td>
                                <td class="actions">
                                    <a class="btn btn-ghost" href="/categories/<?= (int) $category['id'] ?>/edit">Modifier</a>
                                    <a class="btn btn-danger" href="/categories/<?= (int) $category['id'] ?>/delete">Supprimer</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
