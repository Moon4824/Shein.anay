<?php

namespace app\middlewares;

use app\models\AuthModel;
use Flight;

class SessionGuard
{
    /** Vérifie que la session correspond encore à un compte actif et au bon rôle. */
    public function before(array $params): bool
    {
        // Pas encore connecté : c'est le rôle d'AuthMiddleware de rediriger.
        if (empty($_SESSION['user']['id'])) {
            return true;
        }

        $fresh = AuthModel::findActiveById((int) $_SESSION['user']['id']);

        if ($fresh === null) {
            // Compte désactivé ou supprimé : on retire seulement l'identité pour
            // garder le jeton CSRF et le message flash dans la session.
            unset($_SESSION['user']);
            set_flash('error', 'Votre compte a été désactivé ou modifié. Reconnectez-vous.');
            Flight::redirect('/login');
            exit; // sinon Flight remplace la redirection par un "Forbidden" brut
        }

        $role = strtolower((string) $fresh['role']);

        // Si le rôle a changé en base, la session est corrigée immédiatement :
        // l'utilisateur continue avec ses nouveaux droits, sans se reconnecter.
        $_SESSION['user']['role']   = $role;
        $_SESSION['user']['prenom'] = $fresh['prenom'];
        $_SESSION['user']['nom']    = $fresh['nom'];
        $_SESSION['user']['email']  = $fresh['email'];

        return true;
    }
}
