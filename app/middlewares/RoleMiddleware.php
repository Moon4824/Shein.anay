<?php

namespace app\middlewares;

use Flight;

abstract class RoleMiddleware
{
    /** Remplace dans chaque sous-classe (utilisateur, gestionnaire, administrateur). */
    protected string $requiredRole = 'utilisateur';

    public function before(array $params): bool
    {
        // Une seule source de verite : les fonctions de app/helpers.php.
        // Un utilisateur de rang superieur herite des droits des rangs inferieurs.
        if (!has_role($_SESSION['user'] ?? null, $this->requiredRole)) {
            // halt() envoie notre vue avec le code 403 puis s'arrete.
            // Surtout pas "return false" : Flight ecraserait la vue par un "Forbidden" brut.
            Flight::halt(403, Flight::view()->fetch('errors/403', [
                'title' => 'Accès refusé',
            ]));
        }

        return true;
    }
}
