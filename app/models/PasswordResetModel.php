<?php

namespace app\models;

use Flight;

class PasswordResetModel
{
    private const TTL_MINUTES = 10;

    /** Crée un jeton de réinitialisation (retourne le jeton brut). */
    public static function createForUser(int $userId, ?string $ipAddress = null): string
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + (self::TTL_MINUTES * 60));

        self::invalidateActiveForUser($userId);

        Flight::db()->runQuery(
            'INSERT INTO password_reset_token (user_id, token_hash, expires_at, ip_address)
             VALUES (:user_id, :token_hash, :expires_at, :ip_address)',
            [
                'user_id'    => $userId,
                'token_hash' => $hash,
                'expires_at' => $expiresAt,
                'ip_address' => $ipAddress,
            ]
        );

        return $token;
    }

    /** Retourne le jeton valide (non expiré, non utilisé) ou null. */
    public static function findValidByToken(string $token): ?array
    {
        $hash = hash('sha256', $token);
        $row = Flight::db()->fetchRow(
            'SELECT prt.id, prt.user_id, prt.expires_at, prt.used_at, u.email, u.estvalid
             FROM password_reset_token prt
             JOIN user u ON u.id = prt.user_id
             WHERE prt.token_hash = :hash
             LIMIT 1',
            ['hash' => $hash]
        );

        if (count($row) === 0) {
            return null;
        }

        $data = $row->getData();
        if (!empty($data['used_at'])) {
            return null;
        }
        if (strtotime((string) $data['expires_at']) < time()) {
            return null;
        }
        if ((int) $data['estvalid'] !== 1) {
            return null;
        }

        return $data;
    }

    public static function markUsed(int $id): void
    {
        Flight::db()->runQuery(
            'UPDATE password_reset_token SET used_at = CURRENT_TIMESTAMP WHERE id = :id AND used_at IS NULL',
            ['id' => $id]
        );
    }

    public static function invalidateActiveForUser(int $userId): void
    {
        Flight::db()->runQuery(
            'UPDATE password_reset_token
             SET used_at = CURRENT_TIMESTAMP
             WHERE user_id = :user_id AND used_at IS NULL',
            ['user_id' => $userId]
        );
    }

    public static function ttlMinutes(): int
    {
        return self::TTL_MINUTES;
    }
}
