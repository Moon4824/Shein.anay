<?php

namespace app\middlewares;

use Flight;

class AuthMiddleware
{
    /** Redirige les visiteurs non connectes vers la page de connexion. */
    public function before(array $params): bool
    {
        if (!is_utilisateur()) {
            set_flash('error', 'Connecte-toi pour accéder à cette page.');
            Flight::redirect('/login'); // envoie deja la reponse (303)
            exit; // arrete la route sans laisser Flight remplacer la redirection
        }

        return true;
    }
}
