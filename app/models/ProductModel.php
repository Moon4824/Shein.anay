<?php

namespace app\models;

use Flight;
use PDOException;
use RuntimeException;
use Throwable;

class ProductModel
{
    /** Colonnes autorisées pour ORDER BY : jamais une colonne venue de l'URL. */
    private const SORTABLE = [
        'id'        => 'p.id',
        'nom'       => 'p.nom',
        'prix_unit' => 'p.prix_unit',
        'stock'     => 'p.stock',
        'categorie' => 'c.nom',
    ];

    public static function perPage(): int
    {
        return 12;
    }

    /** Ramène un tri demandé à une colonne autorisée (défaut : nom). */
    public static function normalizeSort(string $sort): string
    {
        return isset(self::SORTABLE[$sort]) ? $sort : 'nom';
    }

    public static function normalizeDir(string $dir): string
    {
        return strtolower($dir) === 'desc' ? 'desc' : 'asc';
    }

    /** Produits actifs de la page, avec catégorie, recherche et fourchette de prix. */
    public static function paginate(
        int $page,
        string $sort = 'nom',
        string $dir = 'asc',
        int $cat = 0,
        string $q = '',
        string $minPrice = '',
        string $maxPrice = '',
        bool $stockLow = false
    ): array {
        $orderBy   = self::SORTABLE[self::normalizeSort($sort)];
        $direction = self::normalizeDir($dir) === 'desc' ? 'DESC' : 'ASC';
        $offset    = max(0, ($page - 1) * self::perPage());
        [$where, $params] = self::filters($cat, $q, $minPrice, $maxPrice, $stockLow);
        $params['limit']  = self::perPage();
        $params['offset'] = $offset;

        return Flight::db()->fetchAll(
            "SELECT p.id, p.nom, p.prix_unit, p.description, p.stock, p.seuil_alerte, p.categorie_id,
                    c.nom AS categorie,
                    (SELECT i.lien FROM image_produit i
                     WHERE i.product_id = p.id
                     ORDER BY i.rang ASC, i.id ASC LIMIT 1) AS image
             FROM product p
             JOIN categorie c ON c.id = p.categorie_id
             $where
             ORDER BY $orderBy $direction, p.id ASC
             LIMIT :limit OFFSET :offset",
            $params
        );
    }

    /** Tous les produits actifs, pour les listes déroulantes du formulaire de commande. */
    public static function allActive(): array
    {
        return Flight::db()->fetchAll(
            'SELECT id, nom, prix_unit, stock FROM product
             WHERE deleted_at IS NULL ORDER BY nom ASC'
        );
    }

    /** Nombre total de produits actifs correspondant aux filtres. */
    public static function count(int $cat = 0, string $q = '', string $minPrice = '', string $maxPrice = '', bool $stockLow = false): int
    {
        [$where, $params] = self::filters($cat, $q, $minPrice, $maxPrice, $stockLow);

        return (int) Flight::db()->fetchField(
            "SELECT COUNT(*)
             FROM product p
             JOIN categorie c ON c.id = p.categorie_id
             $where",
            $params
        );
    }

    /** Construit le WHERE commun (préparé) pour la liste et le COUNT. */
    private static function filters(int $cat, string $q, string $minPrice, string $maxPrice, bool $stockLow = false): array
    {
        $where  = 'WHERE p.deleted_at IS NULL';
        $params = [];

        if ($cat > 0) {
            $where .= ' AND p.categorie_id = :cat';
            $params['cat'] = $cat;
        }
        if ($q !== '') {
            $where .= ' AND (p.nom LIKE :q OR p.description LIKE :q OR c.nom LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if ($minPrice !== '' && is_numeric($minPrice)) {
            $where .= ' AND p.prix_unit >= :min_price';
            $params['min_price'] = (float) $minPrice;
        }
        if ($maxPrice !== '' && is_numeric($maxPrice)) {
            $where .= ' AND p.prix_unit <= :max_price';
            $params['max_price'] = (float) $maxPrice;
        }
        if ($stockLow) {
            $where .= ' AND p.stock <= p.seuil_alerte';
        }

        return [$where, $params];
    }

    /** Produit actif, ou null. $includeDeleted sert à la corbeille (étape 5). */
    public static function find(int $id, bool $includeDeleted = false): ?array
    {
        $sql = 'SELECT id, nom, prix_unit, description, stock, seuil_alerte, categorie_id, deleted_at
                FROM product WHERE id = :id';
        if ($includeDeleted === false) {
            $sql .= ' AND deleted_at IS NULL';
        }
        $row = Flight::db()->fetchRow($sql, ['id' => $id]);
        return count($row) > 0 ? $row->getData() : null;
    }

    /** Produit avec le nom de sa catégorie (fiche détaillée). */
    public static function withCategory(int $id, bool $includeDeleted = false): ?array
    {
        $sql = 'SELECT p.id, p.nom, p.prix_unit, p.description, p.stock, p.seuil_alerte, p.categorie_id,
                       c.nom AS categorie, p.deleted_at
                FROM product p
                JOIN categorie c ON c.id = p.categorie_id
                WHERE p.id = :id';
        if ($includeDeleted === false) {
            $sql .= ' AND p.deleted_at IS NULL';
        }
        $row = Flight::db()->fetchRow($sql, ['id' => $id]);
        return count($row) > 0 ? $row->getData() : null;
    }

