<?php

namespace app\middlewares;

use app\security\Csrf;
use flight\Engine;

class CsrfMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		$config = $this->app->get('config');
		$security = $config['security'] ?? [];
		Csrf::startSession($security);

		if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
			return;
		}

		$submittedToken = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
		$tokenLifetime = (int) ($security['csrf_token_lifetime'] ?? 1800);

		if (!Csrf::verifyAndRotate($submittedToken, $tokenLifetime)) {
			$this->app->halt(403, 'Jeton CSRF invalide ou expiré. Rechargez la page puis réessayez.');
		}
	}
}