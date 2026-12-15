<?php

namespace app\api\v1;

use app\models\OrderModel;
use Flight;

class OrderControllerV1
{
    public static function lister(): void
    {
        // Toutes les commandes (non supprimées) : $all = true.
        $liste = OrderModel::allFor(0, true);
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        // TODO : trouver la commande, répondre 200 avec l'objet
        //        ou 404 si elle n'existe pas (voir partie 3)
    }
}
