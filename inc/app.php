<?php
/**
 * Bootstrap included at the top of every page: configuration, error handling,
 * session, helpers and database connection.
 */
declare(strict_types=1);

$config = require(file_exists(__DIR__ . '/config.php') ? __DIR__ . '/config.php' : __DIR__ . '/config.example.php');

date_default_timezone_set(getenv('TZ') ?: 'Europe/Paris');
mb_internal_encoding('UTF-8');

ini_set('display_errors', $config['app']['debug'] ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require __DIR__ . '/function.php';

// Any uncaught error ends on the generic error page (details go to the PHP error log).
set_exception_handler(static function (Throwable $e) use ($config): void {
    error_log('[HealthBook] ' . $e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }
    $message = $config['app']['debug'] ? $e->getMessage() : '';
    abort($e instanceof PDOException ? 503 : 500, '', $message);
});

if (PHP_SAPI !== 'cli') {
    start_session();
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}

require __DIR__ . '/pdo.php';
require __DIR__ . '/mail.php';
require __DIR__ . '/reminders.php';
