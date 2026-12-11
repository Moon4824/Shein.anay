<?php

namespace app\models;

use Flight;

class EmailVerificationModel
{
    private const TTL_MINUTES = 60;

    /** Crée un jeton de vérification (retourne le jeton brut). */
    public static function createForUser(int $userId, string $email, ?string $ipAddress = null): string
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + (self::TTL_MINUTES * 60));

        self::invalidateActiveForUser($userId, $email);

        Flight::db()->runQuery(
            'INSERT INTO email_verification_token (user_id, email, token_hash, expires_at)
             VALUES (:user_id, :email, :token_hash, :expires_at)',
            [
                'user_id'    => $userId,
                'email'      => $email,
                'token_hash' => $hash,
                'expires_at' => $expiresAt,
            ]
        );

        return $token;
    }

    public static function findValidByToken(string $token): ?array
    {
        $hash = hash('sha256', $token);
        $row = Flight::db()->fetchRow(
            'SELECT evt.id, evt.user_id, evt.email, evt.expires_at, evt.used_at,
                    u.email AS current_email, u.pending_email, u.email_verified_at, u.estvalid
             FROM email_verification_token evt
             JOIN user u ON u.id = evt.user_id
             WHERE evt.token_hash = :hash
             LIMIT 1',
            ['hash' => $hash]
        );

        if (count($row) === 0) {
            return null;
        }

        $data = $row->getData();
        if (!empty($data['used_at'])) return null;
        if (strtotime((string) $data['expires_at']) < time()) return null;
        if ((int) $data['estvalid'] !== 1) return null;

        return $data;
    }

    public static function markUsed(int $id): void
    {
        Flight::db()->runQuery(
            'UPDATE email_verification_token SET used_at = CURRENT_TIMESTAMP WHERE id = :id AND used_at IS NULL',
            ['id' => $id]
        );
    }

    public static function invalidateActiveForUser(int $userId, ?string $email = null): void
    {
        $sql = 'UPDATE email_verification_token SET used_at = CURRENT_TIMESTAMP WHERE user_id = :user_id AND used_at IS NULL';
        $params = ['user_id' => $userId];
        if ($email !== null) {
            $sql .= ' AND email = :email';
            $params['email'] = $email;
        }
        Flight::db()->runQuery($sql, $params);
    }

    /** Applique la vérification (inscription ou changement d'email). */
    public static function confirm(array $tokenRow): bool
    {
        $userId = (int) $tokenRow['user_id'];
        $email = (string) $tokenRow['email'];
        $currentEmail = (string) $tokenRow['current_email'];
        $pendingEmail = $tokenRow['pending_email'] ?? null;

        // Cas changement d'email : le token correspond à l'adresse en attente.
        if ($pendingEmail !== null && $email === (string) $pendingEmail) {
            Flight::db()->runQuery(
                'UPDATE user SET email = :email, pending_email = NULL, email_verified_at = CURRENT_TIMESTAMP WHERE id = :id',
                ['email' => $email, 'id' => $userId]
            );
            self::markUsed((int) $tokenRow['id']);
            self::invalidateActiveForUser($userId);
            return true;
        }

        // Cas vérification initiale.
        if ($email === $currentEmail) {
            Flight::db()->runQuery(
                'UPDATE user SET email_verified_at = CURRENT_TIMESTAMP WHERE id = :id',
                ['id' => $userId]
            );
            self::markUsed((int) $tokenRow['id']);
            self::invalidateActiveForUser($userId);
            return true;
        }

        return false;
    }

    public static function ttlMinutes(): int
    {
        return self::TTL_MINUTES;
    }
}
