<?php

namespace app\controllers;

use app\models\AuthModel;
use app\models\UserModel;
use Flight;

class AuthController
{
    /** GET /login */
    public function showLogin(): void
    {
        $this->renderLogin(null);
    }

    /** Rendu unique de la page de connexion (succès ou erreur). */
    private function renderLogin(?string $error, array $errors = []): void
    {
        $redirect = safe_redirect((string) (Flight::request()->query['redirect'] ?? $_POST['redirect'] ?? ''), '/products');
        render('auth/login', [
            'title'    => 'Connexion',
            'error'    => $error,
            'errors'   => $errors,
            'redirect' => $redirect,
            'crumbs'   => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Connexion'],
            ],
        ]);
    }

    /** POST /login */
    public function login(): void
    {
        // Pas de jeton anti double envoi ici : un echec de connexion doit pouvoir
        // etre retrie directement. Le jeton CSRF est verifie par le middleware.
        if (login_is_blocked()) {
            $minutes = max(1, (int) ceil(login_blocked_for() / 60));
            $message = 'Trop de tentatives, réessayez plus tard. Temps d’attente estimé : ' . $minutes . ' min.';
            audit_log('login_failed', 0, 'user', null, [
                'email'  => audit_mask_email(input('email')),
                'raison' => 'trop_de_tentatives',
            ]);
            set_flash('error', $message);
            $this->renderLogin($message);
            return;
        }

        $email    = input('email');
        $password = (string) ($_POST['mot_de_passe'] ?? '');
        $errors   = [];

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if ($password === '') {
            $errors['mot_de_passe'] = 'Saisissez votre mot de passe.';
        }

        if ($errors !== []) {
            set_old('login', ['email' => $email]);
            $this->renderLogin(null, $errors);
            return;
        }

        $user = AuthModel::findByEmail($email);
        $hash = $user === null ? '' : (string) $user['mot_de_passe'];

        // Message identique dans tous les cas : pas d'enumeration des comptes.
        if ($user === null
            || !password_verify($password, $hash)
            || (int) $user['estvalid'] !== 1) {
            login_record_failure();
            $knownId = $user === null ? 0 : (int) $user['id'];
            $reason = $user === null
                ? 'compte_inconnu'
                : ((int) $user['estvalid'] !== 1 ? 'compte_desactive' : 'mot_de_passe_incorrect');
            audit_log('login_failed', $knownId, 'user', $knownId > 0 ? $knownId : null, [
                'email'  => audit_mask_email($email),
                'raison' => $reason,
            ]);
            set_old('login', ['email' => $email]);
            $message = 'Identifiants invalides.';
            $this->renderLogin($message, [
                'email' => $message,
                'mot_de_passe' => $message,
            ]);
            return;
        }

        // Si l'algorithme par defaut de PHP a change, on met a jour le hash.
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            AuthModel::updatePassword(
                (int) $user['id'],
                password_hash($password, PASSWORD_DEFAULT)
            );
        }

        login_clear_failures();
        session_regenerate_id(true); // evite la fixation de session
        $_SESSION['user'] = [
            'id'     => (int) $user['id'],
            'prenom' => $user['prenom'],
            'nom'    => $user['nom'],
            'email'  => $user['email'],
            'role'   => AuthModel::roleName((int) $user['role_id']), // minuscules
        ];
        clear_old('login');
        audit_log('login_success', (int) $user['id'], 'user', (int) $user['id'], [
            'email' => audit_mask_email($email),
        ]);
        set_flash('success', 'Connexion réussie.');
        $fallback = is_gestionnaire() ? '/products' : '/products';
        $redirect = safe_redirect((string) ($_POST['redirect'] ?? ''), $fallback);
        Flight::redirect($redirect);
    }

    /** POST /logout */
    public function logout(): void
    {
        // Double clic sans consequence : seul le jeton CSRF est necessaire.
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'],
            ]);
        }
        session_destroy();
        Flight::redirect('/login');
    }

    /** GET /register */
    public function showRegister(): void
    {
        $redirect = safe_redirect((string) (Flight::request()->query['redirect'] ?? ''), '/products');
        render('auth/register', [
            'title'    => 'Inscription',
            'errors'   => [],
            'redirect' => $redirect,
            'crumbs'   => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Inscription'],
            ],
        ]);
    }

    /** POST /register */
    public function register(): void
    {
        // Creation de compte : pas de jeton anti double envoi, pour permettre
        // de corriger directement les erreurs de validation et de resoumettre.
        $data = [
            'nom'    => input('nom'),
            'prenom' => input('prenom'),
            'email'  => input('email'),
        ];
        $errors = [];

        if (mb_strlen($data['nom']) < 2 || mb_strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom doit faire entre 2 et 100 caractères.';
        }
        if (mb_strlen($data['prenom']) < 2 || mb_strlen($data['prenom']) > 100) {
            $errors['prenom'] = 'Le prénom doit faire entre 2 et 100 caractères.';
        }
        if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false || mb_strlen($data['email']) > 255) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif (UserModel::emailExists($data['email'])) {
            $errors['email'] = 'Cette adresse est déjà utilisée.';
        }
        if (mb_strlen(input('mot_de_passe')) < 8) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($errors !== []) {
            set_old('register', $data);
            set_flash('error', 'Corrigez les champs indiqués.');
            $redirect = safe_redirect((string) ($_POST['redirect'] ?? ''), '/products');
            render('auth/register', [
                'title'    => 'Inscription',
                'errors'   => $errors,
                'redirect' => $redirect,
                'crumbs'   => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Inscription'],
                ],
            ]);
            return;
        }

        UserModel::create([
            'nom'           => $data['nom'],
            'prenom'        => $data['prenom'],
            'email'         => $data['email'],
            'mot_de_passe'  => password_hash(input('mot_de_passe'), PASSWORD_DEFAULT),
            'role_id'       => AuthModel::roleIdByName('Utilisateur'), // role force en base
        ]);

        clear_old('register');
        set_flash('success', 'Compte créé. Connecte-toi.');
        $redirect = safe_redirect((string) ($_POST['redirect'] ?? ''), '/products');
        Flight::redirect('/login' . ($redirect !== '/products' ? '?redirect=' . urlencode($redirect) : ''));
    }
}
