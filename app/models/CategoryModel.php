<?php

namespace app\models;

use Flight;
use PDOException;
use RuntimeException;

class CategoryModel
{
    /** La table categorie n'a pas de deleted_at (décision §0) : toutes les lignes sont actives. */
    public static function all(): array
    {
        return Flight::db()->fetchAll('SELECT id, nom FROM categorie ORDER BY nom ASC');
    }

    public static function find(int $id): ?array
    {
        $row = Flight::db()->fetchRow('SELECT id, nom FROM categorie WHERE id = :id', ['id' => $id]);
        return count($row) > 0 ? $row->getData() : null;
    }

    public static function create(string $nom): int
    {
        Flight::db()->runQuery('INSERT INTO categorie (nom) VALUES (:nom)', ['nom' => $nom]);
        return (int) Flight::db()->lastInsertId();
    }

    public static function update(int $id, string $nom): void
    {
        Flight::db()->runQuery(
            'UPDATE categorie SET nom = :nom WHERE id = :id',
            ['nom' => $nom, 'id' => $id]
        );
    }

    /**
     * Pas de deleted_at sur categorie : suppression physique.
     * Le RESTRICT de la clé étrangère empêche de supprimer une catégorie encore utilisée.
     */
    public static function softDelete(int $id): void
    {
        try {
            Flight::db()->runQuery('DELETE FROM categorie WHERE id = :id', ['id' => $id]);
        } catch (PDOException $error) {
            throw new RuntimeException(
                'Cette catégorie est encore utilisée par des produits, suppression impossible.',
                0,
                $error
            );
        }
    }
}
