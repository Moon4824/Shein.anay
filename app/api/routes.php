<?php

use app\api\v1\OrderControllerV1;
use flight\net\Router;

$router->group('/api/v1', function (Router $router) {
    $router->get('/orders',        [OrderControllerV1::class, 'lister']);
    $router->get('/orders/@id',    [OrderControllerV1::class, 'lire']);
    $router->post('/orders',       [OrderControllerV1::class, 'creer']);
    $router->put('/orders/@id',    [OrderControllerV1::class, 'modifier']);
    $router->delete('/orders/@id', [OrderControllerV1::class, 'supprimer']);
});
