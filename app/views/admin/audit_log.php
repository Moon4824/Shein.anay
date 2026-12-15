<main>
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= e(t($title ?? 'Journal des actions sensibles')) ?></h1>
            <p class="muted"><?= (int) $total ?> entrée(s) — du plus récent au plus ancien.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-ghost" href="/admin/users">Comptes et rôles</a>
        </div>
    </div>

    <div class="card">
        <form method="get" action="/admin/journal" class="filter-form" aria-label="Filtrer le journal">
            <label for="audit-action">Action
                <select id="audit-action" name="action">
                    <option value="">Toutes les actions</option>
                    <?php foreach ($actions as $code => $label): ?>
                        <option value="<?= e($code) ?>"<?= $code === $action ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label for="audit-user">Utilisateur
                <select id="audit-user" name="user_id">
                    <option value="0">Tous les utilisateurs</option>
                    <?php foreach ($users as $account): ?>
                        <option value="<?= (int) $account['id'] ?>"<?= (int) $account['id'] === $userId ? ' selected' : '' ?>>
                            <?= e($account['prenom'] . ' ' . $account['nom']) ?> — <?= e($account['email']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label for="audit-from">Du
                <input type="date" id="audit-from" name="from" value="<?= e($from) ?>">
            </label>
            <label for="audit-to">Au
                <input type="date" id="audit-to" name="to" value="<?= e($to) ?>">
            </label>
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a class="btn btn-ghost" href="/admin/journal">Réinitialiser</a>
        </form>
    </div>

    <div class="card">
        <?php if ($logs === []): ?>
            <div class="empty-state" role="status">
                <p>Aucune action trouvée dans le journal.</p>
                <p class="muted">Essayez d'élargir les filtres (dates, utilisateur, action).</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="admin-users-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Utilisateur</th>
                            <th>Action</th>
                            <th>Cible</th>
                            <th>Détails</th>
                            <th>Contexte</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($logs as $log): ?>
                        <?php
                            $code = (string) $log['action'];
                            $badge = match (true) {
                                str_contains($code, 'failed')  => 'badge-ko',
                                str_contains($code, 'deleted') => 'badge-ko',
                                str_contains($code, 'success') || str_contains($code, 'restored') => 'badge-ok',
                                default => 'badge-user',
                            };
                            $details = json_decode((string) $log['details'], true);
                            $details = is_array($details) ? $details : [];
                            $pairs = [];
                            foreach ($details as $key => $value) {
                                $pairs[] = e($key) . ' : ' . e($value);
                            }
                            $target = $log['target_type'] !== null && $log['target_id'] !== null
                                ? e($log['target_type']) . ' #' . (int) $log['target_id']
                                : '—';
                        ?>
                        <tr>
                            <td class="muted"><?= e(date('d/m/Y H:i', (int) strtotime((string) $log['created_at']))) ?></td>
                            <td>
                                <?php if ((int) $log['user_id'] > 0): ?>
                                    <strong><?= e($log['prenom'] . ' ' . $log['user_nom']) ?></strong>
                                    <div class="muted"><?= e($log['email']) ?></div>
                                <?php else: ?>
                                    <span class="muted">Visiteur / inconnu</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= e($badge) ?>"><?= e(\app\models\AuditLogModel::label($code)) ?></span></td>
                            <td><?= $target ?></td>
                            <td class="muted"><?= $pairs === [] ? '—' : implode('<br>', $pairs) ?></td>
                            <td class="muted">
                                <?= e($log['ip'] ?? '') ?>
                                <?php if (!empty($log['user_agent'])): ?>
                                    <div title="<?= e($log['user_agent']) ?>"><?= e(mb_substr((string) $log['user_agent'], 0, 40)) ?></div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php $pageUrl = static fn (int $p): string => '/admin/journal?' . http_build_query([
                'page'    => $p,
                'action'  => $action,
                'user_id' => $userId,
                'from'    => $from,
                'to'      => $to,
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
