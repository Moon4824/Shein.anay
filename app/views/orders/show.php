<main>
    <div class="page-header">
        <h1 class="page-title">Commande #<?= (int) $order['id'] ?></h1>
        <div class="page-actions">
            <?php if ($canModify): ?>
                <a class="btn btn-ghost" href="/orders/<?= (int) $order['id'] ?>/edit">Modifier les lignes</a>
            <?php endif; ?>
            <?php if ($canManage || (int) $order['client_id'] === (int) ($_SESSION['user']['id'] ?? 0)): ?>
                <a class="btn btn-danger" href="/orders/<?= (int) $order['id'] ?>/delete">Supprimer</a>
            <?php endif; ?>
            <a class="btn btn-ghost" href="/orders">← Retour aux commandes</a>
        </div>
    </div>

    <div class="detail-grid">
        <div class="card">
            <h2>Lignes</h2>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Total ligne</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lines as $line): ?>
                            <tr>
                                <td><?= e($line['nom']) ?></td>
                                <td><?= (int) $line['qte'] ?></td>
                                <td><?= e(number_format((float) $line['prix'], 2, ',', ' ')) ?> Ar</td>
                                <td><?= e(number_format((float) $line['total_ligne'], 2, ',', ' ')) ?> Ar</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="cart-total">Total calculé : <strong><?= e(number_format($total, 2, ',', ' ')) ?> Ar</strong></p>
        </div>

        <div class="card">
            <h2>Récapitulatif</h2>
            <dl>
                <div><dt>Date</dt><dd><?= e($order['date']) ?></dd></div>
                <div>
                    <dt>Client</dt>
                    <dd>
                        <?php if ($canManage): ?>
                            <a href="/clients/<?= (int) $order['client_id'] ?>"><?= e($order['prenom'] . ' ' . $order['nom']) ?></a>
                        <?php else: ?>
                            <?= e($order['prenom'] . ' ' . $order['nom']) ?>
                        <?php endif; ?>
                    </dd>
                </div>
                <div><dt>Statut courant</dt><dd><span class="badge"><?= e((string) ($order['statut_libelle'] ?? order_status_label((string) $order['statut']))) ?></span></dd></div>
                <div><dt>Total</dt><dd><strong><?= e(number_format($total, 2, ',', ' ')) ?> Ar</strong></dd></div>
            </dl>

            <?php $next = match ($order['statut']) {
                'draft'     => ['validated', 'cancelled'],
                'validated' => ['delivered', 'cancelled'],
                default     => [],
            }; ?>

            <?php if ($canManage && $next !== []): ?>
                <form method="post" action="/orders/<?= (int) $order['id'] ?>/status" class="stack-form">
                    <?= \app\security\Csrf::field() ?>
                    <?= form_token_field() ?>
                    <label>Nouveau statut
                        <select name="status" required>
                            <?php foreach ($next as $value): ?>
                                <option value="<?= e($value) ?>"><?= e(order_status_label($value)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Commentaire <input type="text" name="commentaire"></label>
                    <button type="submit" class="btn btn-primary">Changer le statut</button>
                </form>
            <?php endif; ?>

            <?php if ($canModify): ?>
                <form method="post" action="/orders/<?= (int) $order['id'] ?>/cancel" class="stack-form">
                    <?= \app\security\Csrf::field() ?>
                    <?= form_token_field() ?>
                    <label>Commentaire <input type="text" name="commentaire" value="Commande annulée."></label>
                    <button type="submit" class="btn btn-danger">Annuler la commande</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h2>Historique des changements de statut</h2>
        <?php if ($history === []): ?>
            <div class="empty-state" role="status"><p>Aucun changement de statut enregistré.</p></div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Date</th><th>Ancien statut</th><th>Nouveau statut</th><th>Par</th></tr></thead>
                    <tbody>
                        <?php foreach ($history as $entry): ?>
                            <tr>
                                <td><?= e($entry['date']) ?></td>
                                <td><span class="badge"><?= e((string) ($entry['ancien_libelle'] ?? order_status_label((string) $entry['ancien_statut']))) ?></span></td>
                                <td><span class="badge"><?= e((string) ($entry['nouveau_libelle'] ?? order_status_label((string) $entry['nouveau_statut']))) ?></span></td>
                                <td><?= e($entry['prenom'] . ' ' . $entry['nom']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
