<?php

namespace app\models;

use Flight;
use PDOException;
use RuntimeException;
use Throwable;

class OrderModel
{
    private const TRANSITIONS = [
        'draft'     => ['validated', 'cancelled'],
        'validated' => ['delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => [],
    ];

    private const SORTABLE = [
        'id'      => 't.id',
        'date'    => 't."date"',
        'montant' => 't.montant',
        'client'  => 't.nom',
        'statut'  => 't.statut',
    ];

    public static function perPage(): int
    {
        return 10;
    }

    public static function normalizeSort(string $sort): string
    {
        return isset(self::SORTABLE[$sort]) ? $sort : 'date';
    }

    public static function normalizeDir(string $dir): string
    {
        return strtolower($dir) === 'asc' ? 'asc' : 'desc';
    }

    /** Référentiel des statuts (depuis la base). */
    public static function statuses(): array
    {
        return Flight::db()->fetchAll(
            'SELECT id, code, libelle, ordre, actif
             FROM order_status
             ORDER BY ordre ASC, id ASC'
        );
    }

    public static function statusIdByCode(string $code): ?int
    {
        $id = Flight::db()->fetchField(
            'SELECT id FROM order_status WHERE code = :code LIMIT 1',
            ['code' => $code]
        );
        return $id === false || $id === null ? null : (int) $id;
    }

    /** Statut courant (code) = dernière ligne de l'historique. */
    public static function currentStatus(int $id): string
    {
        $code = Flight::db()->fetchField(
            'SELECT os.code
             FROM orders_status s
             JOIN order_status os ON os.id = s.status_id
             WHERE s.order_id = :id
             ORDER BY s."date" DESC, s.id DESC
             LIMIT 1',
            ['id' => $id]
        );
        return is_string($code) ? $code : '';
    }

    /** Commande avec le client et son statut courant (ou supprimée, pour la corbeille). */
    public static function withClient(int $id, bool $includeDeleted = false): ?array
    {
        $sql = 'SELECT o.id, o.client_id, o.montant, o."date", o.deleted_at,
                       u.nom, u.prenom, u.email,
                       (SELECT os.code FROM orders_status s
                        JOIN order_status os ON os.id = s.status_id
                        WHERE s.order_id = o.id ORDER BY s."date" DESC, s.id DESC LIMIT 1) AS statut,
                       (SELECT os.libelle FROM orders_status s
                        JOIN order_status os ON os.id = s.status_id
                        WHERE s.order_id = o.id ORDER BY s."date" DESC, s.id DESC LIMIT 1) AS statut_libelle
                FROM "order" o
                JOIN user u ON u.id = o.client_id
                WHERE o.id = :id';
        if ($includeDeleted === false) {
            $sql .= ' AND o.deleted_at IS NULL';
        }

        $row = Flight::db()->fetchRow($sql, ['id' => $id]);

        return count($row) > 0 ? $row->getData() : null;
    }

    /** Liste des commandes : celles du client ou toutes pour gestionnaire/admin. */
    public static function allFor(int $userId, bool $all): array
    {
        return self::paginate(1, 'date', 'desc', '', '', '', $userId, $all, 1000);
    }

    /** Liste paginée avec filtres. */
    public static function paginate(
        int $page,
        string $sort,
        string $dir,
        string $q,
        string $status,
        string $from,
        string $to,
        int $userId,
        bool $all,
        ?int $perPage = null
    ): array {
        $perPage   = $perPage ?? self::perPage();
        $orderBy   = self::SORTABLE[self::normalizeSort($sort)];
        $direction = self::normalizeDir($dir) === 'desc' ? 'DESC' : 'ASC';
        $offset    = max(0, ($page - 1) * $perPage);
        [$innerWhere, $outerWhere, $params] = self::filters($q, $status, $from, $to, $userId, $all);
        $params['limit']  = $perPage;
        $params['offset'] = $offset;

        return Flight::db()->fetchAll(
            "SELECT * FROM (
                SELECT o.id, o.client_id, o.montant, o.\"date\", u.nom, u.prenom, u.email,
                       (SELECT os.code FROM orders_status s
                        JOIN order_status os ON os.id = s.status_id
                        WHERE s.order_id = o.id ORDER BY s.\"date\" DESC, s.id DESC LIMIT 1) AS statut,
                       (SELECT os.libelle FROM orders_status s
                        JOIN order_status os ON os.id = s.status_id
                        WHERE s.order_id = o.id ORDER BY s.\"date\" DESC, s.id DESC LIMIT 1) AS statut_libelle
                FROM \"order\" o
                JOIN user u ON u.id = o.client_id
                $innerWhere
             ) t
             $outerWhere
             ORDER BY $orderBy $direction, t.id DESC
             LIMIT :limit OFFSET :offset",
            $params
        );
    }

    /** Nombre de commandes correspondant aux filtres. */
    public static function count(
        string $q,
        string $status,
        string $from,
        string $to,
        int $userId,
        bool $all
    ): int {
        [$innerWhere, $outerWhere, $params] = self::filters($q, $status, $from, $to, $userId, $all);

        return (int) Flight::db()->fetchField(
            "SELECT COUNT(*) FROM (
                SELECT o.id,
                       (SELECT os.code FROM orders_status s
                        JOIN order_status os ON os.id = s.status_id
                        WHERE s.order_id = o.id ORDER BY s.\"date\" DESC, s.id DESC LIMIT 1) AS statut
                FROM \"order\" o
                JOIN user u ON u.id = o.client_id
                $innerWhere
             ) t
             $outerWhere",
            $params
        );
    }

    private static function filters(string $q, string $status, string $from, string $to, int $userId, bool $all): array
    {
        $innerWhere = 'WHERE o.deleted_at IS NULL';
        $outerWhere = '';
        $params     = [];

        if ($all === false) {
            $innerWhere .= ' AND o.client_id = :uid';
            $params['uid'] = $userId;
        }
        if ($q !== '') {
            $innerWhere .= ' AND (u.nom LIKE :q OR u.prenom LIKE :q OR u.email LIKE :q OR CAST(o.id AS TEXT) LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        $validFrom = $from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from);
        $validTo   = $to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to);
        if ($validFrom && $validTo) {
            $innerWhere .= ' AND date(o."date") BETWEEN date(:from) AND date(:to)';
            $params['from'] = $from;
            $params['to']   = $to;
        } elseif ($validFrom) {
            $innerWhere .= ' AND date(o."date") >= date(:from)';
            $params['from'] = $from;
        } elseif ($validTo) {
            $innerWhere .= ' AND date(o."date") <= date(:to)';
            $params['to'] = $to;
        }
        if ($status !== '' && self::statusIdByCode($status) !== null) {
            $outerWhere .= 'WHERE t.statut = :status';
            $params['status'] = $status;
        }

        return [$innerWhere, $outerWhere, $params];
    }

    /** Lignes d'une commande avec le nom du produit (1 requête). */
    public static function lines(int $id): array
    {
        return Flight::db()->fetchAll(
            'SELECT ol.id, ol.product_id, p.nom, ol.qte, ol.prix,
                    (ol.qte * ol.prix) AS total_ligne
             FROM orderline ol
             JOIN product p ON p.id = ol.product_id
             WHERE ol.order_id = :id
             ORDER BY ol.id ASC',
            ['id' => $id]
        );
    }

    /** Historique des changements de statut avec l'auteur du changement. */
    public static function history(int $id): array
    {
        return Flight::db()->fetchAll(
            'SELECT h.ancien_statut, h.nouveau_statut,
                    os_old.libelle AS ancien_libelle,
                    os_new.libelle AS nouveau_libelle,
                    h."date", u.prenom, u.nom
             FROM order_status_history h
             JOIN user u ON u.id = h.user_id
             LEFT JOIN order_status os_old ON os_old.code = h.ancien_statut
             LEFT JOIN order_status os_new ON os_new.code = h.nouveau_statut
             WHERE h.order_id = :id
             ORDER BY h."date" DESC, h.id DESC',
            ['id' => $id]
        );
    }

    public static function total(int $id): float
    {
        return (float) Flight::db()->fetchField(
            'SELECT COALESCE(SUM(qte * prix), 0) FROM orderline WHERE order_id = :id',
            ['id' => $id]
        );
    }

    /** Commandes supprimées logiquement, pour la corbeille. */
    public static function trashed(): array
    {
        return Flight::db()->fetchAll(
            'SELECT o.id, o.montant, o.deleted_at, u.nom, u.prenom,
                    (SELECT os.code FROM orders_status s
                     JOIN order_status os ON os.id = s.status_id
                     WHERE s.order_id = o.id ORDER BY s."date" DESC, s.id DESC LIMIT 1) AS statut
             FROM "order" o
             JOIN user u ON u.id = o.client_id
             WHERE o.deleted_at IS NOT NULL
             ORDER BY o.deleted_at DESC, o.id DESC'
        );
    }

    /** Suppression logique : la ligne et son historique restent en base. */
    public static function softDelete(int $id): void
    {
        Flight::db()->runQuery(
            'UPDATE "order" SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL',
            ['id' => $id]
        );
    }

    /** Restauration depuis la corbeille. */
    public static function restore(int $id): void
    {
        Flight::db()->runQuery(
            'UPDATE "order" SET deleted_at = NULL WHERE id = :id',
            ['id' => $id]
        );
    }

    /**
     * Suppression définitive (administrateur) : les lignes et l'historique des
     * statuts suivent la commande en CASCADE, aucune donnée liée n'est perdue
     * ailleurs (les produits ne sont pas touchés).
     */
    public static function deletePermanently(int $id): void
    {
        try {
            Flight::db()->runQuery('DELETE FROM "order" WHERE id = :id', ['id' => $id]);
        } catch (PDOException $error) {
            throw new RuntimeException('Suppression définitive impossible.', 0, $error);
        }
    }

    /**
     * Crée commande + lignes + statut draft dans une transaction.
     * $lines : tableau de ['product_id' => int, 'qte' => int].
     * Retourne [message d'erreur, id de la commande] : lastInsertId() donnerait
     * l'id de la dernière ligne orders_status, pas celui de la commande.
     */
    public static function create(int $clientId, array $lines, int $authorId): array
    {
        if ($lines === []) {
            return ['La commande doit contenir au moins une ligne.', 0];
        }

        $db = Flight::db();
        $db->beginTransaction();
        try {
            $prepared = [];
            $total = 0.0;

            foreach ($lines as $line) {
                $productId = (int) ($line['product_id'] ?? 0);
                $qty = (int) ($line['qte'] ?? 0);
                $product = ProductModel::find($productId);

                if ($product === null || $qty <= 0) {
                    throw new RuntimeException('Ligne de commande invalide.');
                }
                if ($qty > (int) $product['stock']) {
                    throw new RuntimeException(
                        'Stock insuffisant pour ' . $product['nom'] . ' (' . (int) $product['stock'] . ' disponible(s)).'
                    );
                }

                $price = (float) $product['prix_unit']; // prix unitaire copié
                $prepared[] = ['id' => $productId, 'qte' => $qty, 'prix' => $price];
                $total += $price * $qty;
            }

            $db->runQuery(
                'INSERT INTO "order" (client_id, montant) VALUES (:client, :montant)',
                ['client' => $clientId, 'montant' => round($total, 2)]
            );
            $orderId = (int) $db->lastInsertId();

            foreach ($prepared as $line) {
                $db->runQuery(
                    'INSERT INTO orderline (order_id, product_id, qte, prix)
                     VALUES (:order, :product, :qte, :prix)',
                    [
                        'order'   => $orderId,
                        'product' => $line['id'],
                        'qte'     => $line['qte'],
                        'prix'    => $line['prix'],
                    ]
                );
            }

            $statusId = self::statusIdByCode('draft');
            if ($statusId === null) {
                throw new RuntimeException('Statut "draft" introuvable.');
            }

            $db->runQuery(
                'INSERT INTO orders_status (order_id, user_id, status_id, commentaire)
                 VALUES (:order, :user, :status_id, :comment)',
                [
                    'order'     => $orderId,
                    'user'      => $authorId,
                    'status_id' => $statusId,
                    'comment'   => 'Commande créée.',
                ]
            );

            $db->commit();
            return ['', $orderId];
        } catch (Throwable $error) {
            $db->rollBack();
            return [$error->getMessage(), 0];
        }
    }

    /** Remplace les lignes d'un brouillon et recalcule son montant. */
    public static function updateLines(int $id, array $lines): string
    {
        if ($lines === []) {
            return 'La commande doit contenir au moins une ligne.';
        }

        $db = Flight::db();
        $db->beginTransaction();
        try {
            $total = 0.0;
            $prepared = [];

            foreach ($lines as $line) {
                $productId = (int) ($line['product_id'] ?? 0);
                $qty = (int) ($line['qte'] ?? 0);
                $product = ProductModel::find($productId);
                if ($product === null || $qty <= 0 || $qty > (int) $product['stock']) {
                    throw new RuntimeException('Ligne invalide ou stock insuffisant.');
                }
                $price = (float) $product['prix_unit'];
                $prepared[] = ['id' => $productId, 'qte' => $qty, 'prix' => $price];
                $total += $price * $qty;
            }

            $db->runQuery('DELETE FROM orderline WHERE order_id = :id', ['id' => $id]);
            foreach ($prepared as $line) {
                $db->runQuery(
                    'INSERT INTO orderline (order_id, product_id, qte, prix)
                     VALUES (:order, :product, :qte, :prix)',
                    [
                        'order'   => $id,
                        'product' => $line['id'],
                        'qte'     => $line['qte'],
                        'prix'    => $line['prix'],
                    ]
                );
            }
            $db->runQuery('UPDATE "order" SET montant = :montant WHERE id = :id', [
                'montant' => round($total, 2),
                'id'      => $id,
            ]);

            $db->commit();
            return '';
        } catch (Throwable $error) {
            $db->rollBack();
            return $error->getMessage();
        }
    }

    /**
     * Validation métier commune au formulaire web et à l'API.
     * Retourne [] si tout est valide, sinon champ => message.
     */
    public static function valider(array $data): array
    {
        $erreurs = [];

        $clientId = filter_var($data['client_id'] ?? null, FILTER_VALIDATE_INT);
        if ($clientId === false || $clientId <= 0 || UserModel::find($clientId) === null) {
            $erreurs['client_id'] = 'client existant obligatoire';
        }

        $lines = $data['lines'] ?? null;
        if (!is_array($lines) || $lines === []) {
            $erreurs['lines'] = 'au moins une ligne obligatoire';
            return $erreurs;
        }

        foreach ($lines as $i => $line) {
            $messages = [];

            $productId = is_array($line)
                ? filter_var($line['product_id'] ?? null, FILTER_VALIDATE_INT)
                : false;
            if ($productId === false || $productId <= 0 || ProductModel::find($productId) === null) {
                $messages[] = 'produit invalide';
            }

            $qte = is_array($line) ? filter_var($line['qte'] ?? null, FILTER_VALIDATE_INT) : false;
            if ($qte === false || $qte <= 0) {
                $messages[] = 'quantité entière positive obligatoire';
            }

            if ($messages !== []) {
                $erreurs['lines.' . $i] = implode(', ', $messages);
            }
        }

        return $erreurs;
    }



    /** Vrai si la commande est encore modifiable par cet utilisateur. */
    public static function canModify(int $id, int $userId, bool $manager): bool
    {
        $order = self::withClient($id);
        if ($order === null || self::currentStatus($id) !== 'draft') {
            return false;
        }
        return $manager === true || (int) $order['client_id'] === $userId;
    }

    /**
     * Change le statut, avec transaction et tout-ou-rien sur le stock.
     * Retourne '' ou un message d'erreur.
     */
    public static function changeStatus(int $id, string $status, string $comment, int $userId): string
    {
        $current = self::currentStatus($id);
        if ($current === '') {
            return 'Commande introuvable.';
        }
        if (!in_array($status, self::TRANSITIONS[$current] ?? [], true)) {
            return 'Transition de statut non autorisée (' . $current . ' → ' . $status . ').';
        }

        $statusId = self::statusIdByCode($status);
        if ($statusId === null) {
            return 'Statut inconnu.';
        }

        $db = Flight::db();
        $db->beginTransaction();
        try {
            if ($status === 'validated') {
                foreach (self::lines($id) as $line) {
                    if (ProductModel::decrementStock((int) $line['product_id'], (int) $line['qte']) === false) {
                        throw new RuntimeException(
                            'Stock insuffisant pour ' . $line['nom'] . ', validation annulée.'
                        );
                    }
                }
            }

            $db->runQuery(
                'INSERT INTO orders_status (order_id, user_id, status_id, commentaire)
                 VALUES (:order, :user, :status_id, :comment)',
                [
                    'order'     => $id,
                    'user'      => $userId,
                    'status_id' => $statusId,
                    'comment'   => $comment !== '' ? $comment : 'Changement de statut.',
                ]
            );

            $db->runQuery(
                'INSERT INTO order_status_history (order_id, user_id, ancien_statut, nouveau_statut)
                 VALUES (:order, :user, :ancien, :nouveau)',
                [
                    'order'   => $id,
                    'user'    => $userId,
                    'ancien'  => $current,
                    'nouveau' => $status,
                ]
            );

            $db->commit();
            return '';
        } catch (Throwable $error) {
            $db->rollBack();
            return $error->getMessage();
        }
    }
}
