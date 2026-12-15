<?php

/** Échappe toute valeur affichée en HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Traduit un libellé principal avec la langue de la session (fr par défaut).
 * Les clés sont les libellés français : les contrôleurs n'ont pas à changer.
 * Si la clé est absente, on renvoie le libellé tel quel.
 */
function t(string $label): string
{
    static $texts = [];

    $lang = (string) ($_SESSION['user']['langue'] ?? 'fr');
    if (!in_array($lang, ['fr', 'en'], true)) {
        $lang = 'fr';
    }
    if (!array_key_exists($lang, $texts)) {
        $file = __DIR__ . '/lang/' . $lang . '.php';
        $loaded = is_file($file) ? require $file : [];
        $texts[$lang] = is_array($loaded) ? $loaded : [];
    }

    return (string) ($texts[$lang][$label] ?? $label);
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

/** Réaffiche la valeur précédemment saisie après une erreur (préfixée par formulaire). */
function old(string $key, string $form = '', string $default = ''): string
{
    $value = $form !== ''
        ? ($_SESSION['old'][$form][$key] ?? $default)
        : ($_SESSION['old'][$key] ?? $default);

    return e((string) $value);
}

/** Enregistre les valeurs saisies pour un formulaire donné. */
function set_old(string $form, array $data): void
{
    $_SESSION['old'][$form] = $data;
}

/**
 * Enregistre une image produit uploadée.
 * Retourne [url, erreur].
 */
function store_product_image(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['', ''];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['', 'Erreur lors de l’envoi du fichier image.'];
    }

    $maxSize = 5 * 1024 * 1024;
    if ((int) ($file['size'] ?? 0) > $maxSize) {
        return ['', 'Image trop volumineuse (max 5 Mo).'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $original = (string) ($file['name'] ?? '');
    $ext = strtolower((string) pathinfo($original, PATHINFO_EXTENSION));
    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    if (!isset($allowed[$ext])) {
        return ['', 'Format image non autorisé (jpg, png, webp).'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $tmp) : '';
    if ($finfo) {
        finfo_close($finfo);
    }
    if (!in_array($mime, $allowed, true)) {
        return ['', 'Le fichier envoyé n’est pas une image valide.'];
    }

    $config = Flight::get('config')['app'] ?? [];
    $dir = (string) ($config['product_upload_directory'] ?? (dirname(__DIR__) . '/public/assets/images/products'));
    $urlBase = (string) ($config['product_upload_url'] ?? '/assets/images/products');
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        return ['', 'Impossible d’enregistrer l’image.'];
    }

    return [rtrim($urlBase, '/') . '/' . $name, ''];
}

/** Supprime les valeurs saisies d'un formulaire donné. */
function clear_old(string $form): void
{
    unset($_SESSION['old'][$form]);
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

/** Nombre d'articles dans le panier (session). */
function cart_count(): int
{
    $count = 0;
    foreach ($_SESSION['cart'] ?? [] as $qty) {
        $count += max(0, (int) $qty);
    }
    return $count;
}

/** Libellé français d'un statut de commande. */
function order_status_label(string $status): string
{
    return match ($status) {
        'draft'     => 'Brouillon',
        'pending'   => 'En attente',
        'validated' => 'Validée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
        default     => $status,
    };
}

/** URL de redirection sûre (chemin local uniquement). */
function safe_redirect(string $value, string $fallback = '/products'): string
{
    $value = trim($value);
    if ($value === '' || !str_starts_with($value, '/') || str_starts_with($value, '//')) {
        return $fallback;
    }
    return $value;
}

/** Rend une vue dans le layout principal (header + contenu + footer). */
function render(string $view, array $data = []): void
{
    $data['body'] = Flight::view()->fetch($view, $data);
    Flight::render('layout', $data);
}

/** Petite icône SVG inline (pas d'emoji, pas de dépendance externe). */
function icon(string $name, string $class = 'icon'): string
{
    $icons = [
        'user'    => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg>',
        'lock'    => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 1 1 8 0v4"/></svg>',
        'search'  => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
        'cart'    => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 2-1.6L20 8H7"/></svg>',
        'package' => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3 4 7.5 12 12l8-4.5L12 3Z"/><path d="M4 7.5V16l8 5 8-5V7.5"/><path d="M12 12v9"/></svg>',
        'product' => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20.38 3.46 16 2 12 5.5 8 2 3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v8a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-8h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23Z"/></svg>',
        'image'   => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m21 16-5.2-5.2a1 1 0 0 0-1.42 0L7 18"/></svg>',
        'check'   => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>',
        'error'   => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/></svg>',
        'warning' => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 9v4"/><path d="M12 16h.01"/></svg>',
        'clock'   => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>',
        'bell'    => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>',
        'bell_off' => '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/><path d="M3 3l18 18"/></svg>',
    ];

    $svg = $icons[$name] ?? $icons['image'];
    return '<span class="' . e($class) . '">' . $svg . '</span>';
}

/** Appele apres une connexion reussie. */
function login_clear_failures(): void
{
    unset($_SESSION['login_failed']);
}

/** Anti-abus mot de passe oublié (session, par adresse). */
function password_reset_is_limited(string $email): bool
{
    $key = mb_strtolower(trim($email));
    $entry = $_SESSION['password_reset_requests'][$key] ?? null;
    if (!is_array($entry)) {
        return false;
    }
    $count = (int) ($entry['count'] ?? 0);
    $first = (int) ($entry['first_at'] ?? 0);
    if ($first <= 0 || (time() - $first) > 900) {
        unset($_SESSION['password_reset_requests'][$key]);
        return false;
    }
    return $count >= 3;
}

function password_reset_record_request(string $email): void
{
    $key = mb_strtolower(trim($email));
    $entry = $_SESSION['password_reset_requests'][$key] ?? ['count' => 0, 'first_at' => time()];
    $first = (int) ($entry['first_at'] ?? time());
    if ((time() - $first) > 900) {
        $entry = ['count' => 0, 'first_at' => time()];
    }
    $entry['count'] = ((int) ($entry['count'] ?? 0)) + 1;
    $_SESSION['password_reset_requests'][$key] = $entry;
}

function password_reset_clear_requests(string $email): void
{
    $key = mb_strtolower(trim($email));
    unset($_SESSION['password_reset_requests'][$key]);
}

/** Simulation d'envoi e-mail (lien écrit dans storage/logs/mail.log). */
function send_password_reset_link(string $email, string $link): void
{
    $dir = __DIR__ . '/../storage/logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] PASSWORD_RESET to=' . $email . ' link=' . $link . PHP_EOL;
    file_put_contents($dir . '/mail.log', $line, FILE_APPEND | LOCK_EX);
}

function send_email_verification_link(string $email, string $link): void
{
    $dir = __DIR__ . '/../storage/logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] EMAIL_VERIFICATION to=' . $email . ' link=' . $link . PHP_EOL;
    file_put_contents($dir . '/mail.log', $line, FILE_APPEND | LOCK_EX);
}

function app_base_url(): string
{
    $request = Flight::request();
    $scheme = (!empty($request->scheme) ? $request->scheme : 'http');
    $host = $request->host ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
    return $scheme . '://' . $host;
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

/**
 * Écrit une ligne dans le journal des actions sensibles.
 * Un seul point d'entrée pour éviter les oublis : les contrôleurs appellent
 * audit_log() avec le minimum de contexte, et ce helper refuse les clés
 * sensibles (mot de passe, jeton, CSRF, etc.) avant l'insertion.
 *
 * $userId = null utilise l'utilisateur connecté ; passer 0 force un user_id
 * NULL (connexion échouée sur une adresse inconnue, par exemple).
 */
function audit_log(
    string $action,
    ?int $userId = null,
    ?string $targetType = null,
    ?int $targetId = null,
    array|string $details = []
): void {
    $sessionId = (int) ($_SESSION['user']['id'] ?? 0);
    $resolvedId = $userId ?? ($sessionId > 0 ? $sessionId : null);
    if ($resolvedId === 0) {
        $resolvedId = null;
    }

    $ip = filter_var((string) ($_SERVER['REMOTE_ADDR'] ?? ''), FILTER_VALIDATE_IP);
    $userAgent = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    if (!is_array($details)) {
        $details = ['info' => $details];
    }

    // Liste de refus : même si un appelant passe $_POST par erreur, aucun
    // secret ne part dans le journal.
    $forbidden = [
        'password', 'motdepasse', 'motdepasse1', 'pwd', 'token',
        'csrf', 'secret', 'hash', 'authorization', 'key', 'cle', 'newpassword',
    ];
    $safe = [];
    foreach ($details as $key => $value) {
        $normalized = strtolower((string) preg_replace('/[^a-z0-9]/i', '', (string) $key));
        if (in_array($normalized, $forbidden, true)
            || is_array($value)
            || is_object($value)
            || $value === null) {
            continue;
        }
        $safe[mb_substr((string) $key, 0, 40)] = mb_substr((string) $value, 0, 120);
    }

    $json = $safe === []
        ? null
        : json_encode($safe, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    try {
        \app\models\AuditLogModel::record([
            'user_id'    => $resolvedId,
            'action'     => $action,
            'target_type' => $targetType,
            'target_id'  => $targetId,
            'details'    => $json === false ? null : $json,
            'ip'         => $ip === false ? null : $ip,
            'user_agent' => $userAgent,
        ]);
    } catch (\Throwable $error) {
        // Un problème d'audit ne doit jamais empêcher l'action métier.
        error_log('Échec de l’écriture du journal d’audit : ' . $action);
    }
}

/** Adresse e-mail masquée pour le journal (jamais l'adresse complète). */
function audit_mask_email(string $email): string
{
    $parts = explode('@', $email, 2);
    if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
        return '***';
    }

    return mb_substr($parts[0], 0, 1) . '***@' . $parts[1];
}
