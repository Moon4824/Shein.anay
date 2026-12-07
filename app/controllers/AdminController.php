<?php

namespace app\controllers;

use Flight;

class AdminController
{
    /** GET /admin/users — page minimale reservee aux administrateurs. */
    public function index(): void
    {
        Flight::render('admin/users', [
            'title' => 'Comptes et rôles',
        ]);
    }
}