    /** Toutes les images d'un produit, dans l'ordre choisi (rang, puis id). */
    public static function imagesOf(int $id): array
    {
        return Flight::db()->fetchAll(
            'SELECT id, lien, rang FROM image_produit WHERE product_id = :id ORDER BY rang ASC, id ASC',
            ['id' => $id]
        );
    }

    /** Historique des prix, du plus récent au plus ancien. */
    public static function historiquePrix(int $id): array
    {
        return Flight::db()->fetchAll(
            'SELECT PU, date_fin FROM historique_prix WHERE product_id = :id ORDER BY id DESC',
            ['id' => $id]
        );
    }

    /** Crée le produit et enregistre son prix initial. */
    public static function create(array $data): int
    {
        $db = Flight::db();
        $prix = (float) $data['prix_unit'];

        $db->runQuery(
            'INSERT INTO product (nom, prix_unit, description, stock, seuil_alerte, categorie_id)
             VALUES (:nom, :prix_unit, :description, :stock, :seuil_alerte, :categorie_id)',
            [
                'nom'          => $data['nom'],
                'prix_unit'    => $prix,
                'description'  => $data['description'] ?? '',
                'stock'        => (int) ($data['stock'] ?? 0),
                'seuil_alerte' => (int) ($data['seuil_alerte'] ?? 5),
                'categorie_id' => (int) $data['categorie_id'],
            ]
        );

        $id = (int) $db->lastInsertId();
        $db->runQuery(
            'INSERT INTO historique_prix (product_id, PU) VALUES (:id, :prix)',
            ['id' => $id, 'prix' => $prix]
        );

        return $id;
    }

    /** Met à jour le produit et archive l'ancien prix quand il change. */
    public static function update(int $id, array $data): void
    {
        $db  = Flight::db();
        $new = (float) $data['prix_unit'];

        $db->beginTransaction();
        try {
            $old = (float) $db->fetchField('SELECT prix_unit FROM product WHERE id = :id', ['id' => $id]);

            $db->runQuery(
                'UPDATE product
                 SET nom = :nom, prix_unit = :prix_unit, description = :description,
                     stock = :stock, seuil_alerte = :seuil_alerte, categorie_id = :categorie_id
                 WHERE id = :id',
                [
                    'nom'          => $data['nom'],
                    'prix_unit'    => $new,
                    'description'  => $data['description'] ?? '',
                    'stock'        => (int) ($data['stock'] ?? 0),
                    'seuil_alerte' => (int) ($data['seuil_alerte'] ?? 5),
                    'categorie_id' => (int) $data['categorie_id'],
                    'id'           => $id,
                ]
            );

            // Changement de prix : on clôt la ligne ouverte puis on insère le nouveau prix.
            if (abs($old - $new) > 0.0001) {
                $db->runQuery(
                    'UPDATE historique_prix SET date_fin = CURRENT_TIMESTAMP
                     WHERE product_id = :id AND date_fin IS NULL',
                    ['id' => $id]
                );
                $db->runQuery(
                    'INSERT INTO historique_prix (product_id, PU) VALUES (:id, :prix)',
                    ['id' => $id, 'prix' => $new]
                );
            }

            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }

    /** Produits supprimés logiquement, pour la corbeille. */
    public static function trashed(): array
    {
        return Flight::db()->fetchAll(
            'SELECT p.id, p.nom, p.deleted_at, c.nom AS categorie
             FROM product p
             JOIN categorie c ON c.id = p.categorie_id
             WHERE p.deleted_at IS NOT NULL
             ORDER BY p.deleted_at DESC, p.id DESC'
        );
    }

    /** Suppression logique : aucune suppression physique ici. */
    public static function softDelete(int $id): void
    {
        Flight::db()->runQuery(
            'UPDATE product SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL',
            ['id' => $id]
        );
    }

    public static function restore(int $id): void
    {
        Flight::db()->runQuery('UPDATE product SET deleted_at = NULL WHERE id = :id', ['id' => $id]);
    }

    /** Suppression définitive (admin) : RESTRICT bloque si une commande référence le produit. */
    public static function deletePermanently(int $id): void
    {
        try {
            Flight::db()->runQuery('DELETE FROM product WHERE id = :id', ['id' => $id]);
        } catch (PDOException $error) {
            throw new RuntimeException(
                'Ce produit apparaît dans une commande, suppression impossible.',
                0,
                $error
            );
        }
    }

    /** Décrément atomique : false si le stock est insuffisant. */
    public static function decrementStock(int $id, int $qty): bool
    {
        if ($qty <= 0) {
            return false;
        }

        $statement = Flight::db()->runQuery(
            'UPDATE product
             SET stock = stock - :qte
             WHERE id = :id AND deleted_at IS NULL AND stock >= :qte',
            ['qte' => $qty, 'id' => $id]
        );

        return $statement->rowCount() > 0;
    }
}
