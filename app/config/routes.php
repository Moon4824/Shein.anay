<?php

use app\api\Reponse;
use app\controllers\AdminController;
use app\controllers\AuditLogController;
use app\controllers\AuthController;
use app\controllers\CartController;
use app\controllers\CategoryController;
use app\controllers\ClientController;
use app\controllers\DashboardController;
use app\controllers\OrderController;
use app\controllers\PreferencesController;
use app\controllers\ProductController;
use app\controllers\ProfileController;
use app\middlewares\AdminMiddleware;
use app\middlewares\AuthMiddleware;
use app\middlewares\ClientOnlyMiddleware;
use app\middlewares\CsrfMiddleware;
use app\middlewares\GestionnaireMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\SessionGuard;
use flight\Engine;
use flight\net\Router;

// API v1 : routes versionnées (groupe /api/v1).
require_once __DIR__ . '/../api/routes.php';

/** @var Router $router */
/** @var Engine $app */

$security = [ SecurityHeadersMiddleware::class, CsrfMiddleware::class ];

// Listes centralisées : toute route protégée passe par SessionGuard avant
// AuthMiddleware, pour ne jamais utiliser un rôle périmé.
$user     = array_merge($security, [ SessionGuard::class, AuthMiddleware::class ]);
$manager  = array_merge($user, [ GestionnaireMiddleware::class ]);
$admin    = array_merge($user, [ AdminMiddleware::class ]);

