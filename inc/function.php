<?php
/**
 * Shared helpers: output escaping, URLs, CSRF, flash messages, auth,
 * validation, rate limiting and error pages.
 */

// ---------------------------------------------------------------------------
// Output
// ---------------------------------------------------------------------------

/** Escape a value for HTML output (text and attributes). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL path of the application root ('' when served at the domain root). */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $root   = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $script = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if ($script !== '' && str_starts_with($script, $root . '/')) {
        $rel = substr(dirname($script), strlen($root)); // '' or '/admin'
        if ($rel !== '' && str_ends_with($dir, $rel)) {
            $dir = substr($dir, 0, -strlen($rel));
        }
    }
    return $base = $dir;
}

/** Root-relative URL of a page or asset of the application. */
function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit();
}

/** French date, e.g. "4 mars 2025". */
function date_fr(DateTimeInterface|string|null $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $d = $date instanceof DateTimeInterface ? $date : new DateTimeImmutable($date);
    $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet',
               'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    return $d->format('j') . ' ' . $months[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
}

/** Human label of a booster interval stored in months. */
function delay_label(int $months): string
{
    if ($months <= 0) {
        return 'Pas de rappel';
    }
    if ($months % 12 === 0) {
        $years = intdiv($months, 12);
        return 'Tous les ' . ($years === 1 ? 'ans' : $years . ' ans');
    }
    return 'Tous les ' . $months . ' mois';
}

// ---------------------------------------------------------------------------
// Validation
// ---------------------------------------------------------------------------

/** Trimmed string from the request, never an array. */
function input(string $key, ?array $source = null): string
{
    $source ??= $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function ValidationText(array $errors, string $data, string $key, int $min, int $max): array
{
    if ($data !== '') {
        if (mb_strlen($data) < $min) {
            $errors[$key] = 'Min ' . $min . ' caractères';
        } elseif (mb_strlen($data) > $max) {
            $errors[$key] = 'Max ' . $max . ' caractères';
        }
    } else {
        $errors[$key] = 'Veuillez renseigner ce champ';
    }
    return $errors;
}

/** Validate an optional injection date (Y-m-d, not in the future). Returns an error or null. */
function validate_injection_date(string $date): ?string
{
    if ($date === '') {
        return null;
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if ($d === false || $d->format('Y-m-d') !== $date) {
        return 'Date invalide';
    }
    if ($d > new DateTimeImmutable('today')) {
        return 'La date ne peut pas être dans le futur';
    }
    if ($d < new DateTimeImmutable('1900-01-01')) {
        return 'Date invalide';
    }
    return null;
}

const PASSWORD_MIN_LENGTH = 8;

/** Validate a new password and its confirmation. Returns an error or null. */
function validate_new_password(string $password, string $confirm): ?string
{
    if ($password === '' || $confirm === '') {
        return 'Veuillez renseigner vos mots de passe';
    }
    if ($password !== $confirm) {
        return 'Les mots de passe ne sont pas identiques';
    }
    if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
        return 'Min ' . PASSWORD_MIN_LENGTH . ' caractères';
    }
    if (strlen($password) > 72) {
        return 'Max 72 caractères';
    }
    return null;
}

// ---------------------------------------------------------------------------
// Session, CSRF and flash messages
// ---------------------------------------------------------------------------

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = ($_SERVER['HTTPS'] ?? '') === 'on'
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('healthbook');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_path() . '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stop the request unless it is a POST carrying the session's CSRF token. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(400, 'Formulaire expiré', 'Votre session a expiré ou le formulaire est invalide. Rechargez la page et réessayez.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return list<array{type:string,message:string}> */
function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---------------------------------------------------------------------------
// Authentication
// ---------------------------------------------------------------------------

/** Logged-in user, re-read from the database on every request (role/status may change). */
function current_user(): ?array
{
    global $pdo;
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    $id = $_SESSION['user_id'] ?? null;
    if ($id && isset($pdo)) {
        $query = $pdo->prepare('SELECT id, name, surname, email, role, status FROM users WHERE id = :id');
        $query->execute([':id' => $id]);
        $row = $query->fetch();
        if ($row && $row['status'] === 'actif') {
            $user = $row;
        } else {
            unset($_SESSION['user_id']);
        }
    }
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Connectez-vous pour accéder à votre carnet.');
        redirect('index.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = current_user();
    if (!$user) {
        redirect('index.php');
    }
    if ($user['role'] !== 'admin') {
        abort(403, 'Accès refusé', 'Cette page est réservée aux administrateurs.');
    }
    return $user;
}

/** In demo mode the shared demo accounts must stay usable by every visitor. */
function is_protected_demo_account(array $user): bool
{
    global $config;
    return $config['app']['demo'] && in_array(strtolower($user['email']), $config['app']['demo_accounts'], true);
}

// ---------------------------------------------------------------------------
// Rate limiting (database counter)
// ---------------------------------------------------------------------------

function client_ip(): string
{
    $header = getenv('TRUSTED_PROXY_IP_HEADER'); // e.g. CF-Connecting-IP behind Cloudflare
    if ($header) {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $header));
        if (!empty($_SERVER[$key]) && filter_var($_SERVER[$key], FILTER_VALIDATE_IP)) {
            return $_SERVER[$key];
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'cli';
}

/** True when $key was hit at least $max times during the last $seconds. */
function too_many_attempts(string $key, int $max, int $seconds): bool
{
    global $pdo;
    $query = $pdo->prepare('SELECT COUNT(*) FROM rate_limits WHERE rl_key = :k AND hit_at > (NOW() - INTERVAL :s SECOND)');
    $query->bindValue(':k', hash('sha256', $key));
    $query->bindValue(':s', $seconds, PDO::PARAM_INT);
    $query->execute();
    return (int) $query->fetchColumn() >= $max;
}

function hit_attempt(string $key): void
{
    global $pdo;
    $pdo->prepare('INSERT INTO rate_limits (rl_key, hit_at) VALUES (:k, NOW())')->execute([':k' => hash('sha256', $key)]);
    if (random_int(1, 50) === 1) {
        $pdo->exec('DELETE FROM rate_limits WHERE hit_at < (NOW() - INTERVAL 1 DAY)');
    }
}

function clear_attempts(string $key): void
{
    global $pdo;
    $pdo->prepare('DELETE FROM rate_limits WHERE rl_key = :k')->execute([':k' => hash('sha256', $key)]);
}

// ---------------------------------------------------------------------------
// Errors
// ---------------------------------------------------------------------------

/** Render the error page and stop. */
function abort(int $code, string $title = '', string $message = ''): never
{
    global $config, $pdo; // used by the page header
    $defaults = [
        400 => ['Requête invalide', 'La requête envoyée est invalide.'],
        403 => ['Accès refusé', "Vous n'avez pas accès à cette page."],
        404 => ['Page introuvable', "La page demandée n'existe pas ou a été déplacée."],
        429 => ['Trop de tentatives', 'Veuillez patienter quelques minutes avant de réessayer.'],
        500 => ['Erreur interne', 'Une erreur inattendue est survenue. Réessayez dans un instant.'],
        503 => ['Service indisponible', 'La base de données est momentanément indisponible. Réessayez dans un instant.'],
    ];
    $errorCode    = $code;
    $errorTitle   = $title !== '' ? $title : ($defaults[$code][0] ?? 'Erreur');
    $errorMessage = $message !== '' ? $message : ($defaults[$code][1] ?? '');
    if (!headers_sent()) {
        http_response_code($code);
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    require __DIR__ . '/error-page.php';
    exit();
}
