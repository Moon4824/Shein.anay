<?php

namespace app\models;

use Flight;

class UserModel
{
    /** Colonnes autorisées pour ORDER BY (jamais une colonne venue de l'URL). */
    private const SORTABLE = [
        'id'         => 'id',
        'nom'        => 'nom',
        'prenom'     => 'prenom',
        'email'      => 'email',
        'date_ajout' => 'date_ajout',
    ];

    public static function perPage(): int
    {
        return 10;
    }

    /** Ramène un tri demandé à une colonne autorisée (défaut : nom). */
    public static function normalizeSort(string $sort): string
    {
        return isset(self::SORTABLE[$sort]) ? $sort : 'nom';
    }

    /** Ramène un sens de tri demandé à asc ou desc (défaut : asc). */
    public static function normalizeDir(string $dir): string
    {
        return strtolower($dir) === 'desc' ? 'desc' : 'asc';
    }

    /** Retourne seulement les lignes de la page demandée (clients = rôle Utilisateur). */
    public static function paginate(int $page, string $sort, string $q, string $dir = 'asc'): array
    {
        $orderBy   = self::SORTABLE[self::normalizeSort($sort)] ?? 'nom';
        $direction = self::normalizeDir($dir) === 'desc' ? 'DESC' : 'ASC';
        $offset    = ($page - 1) * self::perPage();
        $where     = "WHERE u.estvalid = 1 AND r.nom = 'Utilisateur'";
        $params    = [];

        if ($q !== '') {
            $where .= ' AND (u.nom LIKE :q OR u.prenom LIKE :q OR u.email LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }

        $sql = "SELECT u.id, u.nom, u.prenom, u.email, u.role_id, u.estvalid, u.date_ajout
                FROM user u
                JOIN role r ON r.id = u.role_id
                $where
                ORDER BY u.$orderBy $direction
                LIMIT :limit OFFSET :offset";
        $params['limit']  = self::perPage();
        $params['offset'] = $offset;

        return Flight::db()->fetchAll($sql, $params);
    }

    /** Nombre total de lignes correspondant au filtre (pour le nombre de pages). */
    public static function count(string $q): int
    {
        $where  = "WHERE u.estvalid = 1 AND r.nom = 'Utilisateur'";
        $params = [];
        if ($q !== '') {
            $where .= ' AND (u.nom LIKE :q OR u.prenom LIKE :q OR u.email LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }

        return (int) Flight::db()->fetchField(
            "SELECT COUNT(*) FROM user u JOIN role r ON r.id = u.role_id $where",
            $params
        );
    }

    /** Une seule ligne, ou null si l'identifiant n'existe pas. */
    public static function find(int $id): ?array
    {
        $row = Flight::db()->fetchRow(
            'SELECT id, nom, prenom, email, role_id, estvalid, date_ajout FROM user WHERE id = :id AND estvalid = 1',
            ['id' => $id]
        );
        return count($row) > 0 ? $row->getData() : null;
    }

    /** Les commandes du client en UNE requête (avec la fiche = 2 requêtes, pas de N+1). */
    public static function ordersOf(int $clientId): array
    {
        return Flight::db()->fetchAll(
            'SELECT id, montant, "date" FROM "order" WHERE client_id = :id ORDER BY "date" DESC',
            ['id' => $clientId]
        );
    }

    public static function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM user WHERE email = :email';
        $params = ['email' => $email];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $excludeId;
        }
        return (int) Flight::db()->fetchField($sql, $params) > 0;
    }

    /** $data contient deja le mot de passe HACHE et le role_id. */
    public static function create(array $data): int
    {
        Flight::db()->runQuery(
            'INSERT INTO user (nom, prenom, email, email_verified_at, mot_de_passe, role_id, estvalid)
             VALUES (:nom, :prenom, :email, :email_verified_at, :mot_de_passe, :role_id, 1)',
            [
                'nom'               => $data['nom'],
                'prenom'            => $data['prenom'],
                'email'             => $data['email'],
                'email_verified_at' => $data['email_verified_at'] ?? null,
                'mot_de_passe'      => $data['mot_de_passe'],
                'role_id'           => $data['role_id'],
            ]
        );
        return (int) Flight::db()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        Flight::db()->runQuery(
            'UPDATE user SET nom = :nom, prenom = :prenom, email = :email WHERE id = :id',
            [
                'nom'    => $data['nom'],
                'prenom' => $data['prenom'],
                'email'  => $data['email'],
                'id'     => $id,
            ]
        );
    }