// Page 404 personnalisee (adresse inexistante).
$app->map('notFound', function () {
    if (str_starts_with(Flight::request()->url, '/api/v2')) {
        Reponse::erreurV2('ROUTE_INTROUVABLE', 'Route introuvable', [], 404);
        return;
    }
    if (str_starts_with(Flight::request()->url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }
    Flight::halt(404, Flight::view()->fetch('errors/404', [
        'title'  => 'Page introuvable',
        'crumbs' => [
            ['label' => 'Accueil', 'url' => '/products'],
            ['label' => 'Erreur'],
        ],
    ]));
});

// --- Corbeille produits : déclarée avant /products/@id pour ne pas être
// confondue avec un identifiant.
$router->group('', function (Router $router) {
    $router->get('/products/trash', [ProductController::class, 'trash']);
}, $manager);

// --- Suppression définitive produits : administrateur uniquement ---
$router->group('', function (Router $router) {
    $router->get('/products/@id/delete-permanent',  [ProductController::class, 'deletePermanentForm']);
    $router->post('/products/@id/delete-permanent', [ProductController::class, 'deletePermanent']);
}, $admin);

// --- Routes publiques ---
$router->group('', function (Router $router) use ($app) {
    $router->get('/', function () {
        Flight::redirect('/products');
    });
    $router->get('/products',   [ProductController::class, 'index']);
    $router->get('/login',      [AuthController::class, 'showLogin']);
    $router->post('/login',     [AuthController::class, 'login']);
    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
    $router->post('/forgot-password', [AuthController::class, 'forgotPassword']);
    $router->get('/reset-password', [AuthController::class, 'showResetPassword']);
    $router->post('/reset-password', [AuthController::class, 'resetPassword']);
    $router->get('/verify-email', [AuthController::class, 'verifyEmail']);
    $router->get('/verify-email/resend', [AuthController::class, 'showResendVerification']);
    $router->post('/verify-email/resend', [AuthController::class, 'resendVerification']);
    $router->get('/dev/mailbox', [AuthController::class, 'mailbox']);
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
}, $admin);

// --- Administration : controle des droits sur chaque route ---
$router->group('/admin', function (Router $router) {
    $router->get('/users', [AdminController::class, 'index']);
    $router->post('/users/@id/role', [AdminController::class, 'updateRole']);
    $router->post('/users/@id/toggle', [AdminController::class, 'toggleActive']);
    // Journal des actions sensibles : administrateur uniquement.
    $router->get('/journal', [AuditLogController::class, 'index']);
}, $admin);

// --- Catégories : gestion réservée aux gestionnaires et administrateurs ---
$router->group('', function (Router $router) {
    $router->get('/categories',                 [CategoryController::class, 'index']);
    $router->get('/categories/create',          [CategoryController::class, 'create']);
    $router->post('/categories',                [CategoryController::class, 'store']);
    $router->get('/categories/@id/edit',        [CategoryController::class, 'edit']);
    $router->post('/categories/@id',            [CategoryController::class, 'update']);
    $router->get('/categories/@id/delete',      [CategoryController::class, 'delete']);
    $router->post('/categories/@id/delete',     [CategoryController::class, 'destroy']);
}, $manager);

// --- Produits : écriture réservée aux gestionnaires et administrateurs ---
// Les routes spécifiques sont enregistrées avant /products/@id pour ne pas être
// confondues avec un identifiant.
$router->group('', function (Router $router) {
    $router->get('/products/create',          [ProductController::class, 'create']);
    $router->post('/products',                [ProductController::class, 'store']);
    $router->get('/products/@id/edit',        [ProductController::class, 'edit']);
    $router->post('/products/@id',            [ProductController::class, 'update']);
    $router->get('/products/@id/delete',      [ProductController::class, 'delete']);
    $router->post('/products/@id/delete',     [ProductController::class, 'destroy']);
    $router->post('/products/@id/restore',    [ProductController::class, 'restore']);
}, $manager);

// Détail produit public (après /products/create pour éviter le conflit de route)
$router->group('', function (Router $router) {
    $router->get('/products/@id', [ProductController::class, 'show']);
}, $security);

// --- Panier : réservé au rôle utilisateur (client) ---
$router->group('/cart', function (Router $router) {
    $router->get('',                 [CartController::class, 'index']);
    $router->post('/add/@id',        [CartController::class, 'add']);
    $router->post('/update/@id',     [CartController::class, 'update']);
    $router->post('/remove/@id',     [CartController::class, 'remove']);
}, array_merge($user, [ ClientOnlyMiddleware::class ]));

// --- Corbeille commandes : déclarée avant /orders/@id ---
$router->group('/orders', function (Router $router) {
    $router->get('/trash', [OrderController::class, 'trash']);
}, $manager);

// --- Suppression définitive commandes : administrateur uniquement ---
$router->group('/orders', function (Router $router) {
    $router->get('/@id/delete-permanent',  [OrderController::class, 'deletePermanentForm']);
    $router->post('/@id/delete-permanent', [OrderController::class, 'deletePermanent']);
}, $admin);

// --- Commandes : lecture et création pour utilisateur et plus ---
// /create est déclaré avant /@id pour ne pas être traité comme un identifiant.
$router->group('/orders', function (Router $router) {
    $router->get('/@id/delete',  [OrderController::class, 'deleteForm']);
    $router->post('/@id/delete', [OrderController::class, 'destroy']);
    $router->post('/@id/restore', [OrderController::class, 'restore']);
    $router->get('',                  [OrderController::class, 'index']);
    $router->get('/create',           [OrderController::class, 'create']);
    $router->post('',                 [OrderController::class, 'store']);
    $router->get('/@id/edit',         [OrderController::class, 'edit']);
    $router->get('/@id',              [OrderController::class, 'show']);
    $router->post('/@id',             [OrderController::class, 'update']);
    $router->post('/@id/status',      [OrderController::class, 'changeStatus']);
    $router->post('/@id/cancel',      [OrderController::class, 'cancel']);
}, $user);

// --- Profil : tout utilisateur connecté (aucun champ rôle accepté) ---
$router->group('/profile', function (Router $router) {
    $router->get('/email', [ProfileController::class, 'showEmail']);
    $router->post('/email', [ProfileController::class, 'requestEmailChange']);
    $router->get('/password', [ProfileController::class, 'passwordForm']);
    $router->post('/password', [ProfileController::class, 'updatePassword']);
    $router->get('',          [ProfileController::class, 'index']);
    $router->post('',         [ProfileController::class, 'update']);
}, $user);

// --- Préférences : tout utilisateur connecté ---
$router->group('/preferences', function (Router $router) {
    $router->get('', [PreferencesController::class, 'index']);
    $router->post('', [PreferencesController::class, 'save']);
    $router->post('/ignore', [PreferencesController::class, 'ignore']);
    $router->post('/notifications/toggle', [PreferencesController::class, 'toggleNotifications']);
}, $user);

// --- Tableau de bord (CA) : administrateur uniquement ---
$router->group('/dashboard', function (Router $router) {
    $router->get('', [DashboardController::class, 'index']);
}, $admin);

// --- API JSON pour les filtres AJAX (même droits que les listes) ---
$router->group('/api', function (Router $router) {
    $router->get('/products', [ProductController::class, 'apiIndex']);
}, $security);

$router->group('/api', function (Router $router) {
    $router->get('/orders', [OrderController::class, 'apiIndex']);
}, $user);
