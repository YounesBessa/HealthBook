<?php
/**
 * Outgoing e-mail.
 *
 * - MAIL_TRANSPORT=smtp: sent with PHPMailer (installed with `composer install`).
 * - MAIL_TRANSPORT=log, or demo mode: the message is appended to storage/mail.log
 *   and nothing leaves the server.
 */

const MAIL_LOG = __DIR__ . '/../storage/mail.log';

/**
 * @return string 'sent', 'logged' (not sent: demo/log transport) or 'failed'
 */
function send_mail(string $to, string $subject, string $body): string
{
    global $config;
    $mail = $config['mail'];

    if ($config['app']['demo'] || $mail['transport'] !== 'smtp') {
        log_mail($to, $subject, $body);
        return 'logged';
    }

    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!is_file($autoload)) {
        error_log('[HealthBook] MAIL_TRANSPORT=smtp but PHPMailer is not installed (run composer install).');
        return 'failed';
    }
    require_once $autoload;

    try {
        $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host     = $mail['host'];
        $mailer->Port     = $mail['port'];
        $mailer->CharSet  = 'UTF-8';
        if ($mail['username'] !== '') {
            $mailer->SMTPAuth = true;
            $mailer->Username = $mail['username'];
            $mailer->Password = $mail['password'];
        }
        if ($mail['encryption'] === 'ssl') {
            $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($mail['encryption'] === 'tls') {
            $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mailer->SMTPAutoTLS = false;
        }
        $mailer->setFrom($mail['from'], $mail['from_name']);
        $mailer->addAddress($to);
        $mailer->Subject = $subject;
        $mailer->Body    = $body;
        $mailer->send();
        return 'sent';
    } catch (Throwable $e) {
        error_log('[HealthBook] Mail to ' . $to . ' failed: ' . $e->getMessage());
        return 'failed';
    }
}

function log_mail(string $to, string $subject, string $body): void
{
    $entry = sprintf("=== %s\nTo: %s\nSubject: %s\n\n%s\n\n", date('c'), $to, $subject, $body);
    if (@file_put_contents(MAIL_LOG, $entry, FILE_APPEND | LOCK_EX) === false) {
        error_log('[HealthBook] Could not write ' . MAIL_LOG . "\n" . $entry);
    }
}
