<?php

namespace app\models;

use Flight;

/**
 * Journal des actions sensibles (étape 3, partie 1).
 * Les données enregistrées sont volontairement pauvres : une action, un
 * utilisateur, une cible et un court contexte. Jamais de mot de passe ni de
 * jeton (le filtrage est fait par le helper audit_log()).
 */
class AuditLogModel
{
    /** Libellés des actions journalisées : sert au filtre et à l'affichage. */
    public const ACTIONS = [
        'login_failed'             => 'Connexion échouée',
        'login_success'            => 'Connexion réussie',
        'password_reset_requested' => 'Demande de réinitialisation du mot de passe',
        'password_reset_completed' => 'Mot de passe réinitialisé',
        'email_verification_sent'  => 'Lien de vérification envoyé',
        'email_verified'           => 'Adresse e-mail vérifiée',
        'email_change_requested'   => 'Changement d’adresse demandé',
        'role_changed'             => 'Changement de rôle',
        'account_toggled'      => 'Activation / désactivation de compte',
        'product_soft_deleted' => 'Produit mis à la corbeille',
        'product_restored'     => 'Produit restauré',
        'product_deleted'      => 'Produit supprimé définitivement',
        'order_soft_deleted'   => 'Commande mise à la corbeille',
        'order_restored'       => 'Commande restaurée',
        'order_deleted'        => 'Commande supprimée définitivement',
    ];

    public static function perPage(): int
    {
        return 20;
    }

    public static function label(string $action): string
    {
        return self::ACTIONS[$action] ?? $action;
    }

    /** Écrit une ligne du journal (toutes les colonnes sont préparées). */
    public static function record(array $entry): void
    {
        Flight::db()->runQuery(
            'INSERT INTO audit_log
                (user_id, action, target_type, target_id, details, ip, user_agent)
             VALUES
                (:user_id, :action, :target_type, :target_id, :details, :ip, :user_agent)',
            [
                'user_id'    => $entry['user_id'] ?? null,
                'action'     => (string) ($entry['action'] ?? ''),
                'target_type'=> $entry['target_type'] ?? null,
                'target_id'  => $entry['target_id'] ?? null,
                'details'    => $entry['details'] ?? null,
                'ip'         => $entry['ip'] ?? null,
                'user_agent' => $entry['user_agent'] ?? null,
            ]
        );
    }

    /** Actions disponibles pour le filtre (catalogue + actions déjà en base). */
    public static function actions(): array
    {
        $actions = self::ACTIONS;
        foreach (Flight::db()->fetchAll('SELECT DISTINCT action FROM audit_log ORDER BY action') as $row) {
            $action = (string) $row['action'];
            if (!isset($actions[$action])) {
                $actions[$action] = $action;
            }
        }
        return $actions;
    }

    /** Comptes proposés dans le filtre « utilisateur ». */
    public static function users(): array
    {
        return Flight::db()->fetchAll(
            'SELECT id, nom, prenom, email FROM user ORDER BY nom ASC, prenom ASC'
        );
    }

    public static function count(string $action, int $userId, string $from, string $to): int
    {
        [$where, $params] = self::filters($action, $userId, $from, $to);

        return (int) Flight::db()->fetchField(
            "SELECT COUNT(*) FROM audit_log a $where",
            $params
        );
    }

    /** Page de journal, du plus récent au plus ancien, avec nom de l'auteur. */
    public static function paginate(
        int $page,
        string $action,
        int $userId,
        string $from,
        string $to
    ): array {
        [$where, $params] = self::filters($action, $userId, $from, $to);
        $params['limit']  = self::perPage();
        $params['offset'] = max(0, ($page - 1) * self::perPage());

        return Flight::db()->fetchAll(
            "SELECT a.id, a.user_id, a.action, a.target_type, a.target_id,
                    a.details, a.ip, a.user_agent, a.created_at,
                    u.prenom, u.nom AS user_nom, u.email
             FROM audit_log a
             LEFT JOIN user u ON u.id = a.user_id
             $where
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT :limit OFFSET :offset",
            $params
        );
    }

    /** WHERE commun à la liste et au COUNT : tout est préparé. */
    private static function filters(string $action, int $userId, string $from, string $to): array
    {
        $where  = 'WHERE 1 = 1';
        $params = [];

        if ($action !== '' && isset(self::ACTIONS[$action])) {
            $where .= ' AND a.action = :action';
            $params['action'] = $action;
        }
        if ($userId > 0) {
            $where .= ' AND a.user_id = :user_id';
            $params['user_id'] = $userId;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1) {
            $where .= ' AND date(a.created_at) >= :from';
            $params['from'] = $from;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $where .= ' AND date(a.created_at) <= :to';
            $params['to'] = $to;
        }

        return [$where, $params];
    }
}
