<?php

namespace app\api\v1;

use flight\util\Collection;

class OrderPresenterV1
{
    /**
     * La v1 renvoie les champs tels que la base les fournit.
     * On accepte array (withClient) et Collection (allFor / paginate).
     * Ne rien nettoyer ici : le format v1 doit rester identique octet par octet
     * (y compris les clés numériques en double issues de PDO).
     */
    public static function presenter(array|Collection $order): array|Collection
    {
        return $order;
    }
}
