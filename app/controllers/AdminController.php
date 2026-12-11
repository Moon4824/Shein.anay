<?php

namespace app\controllers;

use app\models\AuthModel;
use app\models\UserModel;
use Flight;

class AdminController
{
    /** GET /admin/users — gestion des comptes et rôles. */
    public function index(): void
    {
        render('admin/users', [
            'title' => 'Comptes et rôles',
            'users' => UserModel::allWithRoles(),
            'roles' => UserModel::roles(),
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Administration'],
                ['label' => 'Comptes et rôles'],
            ],
        ]);
    }

    /** POST /admin/users/@id/role */
    public function updateRole(int $id): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Action déjà effectuée ou formulaire invalide.');
            Flight::redirect('/admin/users');
            return;
        }

        $user = $id > 0 ? UserModel::findWithRole($id) : null;
        if ($user === null) {
            set_flash('error', 'Compte introuvable.');
            Flight::redirect('/admin/users');
            return;
        }

        $roleId = (int) ($_POST['role_id'] ?? 0);
        $roles = UserModel::roles();
        $roleIds = array_map(static fn ($r) => (int) $r['id'], $roles);
        $roleNames = array_column($roles, 'nom', 'id');
        if (!in_array($roleId, $roleIds, true)) {
            set_flash('error', 'Rôle invalide.');
            Flight::redirect('/admin/users');
            return;
        }

        $current = ($_SESSION['user'] ?? null);
        $isSelf = $current !== null && (int) $current['id'] === $id;
        $adminRoleId = AuthModel::roleIdByName('Administrateur');

        if ($isSelf && $roleId !== $adminRoleId) {
            set_flash('error', 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
            Flight::redirect('/admin/users');
            return;
        }

        UserModel::updateRole($id, $roleId);
        audit_log('role_changed', null, 'user', $id, [
            'compte'       => audit_mask_email((string) $user['email']),
            'ancien_role'  => (string) $user['role_nom'],
            'nouveau_role' => (string) ($roleNames[$roleId] ?? $roleId),
        ]);

        // Si l'admin modifie son propre rôle (cas non autorisé ci-dessus) ou autre, on garde session cohérente.
        if ($isSelf) {
            $fresh = AuthModel::findActiveById($id);
            if ($fresh !== null) {
                $_SESSION['user'] = [
                    'id'     => (int) $fresh['id'],
                    'nom'    => $fresh['nom'],
                    'prenom' => $fresh['prenom'],
                    'email'  => $fresh['email'],
                    'role'   => $fresh['role'],
                ];
            }
        }

        set_flash('success', 'Rôle mis à jour.');
        Flight::redirect('/admin/users');
    }

    /** POST /admin/users/@id/toggle */
    public function toggleActive(int $id): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Action déjà effectuée ou formulaire invalide.');
            Flight::redirect('/admin/users');
            return;
        }

        $user = $id > 0 ? UserModel::findWithRole($id) : null;
        if ($user === null) {
            set_flash('error', 'Compte introuvable.');
            Flight::redirect('/admin/users');
            return;
        }

        $current = ($_SESSION['user'] ?? null);
        $isSelf = $current !== null && (int) $current['id'] === $id;
        if ($isSelf) {
            set_flash('error', 'Vous ne pouvez pas désactiver votre propre compte.');
            Flight::redirect('/admin/users');
            return;
        }

        $makeActive = ((int) $user['estvalid'] === 0);
        UserModel::setActive($id, $makeActive);
        audit_log('account_toggled', null, 'user', $id, [
            'compte' => audit_mask_email((string) $user['email']),
            'actif'  => $makeActive ? 'oui' : 'non',
        ]);
        set_flash('success', $makeActive ? 'Compte activé.' : 'Compte désactivé.');
        Flight::redirect('/admin/users');
    }
}
