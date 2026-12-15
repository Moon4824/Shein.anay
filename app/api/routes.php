<?php

use app\api\DeprecationMiddleware;
use app\api\v1\OrderControllerV1;
use app\api\v2\OrderControllerV2;
use flight\net\Router;

$router->group('/api/v1', function (Router $router) {
    $router->get('/orders',        [OrderControllerV1::class, 'lister']);
    $router->get('/orders/@id',    [OrderControllerV1::class, 'lire']);
    $router->post('/orders',       [OrderControllerV1::class, 'creer']);
    $router->put('/orders/@id',    [OrderControllerV1::class, 'modifier']);
    $router->delete('/orders/@id', [OrderControllerV1::class, 'supprimer']);
}, [DeprecationMiddleware::class]);

$router->group('/api/v2', function (Router $router) {
    $router->get('/orders',        [OrderControllerV2::class, 'lister']);
    $router->get('/orders/@id',    [OrderControllerV2::class, 'lire']);
    $router->post('/orders',       [OrderControllerV2::class, 'creer']);
    $router->put('/orders/@id',    [OrderControllerV2::class, 'modifier']);
    $router->delete('/orders/@id', [OrderControllerV2::class, 'supprimer']);
});
