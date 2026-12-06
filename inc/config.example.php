<?php
/**
 * Application configuration.
 *
 * Every value can be set with an environment variable (used by Docker, see
 * .env.example). For a local XAMPP/MAMP setup you can instead copy this file
 * to inc/config.php (ignored by git) and edit the defaults.
 */
$env = static function (string $key, string $default = ''): string {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
};

return [
    'db' => [
        'host'     => $env('DB_HOST', 'localhost'),
        'port'     => (int) $env('DB_PORT', '3306'),
        'name'     => $env('DB_NAME', 'sante_connecte'),
        'user'     => $env('DB_USER', 'root'),
        'password' => $env('DB_PASSWORD', ''),
    ],
    'app' => [
        // Public base URL, used to build the links sent by e-mail (no trailing slash).
        'url'   => rtrim($env('APP_URL', 'http://localhost:8000'), '/'),
        // Demo mode: e-mails are logged instead of sent, demo accounts are protected.
        'demo'  => $env('APP_DEMO', '0') === '1',
        // Show PHP errors in the page (never in production).
        'debug' => $env('APP_DEBUG', '0') === '1',
        // Accounts that cannot be deactivated or renamed in demo mode.
        'demo_accounts' => ['demo@example.com', 'admin@example.com'],
    ],
    'mail' => [
        // "smtp" sends with PHPMailer (composer install), "log" writes to storage/mail.log.
        'transport'  => $env('MAIL_TRANSPORT', 'log'),
        'host'       => $env('SMTP_HOST', 'localhost'),
        'port'       => (int) $env('SMTP_PORT', '587'),
        'username'   => $env('SMTP_USER', ''),
        'password'   => $env('SMTP_PASSWORD', ''),
        // "tls" (STARTTLS), "ssl" (implicit TLS) or "none" (e.g. a local Mailpit).
        'encryption' => $env('SMTP_ENCRYPTION', 'tls'),
        'from'       => $env('MAIL_FROM', 'no-reply@healthbook.local'),
        'from_name'  => $env('MAIL_FROM_NAME', 'HealthBook'),
    ],
];
