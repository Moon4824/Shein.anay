<?php

namespace app\api\v2;

use flight\util\Collection;

class OrderPresenterV2
{
    /**
     * Accepte array (withClient) et Collection (allFor / paginate).
     */
    public static function presenter(array|Collection $order): array
    {
        if ($order instanceof Collection) {
            $order = $order->getData();
        }

        return [
            'id'             => (int) $order['id'],
            'client_id'      => (int) $order['client_id'],
            'nom'            => $order['nom'],
            'prenom'         => $order['prenom'],
            'email'          => $order['email'],
            'montant'        => [
                'valeur' => (float) $order['montant'],
                'devise' => 'MGA',
            ],
            'statut'         => $order['statut'],
            'statut_libelle' => $order['statut_libelle'],
            'date_commande'  => $order['date'],
        ];
    }
}
