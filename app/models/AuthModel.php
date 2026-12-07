<?php

namespace app\models;

use Flight;

class AuthModel
{
    /** Ligne complete (mot de passe hache inclus) pour une adresse donnee. */
    public static function findByEmail(string $email): ?array
    {
        $row = Flight::db()->fetchRow(
            'SELECT id, nom, prenom, email, mot_de_passe, role_id, estvalid, date_ajout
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
}