    public static function setPendingEmail(int $id, string $pendingEmail): void
    {
        Flight::db()->runQuery(
            'UPDATE user SET pending_email = :pending_email WHERE id = :id',
            ['pending_email' => $pendingEmail, 'id' => $id]
        );
    }

    public static function clearPendingEmail(int $id): void
    {
        Flight::db()->runQuery('UPDATE user SET pending_email = NULL WHERE id = :id', ['id' => $id]);
    }

    public static function findById(int $id): ?array
    {
        $row = Flight::db()->fetchRow(
            'SELECT id, nom, prenom, email, pending_email, email_verified_at, role_id, estvalid
             FROM user WHERE id = :id',
            ['id' => $id]
        );
        return count($row) > 0 ? $row->getData() : null;
    }

    /** Suppression logique : on ne fait jamais DELETE ici. */
    public static function deactivate(int $id): void
    {
        Flight::db()->runQuery('UPDATE user SET estvalid = 0 WHERE id = :id', ['id' => $id]);
    }

    /** Met à jour l'identité ; aucun champ role_id ni estvalid n'est accepté. */
    public static function updateProfile(int $id, array $data): void
    {
        Flight::db()->runQuery(
            'UPDATE user SET nom = :nom, prenom = :prenom, email = :email WHERE id = :id',
            [
                'nom'    => $data['nom'],
                'prenom' => $data['prenom'],
                'email'  => $data['email'],
                'id'     => $id,
            ]
        );
    }

    /** Clients actifs, pour la liste déroulante du gestionnaire. */
    public static function allActive(): array
    {
        return Flight::db()->fetchAll(
            "SELECT u.id, u.nom, u.prenom, u.email
             FROM user u
             JOIN role r ON r.id = u.role_id
             WHERE u.estvalid = 1 AND r.nom = 'Utilisateur'
             ORDER BY u.nom ASC, u.prenom ASC"
        );
    }

    /** ID du role "Utilisateur", lu en base (pas code en dur). */
    public static function utilisateurRoleId(): int
    {
        return (int) Flight::db()->fetchField("SELECT id FROM role WHERE nom = 'Utilisateur'");
    }

    /** Tous les comptes (actifs/inactifs) avec nom de rôle, pour l'admin. */
    public static function allWithRoles(): array
    {
        $stmt = Flight::db()->query(
            "SELECT u.id, u.nom, u.prenom, u.email, u.role_id, u.estvalid, u.date_ajout,
                    r.nom AS role_nom
             FROM user u
             JOIN role r ON r.id = u.role_id
             ORDER BY u.estvalid DESC, r.id DESC, u.nom ASC, u.prenom ASC"
        );
        return $stmt->fetchAll();
    }

    /** Liste des rôles disponibles. */
    public static function roles(): array
    {
        $stmt = Flight::db()->query('SELECT id, nom FROM role ORDER BY id ASC');
        return $stmt->fetchAll();
    }

    public static function findWithRole(int $id): ?array
    {
        $row = Flight::db()->fetchRow(
            "SELECT u.id, u.nom, u.prenom, u.email, u.role_id, u.estvalid, u.date_ajout,
                    r.nom AS role_nom
             FROM user u
             JOIN role r ON r.id = u.role_id
             WHERE u.id = :id",
            ['id' => $id]
        );
        return count($row) > 0 ? $row->getData() : null;
    }

    public static function updateRole(int $id, int $roleId): void
    {
        Flight::db()->runQuery(
            'UPDATE user SET role_id = :role_id WHERE id = :id',
            ['role_id' => $roleId, 'id' => $id]
        );
    }

    public static function setActive(int $id, bool $active): void
    {
        Flight::db()->runQuery(
            'UPDATE user SET estvalid = :estvalid WHERE id = :id',
            ['estvalid' => $active ? 1 : 0, 'id' => $id]
        );
    }
}
