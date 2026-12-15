<main>
    <div class="page-header">
        <h1 class="page-title">Corbeille des commandes</h1>
        <div class="page-actions"><a class="btn btn-ghost" href="/orders">← Retour aux commandes</a></div>
    </div>

    <div class="card">
        <p class="help-text" role="note">
            <?= icon('lock') ?>
            La corbeille n'est pas vidée automatiquement. La suppression définitive est réservée à l'administrateur et irréversible.
        </p>
    </div>

    <?php if ($orders === []): ?>
        <div class="empty-state" role="status">
            <span class="icon" aria-hidden="true">🗑</span>
            <p>La corbeille est vide.</p>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>N°</th><th>Client</th><th>Montant</th><th>Statut</th><th>Supprimée le</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?= (int) $order['id'] ?></td>
                                <td><?= e($order['prenom'] . ' ' . $order['nom']) ?></td>
                                <td><?= e(number_format((float) $order['montant'], 2, ',', ' ')) ?> Ar</td>
                                <td><span class="badge"><?= e($order['statut']) ?></span></td>
                                <td><?= e($order['deleted_at']) ?></td>
                                <td>
                                    <form method="post" action="/orders/<?= (int) $order['id'] ?>/restore" class="inline-form">
                                        <?= \app\security\Csrf::field() ?>
                                        <?= form_token_field() ?>
                                        <button type="submit" class="btn btn-ghost">Restaurer</button>
                                    </form>
                                    <?php if (is_admin()): ?>
                                        <a class="btn btn-danger" href="/orders/<?= (int) $order['id'] ?>/delete-permanent">Supprimer définitivement</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</main>
