<?php

namespace app\controllers;

use app\models\AuthModel;
use app\models\EmailVerificationModel;
use app\models\UserModel;
use Flight;

class ProfileController
{
    private function notFound(): void
    {
        Flight::halt(404, Flight::view()->fetch('errors/404', [
            'title'  => 'Page introuvable',
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Erreur'],
            ],
        ]));
    }

    /** GET /profile */
    public function index(): void
    {
        $user = UserModel::find((int) $_SESSION['user']['id']);
        if ($user === null) { $this->notFound(); return; }

        render('profile/index', [
            'title'  => 'Mon profil',
            'user'   => $user,
            'role'   => (string) ($_SESSION['user']['role'] ?? ''),
            'errors' => [],
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Mon profil'],
            ],
        ]);
    }

    /** POST /profile : nom, prénom et e-mail, avec mot de passe actuel. */
    public function update(): void
    {
        $user = UserModel::find((int) $_SESSION['user']['id']);
        if ($user === null) { $this->notFound(); return; }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé.');
            Flight::redirect('/profile');
            return;
        }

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
        } elseif (UserModel::emailExists($data['email'], (int) $user['id'])) {
            $errors['email'] = 'Cette adresse est déjà utilisée.';
        }

        // Toute modification sensible exige le mot de passe actuel.
        $current = AuthModel::findByIdWithHash((int) $user['id']);
        if ($current === null
            || !password_verify((string) ($_POST['mot_de_passe_actuel'] ?? ''), (string) $current['mot_de_passe'])) {
            $errors['mot_de_passe_actuel'] = 'Mot de passe actuel incorrect.';
        }

        if ($errors !== []) {
            set_old('profile', $data);
            set_flash('error', 'Corrigez les champs indiqués.');
            render('profile/index', [
                'title'  => 'Mon profil',
                'user'   => $user,
                'role'   => (string) ($_SESSION['user']['role'] ?? ''),
                'errors' => $errors,
                'crumbs' => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Mon profil'],
                ],
            ]);
            return;
        }

        UserModel::updateProfile((int) $user['id'], $data);
        $_SESSION['user']['nom']    = $data['nom'];
        $_SESSION['user']['prenom'] = $data['prenom'];
        $_SESSION['user']['email']  = $data['email'];

        clear_old('profile');
        set_flash('success', 'Profil mis à jour.');
        Flight::redirect('/profile');
    }

    /** GET /profile/password */
    public function passwordForm(): void
    {
        render('profile/password', [
            'title'  => 'Changer mon mot de passe',
            'errors' => [],
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Mon profil', 'url' => '/profile'],
                ['label' => 'Mot de passe'],
            ],
        ]);
    }

    /** POST /profile/password */
    public function updatePassword(): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé.');
            Flight::redirect('/profile/password');
            return;
        }

        $current = AuthModel::findByIdWithHash((int) $_SESSION['user']['id']);
        $errors = [];

        if ($current === null
            || !password_verify((string) ($_POST['mot_de_passe_actuel'] ?? ''), (string) $current['mot_de_passe'])) {
            $errors['mot_de_passe_actuel'] = 'Mot de passe actuel incorrect.';
        }

        $newPassword = (string) ($_POST['mot_de_passe'] ?? '');
        if (mb_strlen($newPassword) < 8) {
            $errors['mot_de_passe'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if ($newPassword !== (string) ($_POST['confirmation'] ?? '')) {
            $errors['confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            set_flash('error', 'Corrigez les champs indiqués.');
            render('profile/password', [
                'title'  => 'Changer mon mot de passe',
                'errors' => $errors,
                'crumbs' => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Mon profil', 'url' => '/profile'],
                    ['label' => 'Mot de passe'],
                ],
            ]);
            return;
        }

        AuthModel::updatePassword((int) $_SESSION['user']['id'], password_hash($newPassword, PASSWORD_DEFAULT));
        session_regenerate_id(true); // invalide l'ancien identifiant de session
        set_flash('success', 'Mot de passe modifié.');
        Flight::redirect('/profile');
    }

    /** GET /profile/email */
    public function showEmail(): void
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) { Flight::redirect('/login'); return; }
        $full = UserModel::findById((int) $user['id']);

        render('profile/email', [
            'title' => 'Changer mon adresse e-mail',
            'user' => $full,
            'errors' => [],
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Mon profil', 'url' => '/profile'],
                ['label' => 'E-mail'],
            ],
        ]);
    }

    /** POST /profile/email */
    public function requestEmailChange(): void
    {
        $sessionUser = $_SESSION['user'] ?? null;
        if ($sessionUser === null) { Flight::redirect('/login'); return; }

        $user = UserModel::findById((int) $sessionUser['id']);
        if ($user === null) { Flight::redirect('/login'); return; }

        $newEmail = input('email');
        $password = (string) ($_POST['mot_de_passe'] ?? '');
        $errors = [];

        if ($newEmail === '' || filter_var($newEmail, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif (mb_strtolower($newEmail) === mb_strtolower((string) $user['email'])) {
            $errors['email'] = 'Cette adresse est déjà votre adresse actuelle.';
        } elseif (UserModel::emailExists($newEmail, (int) $user['id'])) {
            $errors['email'] = 'Cette adresse est déjà utilisée.';
        }

        $auth = AuthModel::findByIdWithHash((int) $user['id']);
        if ($auth === null || $password === '' || !password_verify($password, (string) $auth['mot_de_passe'])) {
            $errors['mot_de_passe'] = 'Mot de passe actuel incorrect.';
        }

        if ($errors !== []) {
            set_old('profile_email', ['email' => $newEmail]);
            render('profile/email', [
                'title' => 'Changer mon adresse e-mail',
                'user' => $user,
                'errors' => $errors,
                'crumbs' => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Mon profil', 'url' => '/profile'],
                    ['label' => 'E-mail'],
                ],
            ]);
            return;
        }

        // Ancienne adresse conservée ; la nouvelle est mise en attente jusqu'à confirmation.
        UserModel::setPendingEmail((int) $user['id'], $newEmail);
        $token = EmailVerificationModel::createForUser((int) $user['id'], $newEmail);
        $link = app_base_url() . '/verify-email?token=' . urlencode($token);
        send_email_verification_link($newEmail, $link);
        audit_log('email_change_requested', (int) $user['id'], 'user', (int) $user['id'], [
            'ancienne_email' => audit_mask_email((string) $user['email']),
            'nouvelle_email' => audit_mask_email($newEmail),
        ]);

        clear_old('profile_email');
        set_flash('success', 'Un lien de vérification a été envoyé à la nouvelle adresse. L’ancienne adresse reste active tant que la nouvelle n’est pas confirmée.');
        Flight::redirect('/profile/email');
    }
}
