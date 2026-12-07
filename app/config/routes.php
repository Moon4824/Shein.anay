<?php

use app\middlewares\CsrfMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 *
 * Toutes les routes sont enveloppées par les middleware de sécurité :
 * en-têtes CSP / X-Frame-Options / etc. et jeton CSRF sur les requêtes POST.
 * Ajoute ta route "hello" toi-même à l'intérieur du groupe.
 */

$router->group('', function(Router $router) use ($app) {

$router->get('/', function() use ($app) {
    $app->render('hello');
});

}, [ SecurityHeadersMiddleware::class, CsrfMiddleware::class ]);
