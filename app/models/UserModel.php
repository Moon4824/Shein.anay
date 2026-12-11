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

    /** Retourne seulement les lignes de la page demandée. */
    public static function paginate(int $page, string $sort, string $q, string $dir = 'asc'): array
    {
        $orderBy   = self::SORTABLE[self::normalizeSort($sort)] ?? 'nom';
        $direction = self::normalizeDir($dir) === 'desc' ? 'DESC' : 'ASC';
        $offset    = ($page - 1) * self::perPage();
        $where     = 'WHERE estvalid = 1';
        $params    = [];

        if ($q !== '') {
            $where .= ' AND (nom LIKE :q OR prenom LIKE :q OR email LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }

        $sql = "SELECT id, nom, prenom, email, role_id, estvalid, date_ajout
                FROM user
                $where
                ORDER BY $orderBy $direction
                LIMIT :limit OFFSET :offset";
        $params['limit']  = self::perPage();
        $params['offset'] = $offset;

        return Flight::db()->fetchAll($sql, $params);
    }

    /** Nombre total de lignes correspondant au filtre (pour le nombre de pages). */
    public static function count(string $q): int
    {
        $where  = 'WHERE estvalid = 1';
        $params = [];
        if ($q !== '') {
            $where .= ' AND (nom LIKE :q OR prenom LIKE :q OR email LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }

        return (int) Flight::db()->fetchField("SELECT COUNT(*) FROM user $where", $params);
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
            'INSERT INTO user (nom, prenom, email, mot_de_passe, role_id, estvalid)
             VALUES (:nom, :prenom, :email, :mot_de_passe, :role_id, 1)',
            [
                'nom'           => $data['nom'],
                'prenom'        => $data['prenom'],
                'email'         => $data['email'],
                'mot_de_passe'  => $data['mot_de_passe'],
                'role_id'       => $data['role_id'],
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
            'SELECT id, nom, prenom, email FROM user WHERE estvalid = 1 ORDER BY nom ASC, prenom ASC'
        );
    }

    /** ID du role "Utilisateur", lu en base (pas code en dur). */
    public static function utilisateurRoleId(): int
    {
        return (int) Flight::db()->fetchField("SELECT id FROM role WHERE nom = 'Utilisateur'");
    }
}
