<?php
/**
 * E-mail each user a digest of their overdue and upcoming boosters.
 * Meant for a weekly cron job, e.g.:
 *
 *   0 8 * * 1  php /var/www/html/bin/send-reminders.php
 *
 * Options: --days=N (horizon for "upcoming", default 30), --dry-run (print only).
 * In demo mode (or MAIL_TRANSPORT=log) the e-mails are written to storage/mail.log.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/../inc/app.php';

$options = getopt('', ['days::', 'dry-run']);
$days = max(1, (int) ($options['days'] ?? 30));
$dryRun = isset($options['dry-run']);

$users = $pdo->query("SELECT id, surname, email FROM users WHERE status = 'actif' ORDER BY id")->fetchAll();
$sent = 0;
foreach ($users as $user) {
    $due = array_filter(
        user_vaccines($pdo, (int) $user['id']),
        static fn (array $v): bool => $v['reminder']['status'] === 'overdue'
            || ($v['reminder']['status'] === 'soon' && $v['reminder']['days'] <= $days)
    );
    if (!$due) {
        continue;
    }
    $lines = array_map(static fn (array $v): string => '- ' . $v['name'] . ' : ' . reminder_text($v['reminder']), $due);
    $body = "Bonjour {$user['surname']},\n\n"
        . "Voici les rappels de vaccins à prévoir :\n\n" . implode("\n", $lines) . "\n\n"
        . "Pensez à mettre à jour la date d'injection dans votre carnet après votre rendez-vous :\n"
        . $config['app']['url'] . "/profil.php\n\n"
        . "L'équipe HealthBook";

    if ($dryRun) {
        echo "--- {$user['email']}\n$body\n\n";
        continue;
    }
    $result = send_mail($user['email'], 'HealthBook : vos rappels de vaccination', $body);
    echo "{$user['email']}: " . count($due) . " reminder(s), $result\n";
    $sent++;
}
echo "Done: $sent user(s) notified" . ($dryRun ? ' (dry run)' : '') . ".\n";
