<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\OrderModel;

class OrderControllerV1
{
    public static function lister(): void
    {
        // Toutes les commandes (non supprimées) : $all = true.
        $liste = OrderModel::allFor(0, true);
        Reponse::ok($liste);
    }

    public static function lire(int $id): void
    {
        $commande = OrderModel::withClient($id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        Reponse::ok($commande);
    }
}
