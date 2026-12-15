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

        $lowStock      = DashboardModel::lowStockProducts(8);
        $lowStockCount = DashboardModel::lowStockCount();
        $lateOrders    = DashboardModel::lateOrders(8);
        $lateOrdersCount = DashboardModel::lateOrdersCount();

        render('dashboard/index', $data + [
            'title'          => 'Tableau de bord',
            'from'           => $from,
            'to'             => $to,
            'lowStock'       => $lowStock,
            'lowStockCount'  => $lowStockCount,
            'lateOrders'     => $lateOrders,
            'lateOrdersCount'=> $lateOrdersCount,
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Tableau de bord'],
            ],
        ]);
    }
}
