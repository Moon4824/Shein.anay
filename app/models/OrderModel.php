<?php

namespace app\models;

use Flight;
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

    /** Statut courant = dernière ligne de l'historique (date puis id). */
    public static function currentStatus(int $id): string
    {
        return (string) Flight::db()->fetchField(
            'SELECT status FROM orders_status
             WHERE order_id = :id ORDER BY "date" DESC, id DESC LIMIT 1',
            ['id' => $id]
        );
    }

    /** Commande avec le client et son statut courant. */
    public static function withClient(int $id): ?array
    {
        $row = Flight::db()->fetchRow(
            'SELECT o.id, o.client_id, o.montant, o."date",
                    u.nom, u.prenom, u.email,
                    (SELECT status FROM orders_status s
                     WHERE s.order_id = o.id ORDER BY s."date" DESC, s.id DESC LIMIT 1) AS statut
             FROM "order" o
             JOIN user u ON u.id = o.client_id
             WHERE o.id = :id',
            ['id' => $id]
        );

        return count($row) > 0 ? $row->getData() : null;
    }

    /** Liste des commandes : celles du client ou toutes pour gestionnaire/admin. */
    public static function allFor(int $userId, bool $all): array
    {
        $sql = 'SELECT o.id, o.client_id, o.montant, o."date", u.nom, u.prenom,
                       (SELECT status FROM orders_status s
                        WHERE s.order_id = o.id ORDER BY s."date" DESC, s.id DESC LIMIT 1) AS statut
                FROM "order" o
                JOIN user u ON u.id = o.client_id';
        $params = [];
        if ($all === false) {
            $sql .= ' WHERE o.client_id = :uid';
            $params['uid'] = $userId;
        }
        $sql .= ' ORDER BY o."date" DESC, o.id DESC';

        return Flight::db()->fetchAll($sql, $params);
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

    /** Historique des statuts avec l'auteur du changement. */
    public static function history(int $id): array
    {
        return Flight::db()->fetchAll(
            'SELECT s.status, s.commentaire, s."date", u.prenom, u.nom
             FROM orders_status s
             JOIN user u ON u.id = s.user_id
             WHERE s.order_id = :id
             ORDER BY s."date" DESC, s.id DESC',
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

            $db->runQuery(
                'INSERT INTO orders_status (order_id, user_id, status, commentaire)
                 VALUES (:order, :user, :status, :comment)',
                [
                    'order'   => $orderId,
                    'user'    => $authorId,
                    'status'  => 'draft',
                    'comment' => 'Commande créée.',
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
                'INSERT INTO orders_status (order_id, user_id, status, commentaire)
                 VALUES (:order, :user, :status, :comment)',
                [
                    'order'   => $id,
                    'user'    => $userId,
                    'status'  => $status,
                    'comment' => $comment !== '' ? $comment : 'Changement de statut.',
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
