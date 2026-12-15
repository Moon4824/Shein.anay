<main>
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= e(t($title ?? 'Comptes et rôles')) ?></h1>
            <p class="muted">Gérez les comptes, les rôles et l’accès à l’application.</p>
        </div>
    </div>

    <div class="card">
        <?php if ($users === []): ?>
            <div class="empty-state" role="status">
                <p>Aucun compte trouvé.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="admin-users-table">
                    <thead>
                        <tr>
                            <th>Compte</th>
                            <th>Rôle actuel</th>
                            <th>Statut</th>
                            <th>Modifier le rôle</th>
                            <th>Accès</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $current = ($_SESSION['user'] ?? null); ?>
                    <?php foreach ($users as $user): ?>
                        <?php
                            $isSelf = $current !== null && (int) $current['id'] === (int) $user['id'];
                            $isActive = (int) $user['estvalid'] === 1;
                            $roleName = (string) $user['role_nom'];
                            $roleClass = match (strtolower($roleName)) {
                                'administrateur' => 'badge-admin',
                                'gestionnaire' => 'badge-manager',
                                default => 'badge-user',
                            };
                        ?>
                        <tr class="<?= $isActive ? '' : 'row-muted' ?>">
                            <td>
                                <div class="account-cell">
                                    <strong><?= e($user['prenom'] . ' ' . $user['nom']) ?></strong>
                                    <?php if ($isSelf): ?>
                                        <span class="badge" style="margin-left:6px;">Vous</span>
                                    <?php endif; ?>
                                    <div class="muted"><?= e($user['email']) ?></div>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?= e($roleClass) ?>"><?= e($roleName) ?></span>
                            </td>
                            <td>
                                <?php if ($isActive): ?>
                                    <span class="badge badge-ok">Actif</span>
                                <?php else: ?>
                                    <span class="badge badge-ko">Désactivé</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" action="/admin/users/<?= (int) $user['id'] ?>/role" class="role-form">
                                    <?= \app\security\Csrf::field() ?>
                                    <?= form_token_field() ?>
                                    <label class="sr-only" for="role-<?= (int) $user['id'] ?>">Rôle pour <?= e($user['prenom'] . ' ' . $user['nom']) ?></label>
                                    <select id="role-<?= (int) $user['id'] ?>" name="role_id" class="role-select">
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?= (int) $role['id'] ?>" <?= (int) $role['id'] === (int) $user['role_id'] ? 'selected' : '' ?>>
                                                <?= e($role['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-ghost btn-sm">Enregistrer</button>
                                </form>
                            </td>
                            <td>
                                <form method="post" action="/admin/users/<?= (int) $user['id'] ?>/toggle" class="inline-form">
                                    <?= \app\security\Csrf::field() ?>
                                    <?= form_token_field() ?>
                                    <?php if ($isActive): ?>
                                        <button type="submit" class="btn btn-danger btn-sm" <?= $isSelf ? 'disabled title="Vous ne pouvez pas désactiver votre propre compte."' : '' ?>>
                                            Désactiver
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-primary btn-sm">Activer</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="muted" style="margin-top:12px;">Le rôle détermine les accès : Utilisateur (achat), Gestionnaire (produits/commandes), Administrateur (gestion complète).</p>
        <?php endif; ?>
    </div>
</main>
