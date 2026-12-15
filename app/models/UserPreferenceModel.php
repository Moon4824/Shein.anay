<?php

namespace app\models;

use Flight;

/** Préférences enregistrées côté serveur, une ligne par utilisateur. */
class UserPreferenceModel
{
    public static function find(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $row = Flight::db()->fetchRow(
            'SELECT user_id, langue, notifications FROM user_preference WHERE user_id = :id',
            ['id' => $userId]
        );

        return count($row) > 0 ? $row->getData() : null;
    }

    /** Crée ou met à jour la ligne de préférences (une seule source de vérité). */
    public static function save(int $userId, string $langue, bool $notifications): void
    {
        Flight::db()->runQuery(
            'INSERT INTO user_preference (user_id, langue, notifications)
             VALUES (:id, :langue, :notifications)
             ON CONFLICT(user_id) DO UPDATE SET
                 langue = excluded.langue,
                 notifications = excluded.notifications',
            [
                'id'            => $userId,
                'langue'        => in_array($langue, ['fr', 'en'], true) ? $langue : 'fr',
                'notifications' => $notifications ? 1 : 0,
            ]
        );
    }
}
