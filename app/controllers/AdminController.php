<?php

namespace app\controllers;

use Flight;

class AdminController
{
    /** GET /admin/users — page minimale reservee aux administrateurs. */
    public function index(): void
    {
        render('admin/users', [
            'title'  => 'Comptes et rôles',
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Administration'],
                ['label' => 'Comptes et rôles'],
            ],
        ]);
    }
}
