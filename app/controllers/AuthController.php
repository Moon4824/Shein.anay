<?php

namespace app\controllers;

use app\models\AuthModel;
use app\models\EmailVerificationModel;
use app\models\PasswordResetModel;
use app\models\UserModel;
use app\models\UserPreferenceModel;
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

        if (empty($user['email_verified_at'])) {
            login_clear_failures();
            set_old('login', ['email' => $email]);
            $message = "Votre adresse e-mail n'est pas encore vérifiée. Consultez la boîte mail de simulation ou renvoyez le lien.";
            render('auth/login', [
                'title' => 'Connexion',
                'error' => $message,
                'errors' => [],
                'redirect' => safe_redirect((string) (Flight::request()->query['redirect'] ?? $_POST['redirect'] ?? ''), '/products'),
                'showVerifyLink' => true,
                'crumbs' => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Connexion'],
                ],
            ]);
            return;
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

        // Préférences : une ligne en base = langue et notifications en session.
        // Sans ligne, on demande à l'utilisateur sur la page d'arrivée.
        $preference = UserPreferenceModel::find((int) $user['id']);
        if ($preference === null) {
            $_SESSION['user']['langue'] = 'fr';
            $_SESSION['user']['notifications'] = 1;
            $_SESSION['need_preferences'] = true;
        } else {
            $_SESSION['user']['langue'] = (string) $preference['langue'];
            $_SESSION['user']['notifications'] = (int) $preference['notifications'];
            unset($_SESSION['need_preferences']);
        }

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

        $userId = UserModel::create([
            'nom'               => $data['nom'],
            'prenom'            => $data['prenom'],
            'email'             => $data['email'],
            'mot_de_passe'      => password_hash(input('mot_de_passe'), PASSWORD_DEFAULT),
            'role_id'           => AuthModel::roleIdByName('Utilisateur'), // role force en base
            'email_verified_at' => null,
        ]);

        $token = EmailVerificationModel::createForUser((int) $userId, $data['email']);
        $link = app_base_url() . '/verify-email?token=' . urlencode($token);
        send_email_verification_link($data['email'], $link);
        audit_log('email_verification_sent', (int) $userId, 'user', (int) $userId, [
            'email'  => audit_mask_email($data['email']),
            'raison' => 'inscription',
        ]);

        clear_old('register');
        set_flash('success', 'Compte créé. Vérifiez votre e-mail (simulation : /dev/mailbox) avant de vous connecter.');
        $redirect = safe_redirect((string) ($_POST['redirect'] ?? ''), '/products');
        Flight::redirect('/login' . ($redirect !== '/products' ? '?redirect=' . urlencode($redirect) : ''));
    }

    /** GET /forgot-password */
    public function showForgotPassword(): void
    {
        render('auth/forgot_password', [
            'title'  => 'Mot de passe oublié',
            'errors' => [],
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Connexion', 'url' => '/login'],
                ['label' => 'Mot de passe oublié'],
            ],
        ]);
    }

    /** POST /forgot-password */
    public function forgotPassword(): void
    {
        $email = input('email');
        $errors = [];

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }

        if ($errors !== []) {
            set_old('forgot_password', ['email' => $email]);
            render('auth/forgot_password', [
                'title'  => 'Mot de passe oublié',
                'errors' => $errors,
                'crumbs' => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Connexion', 'url' => '/login'],
                    ['label' => 'Mot de passe oublié'],
                ],
            ]);
            return;
        }

        if (password_reset_is_limited($email)) {
            set_flash('error', 'Trop de demandes de réinitialisation. Réessayez plus tard.');
            set_old('forgot_password', ['email' => $email]);
            render('auth/forgot_password', [
                'title'  => 'Mot de passe oublié',
                'errors' => [],
                'crumbs' => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Connexion', 'url' => '/login'],
                    ['label' => 'Mot de passe oublié'],
                ],
            ]);
            return;
        }

        password_reset_record_request($email);

        $user = AuthModel::findByEmail($email);
        $knownId = ($user !== null && (int) $user['estvalid'] === 1) ? (int) $user['id'] : 0;
        audit_log('password_reset_requested', $knownId, 'user', $knownId > 0 ? $knownId : null, [
            'email'  => audit_mask_email($email),
            'compte' => $knownId > 0 ? 'connu' : 'inconnu',
        ]);
        if ($user !== null && (int) $user['estvalid'] === 1) {
            $ip = (string) (Flight::request()->ip ?? ($_SERVER['REMOTE_ADDR'] ?? ''));
            $token = PasswordResetModel::createForUser((int) $user['id'], $ip !== '' ? $ip : null);
            $link = app_base_url() . '/reset-password?token=' . urlencode($token);
            send_password_reset_link((string) $user['email'], $link);
        }

        clear_old('forgot_password');
        // Message identique que le compte existe ou non.
        set_flash('success', 'Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.');
        Flight::redirect('/login');
    }

    /** GET /reset-password */
    public function showResetPassword(): void
    {
        $token = trim((string) (Flight::request()->query['token'] ?? ''));
        $reset = $token !== '' ? PasswordResetModel::findValidByToken($token) : null;

        if ($reset === null) {
            render('auth/reset_password_invalid', [
                'title'  => 'Lien invalide',
                'crumbs' => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Connexion', 'url' => '/login'],
                    ['label' => 'Réinitialisation'],
                ],
            ]);
            return;
        }

        render('auth/reset_password', [
            'title'  => 'Nouveau mot de passe',
            'errors' => [],
            'token'  => $token,
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Connexion', 'url' => '/login'],
                ['label' => 'Réinitialisation'],
            ],
        ]);
    }

    /** POST /reset-password */
    public function resetPassword(): void
    {
        $token = trim((string) ($_POST['token'] ?? ''));
        $password = (string) ($_POST['mot_de_passe'] ?? '');
        $confirm = (string) ($_POST['mot_de_passe_confirmation'] ?? '');
        $errors = [];

        $reset = $token !== '' ? PasswordResetModel::findValidByToken($token) : null;
        if ($reset === null) {
            set_flash('error', 'Ce lien de réinitialisation est invalide, expiré ou déjà utilisé.');
            Flight::redirect('/forgot-password');
            return;
        }

        if (mb_strlen($password) < 8) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($confirm === '' || $password !== $confirm) {
            $errors['mot_de_passe_confirmation'] = 'La confirmation du mot de passe ne correspond pas.';
        }

        if ($errors !== []) {
            render('auth/reset_password', [
                'title'  => 'Nouveau mot de passe',
                'errors' => $errors,
                'token'  => $token,
                'crumbs' => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Connexion', 'url' => '/login'],
                    ['label' => 'Réinitialisation'],
                ],
            ]);
            return;
        }

        AuthModel::updatePassword((int) $reset['user_id'], password_hash($password, PASSWORD_DEFAULT));
        PasswordResetModel::markUsed((int) $reset['id']);
        PasswordResetModel::invalidateActiveForUser((int) $reset['user_id']);
        audit_log('password_reset_completed', (int) $reset['user_id'], 'user', (int) $reset['user_id'], [
            'email' => audit_mask_email((string) ($reset['email'] ?? '')),
        ]);

        if (isset($reset['email'])) {
            password_reset_clear_requests((string) $reset['email']);
        }

        session_regenerate_id(true);
        unset($_SESSION['user']);

        set_flash('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
        Flight::redirect('/login');
    }

    /** GET /verify-email */
    public function verifyEmail(): void
    {
        $token = trim((string) (Flight::request()->query['token'] ?? ''));
        $row = $token !== '' ? EmailVerificationModel::findValidByToken($token) : null;

        if ($row === null) {
            set_flash('error', 'Lien de vérification invalide, expiré ou déjà utilisé.');
            Flight::redirect('/login');
            return;
        }

        $userId = (int) $row['user_id'];
        $isEmailChange = !empty($row['pending_email']) && $row['email'] === $row['pending_email'];
        $maskedEmail = audit_mask_email((string) $row['email']);
        $ok = EmailVerificationModel::confirm($row);
        if (!$ok) {
            set_flash('error', 'Lien de vérification invalide.');
            Flight::redirect('/login');
            return;
        }

        audit_log('email_verified', $userId, 'user', $userId, [
            'email' => $maskedEmail,
            'type'  => $isEmailChange ? 'changement_adresse' : 'inscription',
        ]);

        // Si l'utilisateur est connecté, mettre à jour son email en session.
        if (isset($_SESSION['user']) && (int) $_SESSION['user']['id'] === $userId) {
            $fresh = UserModel::findById($userId);
            if ($fresh !== null) {
                $_SESSION['user']['email'] = $fresh['email'];
            }
            set_flash('success', 'Adresse e-mail vérifiée.');
            Flight::redirect('/profile/email');
            return;
        }

        set_flash('success', 'Adresse e-mail vérifiée. Vous pouvez vous connecter.');
        Flight::redirect('/login');
    }

    /** GET /verify-email/resend */
    public function showResendVerification(): void
    {
        render('auth/resend_verification', [
            'title'  => 'Renvoyer le lien de vérification',
            'errors' => [],
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Connexion', 'url' => '/login'],
                ['label' => 'Vérification e-mail'],
            ],
        ]);
    }

    /** POST /verify-email/resend */
    public function resendVerification(): void
    {
        $email = input('email');
        $errors = [];
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }

        if ($errors !== []) {
            set_old('resend_verification', ['email' => $email]);
            render('auth/resend_verification', [
                'title'  => 'Renvoyer le lien de vérification',
                'errors' => $errors,
                'crumbs' => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Connexion', 'url' => '/login'],
                    ['label' => 'Vérification e-mail'],
                ],
            ]);
            return;
        }

        $user = AuthModel::findByEmail($email);
        if ($user !== null && (int) $user['estvalid'] === 1 && empty($user['email_verified_at'])) {
            $token = EmailVerificationModel::createForUser((int) $user['id'], (string) $user['email']);
            $link = app_base_url() . '/verify-email?token=' . urlencode($token);
            send_email_verification_link((string) $user['email'], $link);
            audit_log('email_verification_sent', (int) $user['id'], 'user', (int) $user['id'], [
                'email'  => audit_mask_email((string) $user['email']),
                'raison' => 'renvoi',
            ]);
        }

        clear_old('resend_verification');
        set_flash('success', 'Si un compte non vérifié correspond à cette adresse, un nouveau lien a été envoyé.');
        Flight::redirect('/login');
    }

    /** GET /dev/mailbox - simulation locale des e-mails */
    public function mailbox(): void
    {
        $file = dirname(__DIR__, 2) . '/storage/logs/mail.log';
        $mails = [];
        if (is_file($file)) {
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $mails = array_reverse(array_slice($lines, -30));
        }

        render('auth/mailbox', [
            'title' => 'Boîte mail (simulation)',
            'mails' => $mails,
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Boîte mail (simulation)'],
            ],
        ]);
    }
}
