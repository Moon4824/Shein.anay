<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\OrderModel;
use Flight;

class OrderControllerV1
{
    public static function lister(): void
    {
        // Toutes les commandes (non supprimées) : $all = true.
        // $liste = OrderModel::allFor(0, true);
        // Reponse::ok($liste);
        $liste = OrderModel::allFor(0, true);
        $liste = array_map([OrderPresenterV1::class, 'presenter'], $liste);
        Reponse::ok($liste);
    }

    public static function lire(int $id): void
    {
        $commande = OrderModel::withClient($id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        // Reponse::ok($commande);
        Reponse::ok(OrderPresenterV1::presenter($commande));
    }

    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = OrderModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreur(self::messageErreurs($erreurs), 400);
            return;
        }

        $clientId = (int) $data['client_id'];
        $lines = $data['lines'];

        [$erreur, $orderId] = OrderModel::create($clientId, $lines, $clientId);
        if ($erreur !== '' || $orderId <= 0) {
            Reponse::erreur($erreur !== '' ? $erreur : 'Création impossible', 400);
            return;
        }

        Flight::response()->header('Location', '/api/v1/orders/' . $orderId);
        Reponse::ok(['id' => $orderId], 201);
    }

    public static function modifier(int $id): void
    {
        $commande = OrderModel::withClient($id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $data['client_id'] = (int) $commande['client_id'];
        $erreurs = OrderModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreur(self::messageErreurs($erreurs), 400);
            return;
        }

        $erreur = OrderModel::updateLines($id, $data['lines']);
        if ($erreur !== '') {
            Reponse::erreur($erreur, 400);
            return;
        }

        $commande = OrderModel::withClient($id);
        // Reponse::ok($commande);
        Reponse::ok(OrderPresenterV1::presenter($commande));
    }

    public static function supprimer(int $id): void
    {
        $commande = OrderModel::withClient($id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        OrderModel::softDelete($id);
        Flight::response()->clearBody();
        Flight::response()->status(204);
        Flight::response()->send();
    }

    /**
     * Format d'erreur v1 : un seul message texte.
     * Exemple : "client_id : client existant obligatoire".
     */
    private static function messageErreurs(array $erreurs): string
    {
        $messages = [];
        foreach ($erreurs as $champ => $message) {
            $messages[] = $champ . ' : ' . $message;
        }

        return implode(' ; ', $messages);
    }
}
