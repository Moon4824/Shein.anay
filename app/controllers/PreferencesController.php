<?php

namespace app\controllers;

use app\models\UserPreferenceModel;
use Flight;

class PreferencesController
{
    /** GET /preferences — page des préférences (aussi utilisée en repli sans JS). */
    public function index(): void
    {
        $langue = (string) ($_SESSION['user']['langue'] ?? 'fr');
        if (!in_array($langue, ['fr', 'en'], true)) {
            $langue = 'fr';
        }
        $notifications = (int) ($_SESSION['user']['notifications'] ?? 1) === 1;

        render('preferences/index', [
            'title'         => 'Préférences',
            'langue'        => $langue,
            'notifications' => $notifications,
            'redirect'      => safe_redirect((string) ($_SERVER['REQUEST_URI'] ?? ''), '/products'),
            'crumbs'        => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Préférences'],
            ],
        ]);
    }

    /** POST /preferences — enregistre la langue et les notifications. */
    public function save(): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé.');
            Flight::redirect('/preferences');
            return;
        }

        $langue = (string) ($_POST['langue'] ?? 'fr');
        if (!in_array($langue, ['fr', 'en'], true)) {
            $langue = 'fr';
        }
        $notifications = isset($_POST['notifications']);

        UserPreferenceModel::save((int) $_SESSION['user']['id'], $langue, $notifications);
        $_SESSION['user']['langue'] = $langue;
        $_SESSION['user']['notifications'] = $notifications ? 1 : 0;
        unset($_SESSION['need_preferences']);

        set_flash('success', 'Préférences enregistrées.');
        Flight::redirect(safe_redirect((string) ($_POST['redirect'] ?? ''), '/products'));
    }

    /** POST /preferences/ignore — ferme la modale sans créer de ligne. */
    public function ignore(): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé.');
            Flight::redirect('/products');
            return;
        }

        unset($_SESSION['need_preferences']);
        Flight::redirect(safe_redirect((string) ($_POST['redirect'] ?? ''), '/products'));
    }

    /** POST /preferences/notifications/toggle — bascule depuis la nav bar. */
    public function toggleNotifications(): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé.');
            Flight::redirect('/products');
            return;
        }

        $userId = (int) $_SESSION['user']['id'];
        $preference = UserPreferenceModel::find($userId);
        $langue = $preference !== null
            ? (string) $preference['langue']
            : (string) ($_SESSION['user']['langue'] ?? 'fr');
        $current = $preference !== null
            ? (int) $preference['notifications']
            : (int) ($_SESSION['user']['notifications'] ?? 1);
        $next = $current === 1 ? 0 : 1;

        UserPreferenceModel::save($userId, $langue, $next === 1);
        $_SESSION['user']['notifications'] = $next;

        Flight::redirect(safe_redirect((string) ($_POST['redirect'] ?? ''), '/products'));
    }
}
