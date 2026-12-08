<?php

use app\controllers\AdminController;
use app\controllers\AuthController;
use app\controllers\ClientController;
use app\middlewares\AdminMiddleware;
use app\middlewares\AuthMiddleware;
use app\middlewares\CsrfMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */

$security = [ SecurityHeadersMiddleware::class, CsrfMiddleware::class ];

// Page 404 personnalisee (adresse inexistante).
$app->map('notFound', function () use ($app) {
    Flight::response()->status(404);
    $app->render('errors/404');
});

// --- Routes publiques ---
$router->group('', function (Router $router) use ($app) {
    $router->get('/', function () use ($app) { $app->render('hello'); });
    $router->get('/login',      [AuthController::class, 'showLogin']);
    $router->post('/login',     [AuthController::class, 'login']);
    $router->get('/register',   [AuthController::class, 'showRegister']);
    $router->post('/register',  [AuthController::class, 'register']);
    $router->post('/logout',    [AuthController::class, 'logout']);
}, $security);

// --- Gestion des clients : acces reserve aux administrateurs ---
$router->group('', function (Router $router) {
    $router->get('/clients',                 [ClientController::class, 'index']);
    $router->get('/clients/create',          [ClientController::class, 'create']);
    $router->post('/clients',                [ClientController::class, 'store']);
    $router->get('/clients/@id',             [ClientController::class, 'show']);
    $router->get('/clients/@id/edit',        [ClientController::class, 'edit']);
    $router->post('/clients/@id',            [ClientController::class, 'update']);
    $router->get('/clients/@id/delete',      [ClientController::class, 'delete']);
    $router->post('/clients/@id/delete',     [ClientController::class, 'destroy']);
}, array_merge($security, [ AuthMiddleware::class, AdminMiddleware::class ]));

// --- Administration : controle des droits sur chaque route ---
$router->group('/admin', function (Router $router) {
    $router->get('/users', [AdminController::class, 'index']);
}, array_merge($security, [ AuthMiddleware::class, AdminMiddleware::class ]));
