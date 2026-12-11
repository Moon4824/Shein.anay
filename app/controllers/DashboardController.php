<?php

namespace app\controllers;

use app\models\DashboardModel;
use Flight;

class DashboardController
{
    /** GET /dashboard */
    public function index(): void
    {
        $query = Flight::request()->query;
        [$from, $to] = DashboardModel::period($query->getData());

        $data = DashboardModel::data(
            $from,
            $to,
            (int) $_SESSION['user']['id'],
            is_gestionnaire()
        );

        render('dashboard/index', $data + [
            'title' => 'Tableau de bord',
            'from'  => $from,
            'to'    => $to,
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Tableau de bord'],
            ],
        ]);
    }
}
