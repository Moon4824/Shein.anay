<?php

namespace app\security;

class Csrf
{
	public static function startSession(array $settings): void
	{
		if (session_status() === PHP_SESSION_ACTIVE) {
			return;
		}

		$lifetime = max(60, (int) ($settings['session_lifetime'] ?? 7200));
		ini_set('session.gc_maxlifetime', (string) $lifetime);
		ini_set('session.cookie_lifetime', (string) $lifetime);
		ini_set('session.cookie_httponly', '1');
		ini_set('session.cookie_samesite', 'Lax');
		ini_set('session.use_strict_mode', '1');

		$secure = $settings['session_secure'] ?? (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
		session_set_cookie_params([
			'lifetime' => $lifetime,
			'path' => '/',
			'httponly' => true,
			'samesite' => 'Lax',
			'secure' => (bool) $secure,
		]);

		session_start();
	}

	public static function token(int $lifetime = 1800): string
	{
		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start();
		}

		if (!isset($_SESSION['csrf_token'], $_SESSION['csrf_token_issued_at'])
			|| time() - (int) $_SESSION['csrf_token_issued_at'] >= max(60, $lifetime)) {
			self::rotate();
		}

		return $_SESSION['csrf_token'];
	}

	public static function field(int $lifetime = 1800): string
	{
		return '<input type="hidden" name="_csrf_token" value="'
			. htmlspecialchars(self::token($lifetime), ENT_QUOTES, 'UTF-8')
			. '">';
	}

	public static function verifyAndRotate(?string $submittedToken, int $lifetime = 1800): bool
	{
		if (session_status() !== PHP_SESSION_ACTIVE
			|| !isset($_SESSION['csrf_token'], $_SESSION['csrf_token_issued_at'])
			|| time() - (int) $_SESSION['csrf_token_issued_at'] >= max(60, $lifetime)
			|| !is_string($submittedToken)
			|| !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
			return false;
		}

		self::rotate();
		return true;
	}

	private static function rotate(): void
	{
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		$_SESSION['csrf_token_issued_at'] = time();
	}
}