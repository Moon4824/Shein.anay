<?php

namespace app\api\v2;

use app\api\Reponse;
use app\models\OrderModel;
use Flight;

class OrderControllerV2
{
    public static function lister(): void
    {
        $page   = max(1, (int) (Flight::request()->query['page'] ?? 1));
        $limite = min(100, max(1, (int) (Flight::request()->query['limite'] ?? 10)));
        $statut = trim((string) (Flight::request()->query['statut'] ?? ''));

        if ($statut !== '' && OrderModel::statusIdByCode($statut) === null) {
            Reponse::erreurV2('VALIDATION', 'Statut inconnu', ['statut' => 'statut inconnu'], 400);
            return;
        }

        $liste = OrderModel::paginate($page, 'date', 'desc', '', $statut, '', '', 0, true, $limite);
        $data  = array_map([OrderPresenterV2::class, 'presenter'], $liste);
        $total = OrderModel::count('', $statut, '', '', 0, true);

        Reponse::ok([
            'data' => $data,
            'meta' => ['page' => $page, 'limite' => $limite, 'total' => $total],
        ]);
    }

    public static function lire(int $id): void
    {
        $commande = OrderModel::withClient($id);
        if ($commande === null) {
            Reponse::erreurV2('INTROUVABLE', 'Commande introuvable', [], 404);
            return;
        }

        Reponse::ok(['data' => OrderPresenterV2::presenter($commande)]);
    }

    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurV2('CORPS_INVALIDE', 'Corps JSON invalide', [], 400);
            return;
        }

        $erreurs = OrderModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreurV2('VALIDATION', 'Données invalides', $erreurs, 400);
            return;
        }

        $clientId = (int) $data['client_id'];
        [$erreur, $orderId] = OrderModel::create($clientId, $data['lines'], $clientId);
        if ($erreur !== '' || $orderId <= 0) {
            Reponse::erreurV2('VALIDATION', $erreur !== '' ? $erreur : 'Création impossible', [], 400);
            return;
        }

        Flight::response()->header('Location', '/api/v2/orders/' . $orderId);
        Reponse::ok(['data' => ['id' => $orderId]], 201);
    }

    public static function modifier(int $id): void
    {
        $commande = OrderModel::withClient($id);
        if ($commande === null) {
            Reponse::erreurV2('INTROUVABLE', 'Commande introuvable', [], 404);
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurV2('CORPS_INVALIDE', 'Corps JSON invalide', [], 400);
            return;
        }

        $data['client_id'] = (int) $commande['client_id'];
        $erreurs = OrderModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreurV2('VALIDATION', 'Données invalides', $erreurs, 400);
            return;
        }

        $erreur = OrderModel::updateLines($id, $data['lines']);
        if ($erreur !== '') {
            Reponse::erreurV2('VALIDATION', $erreur, [], 400);
            return;
        }

        $commande = OrderModel::withClient($id);
        Reponse::ok(['data' => OrderPresenterV2::presenter($commande)]);
    }

    public static function supprimer(int $id): void
    {
        $commande = OrderModel::withClient($id);
        if ($commande === null) {
            Reponse::erreurV2('INTROUVABLE', 'Commande introuvable', [], 404);
            return;
        }

        OrderModel::softDelete($id);
        Flight::response()->clearBody();
        Flight::response()->status(204);
        Flight::response()->send();
    }
}
