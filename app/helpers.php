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
