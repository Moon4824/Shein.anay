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
