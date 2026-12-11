<?php

namespace app\models;

use Flight;

class AuthModel
{
    /** Ligne complete (mot de passe hache inclus) pour une adresse donnee. */
    public static function findByEmail(string $email): ?array
    {
        $row = Flight::db()->fetchRow(
            'SELECT id, nom, prenom, email, pending_email, email_verified_at, mot_de_passe, role_id, estvalid, date_ajout
             FROM user WHERE email = :email',
            ['email' => $email]
        );

        return count($row) > 0 ? $row->getData() : null;
    }

    /** Nom du role en minuscules, tel qu'il est stocke en session. */
    public static function roleName(int $roleId): string
    {
        return strtolower((string) Flight::db()->fetchField(
            'SELECT nom FROM role WHERE id = :id',
            ['id' => $roleId]
        ));
    }

    /** ID d'un role lu en base : jamais de role "Administrateur" depuis un formulaire. */
    public static function roleIdByName(string $nom): int
    {
        return (int) Flight::db()->fetchField(
            'SELECT id FROM role WHERE nom = :nom',
            ['nom' => $nom]
        );
    }

    /** Utilisateur encore actif, avec son role courant lu en base. */
    public static function findActiveById(int $id): ?array
    {
        $row = Flight::db()->fetchRow(
            'SELECT u.id, u.prenom, u.nom, u.email, r.nom AS role
             FROM user u
             JOIN role r ON r.id = u.role_id
             WHERE u.id = :id AND u.estvalid = 1',
            ['id' => $id]
        );

        return count($row) > 0 ? $row->getData() : null;
    }

    /** Ligne complète d'un utilisateur, hash inclus (vérification du mot de passe actuel). */
    public static function findByIdWithHash(int $id): ?array
    {
        $row = Flight::db()->fetchRow(
            'SELECT id, nom, prenom, email, mot_de_passe, role_id, estvalid
             FROM user WHERE id = :id',
            ['id' => $id]
        );

        return count($row) > 0 ? $row->getData() : null;
    }

    /** Remplace un hash quand l'algorithme par defaut de PHP a change. */
    public static function updatePassword(int $id, string $hash): void
    {
        Flight::db()->runQuery(
            'UPDATE user SET mot_de_passe = :hash WHERE id = :id',
            ['hash' => $hash, 'id' => $id]
        );
    }
}
