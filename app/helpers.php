<?php

/** Échappe toute valeur affichée en HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Message flash affiché une seule fois, au prochain rendu. */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Récupère une valeur POST nettoyée. */
function input(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

/** Réaffiche la valeur précédemment saisie après une erreur. */
function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

/**
 * Vérifie le rôle d'un utilisateur.
 * $user : tableau $_SESSION['user'] (ou null si personne n'est connecté).
 * Les niveaux sont hiérarchiques : visiteur < utilisateur < gestionnaire < administrateur.
 * Un rôle inconnu ou une personne non connectée est toujours refusé.
 */
function has_role(?array $user, string $role): bool
{
    $ranks = [
        'visiteur'       => 0,
        'utilisateur'    => 1,
        'gestionnaire'   => 2,
        'administrateur' => 3,
    ];

    if (empty($user['id'])) {
        return false;
    }

    $current  = strtolower((string) ($user['role'] ?? 'visiteur'));
    $required = strtolower($role);

    return ($ranks[$current] ?? 0) >= ($ranks[$required] ?? 99);
}

/**
 * Raccourcis lisibles pour les vues : aucun parametre, l'utilisateur connecte
 * est lu directement dans la session. has_role() reste explicite (avec son
 * parametre $user) pour les middlewares et les tests.
 */
function is_visiteur(): bool
{
    return !has_role($_SESSION['user'] ?? null, 'utilisateur');
}

function is_utilisateur(): bool
{
    return has_role($_SESSION['user'] ?? null, 'utilisateur');
}

function is_gestionnaire(): bool
{
    return has_role($_SESSION['user'] ?? null, 'gestionnaire');
}

function is_admin(): bool
{
    return has_role($_SESSION['user'] ?? null, 'administrateur');
}

/**
 * Protection contre les tentatives de connexion repetees (5 essais / 1 min).
 * Le compteur vit dans la session : acceptable pour le projet, mais contournable
 * en supprimant le cookie (a documenter dans la note de recherche).
 */
function login_is_blocked(int $max = 5, int $window = 60): bool
{
    $failures = $_SESSION['login_failed'] ?? [];

    $failures = array_values(array_filter(
        $failures,
        static fn (int $time): bool => time() - $time < $window
    ));

    $_SESSION['login_failed'] = $failures;

    return count($failures) >= $max;
}

/**
 * Secondes restantes avant de pouvoir réessayer (0 si le blocage est levé).
 * Le blocage porte sur le plus ancien essai encore dans la fenêtre de 1 min.
 */
function login_blocked_for(int $max = 5, int $window = 60): int
{
    $failures = array_values(array_filter(
        $_SESSION['login_failed'] ?? [],
        static fn (int $time): bool => time() - $time < $window
    ));

    if (count($failures) < $max) {
        return 0;
    }

    return max(1, $window - (time() - min($failures)));
}

/** Enregistre un echec de connexion. */
function login_record_failure(): void
{
    $_SESSION['login_failed'][] = time();
}

/** Appele apres une connexion reussie. */
function login_clear_failures(): void
{
    unset($_SESSION['login_failed']);
}

/**
 * Jeton à usage unique anti double envoi.
 * Un jeton est généré à chaque affichage de formulaire et consommé au premier POST.
 * Le second clic (même formulaire, même jeton) est donc refusé.
 */
function form_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Purge des jetons expirés (1 heure).
    foreach ($_SESSION['form_tokens'] ?? [] as $token => $issuedAt) {
        if (time() - (int) $issuedAt > 3600) {
            unset($_SESSION['form_tokens'][$token]);
        }
    }

    $token = bin2hex(random_bytes(32));
    $_SESSION['form_tokens'][$token] = time();

    return $token;
}

/** Champ caché portant le jeton anti double envoi. */
function form_token_field(): string
{
    return '<input type="hidden" name="_form_token" value="' . e(form_token()) . '">';
}

/** Vérifie puis consomme le jeton : false si déjà utilisé, absent ou expiré. */
function consume_form_token(?string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE || !is_string($token) || $token === '') {
        return false;
    }

    if (!isset($_SESSION['form_tokens'][$token])) {
        return false;
    }

    unset($_SESSION['form_tokens'][$token]); // usage unique

    return true;
}
