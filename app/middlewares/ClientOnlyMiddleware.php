<?php

namespace app\middlewares;

use Flight;

/** Réservé au rôle utilisateur : gestionnaire et administrateur ne peuvent pas passer commande. */
class ClientOnlyMiddleware
{
    public function before(array $params): bool
    {
        if (!is_utilisateur() || is_gestionnaire()) {
            Flight::halt(403, Flight::view()->fetch('errors/403', ['title' => 'Accès refusé']));
        }

        return true;
    }
}
