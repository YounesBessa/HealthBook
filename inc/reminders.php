<?php
/**
 * Booster reminders.
 *
 * vaccins.delay is the booster interval in months (0 = no booster).
 * Next due date = last injection date + delay.
 */

const REMINDER_SOON_DAYS = 60;

/**
 * Reminder state of one vaccine of a user.
 *
 * @return array{status:string, due:?DateTimeImmutable, days:?int}
 *   status: 'missing' (no injection date), 'none' (no booster), 'overdue',
 *           'soon' (due within REMINDER_SOON_DAYS days) or 'ok'
 */
function reminder_state(?string $injectionDate, int $delayMonths, ?DateTimeImmutable $today = null): array
{
    $today ??= new DateTimeImmutable('today');
    if ($injectionDate === null || $injectionDate === '') {
        return ['status' => 'missing', 'due' => null, 'days' => null];
    }
    if ($delayMonths <= 0) {
        return ['status' => 'none', 'due' => null, 'days' => null];
    }
    $due  = (new DateTimeImmutable($injectionDate))->modify('+' . $delayMonths . ' months');
    $days = (int) $today->diff($due)->format('%r%a');
    $status = $days < 0 ? 'overdue' : ($days <= REMINDER_SOON_DAYS ? 'soon' : 'ok');
    return ['status' => $status, 'due' => $due, 'days' => $days];
}

/** Vaccines of a user with their reminder state, most urgent first. */
function user_vaccines(PDO $pdo, int $userId): array
{
    $query = $pdo->prepare(
        'SELECT uv.id_vaccin, uv.date_vaccin, v.name, v.description, v.delay
           FROM user_vaccin uv
           JOIN vaccins v ON v.id = uv.id_vaccin
          WHERE uv.id_user = :user AND v.status = :status
          ORDER BY v.name'
    );
    $query->execute([':user' => $userId, ':status' => 'actif']);
    $rows = $query->fetchAll();

    $order = ['overdue' => 0, 'soon' => 1, 'missing' => 2, 'ok' => 3, 'none' => 4];
    foreach ($rows as &$row) {
        $row['reminder'] = reminder_state($row['date_vaccin'], (int) $row['delay']);
    }
    unset($row);
    usort($rows, static function (array $a, array $b) use ($order): int {
        return [$order[$a['reminder']['status']], $a['reminder']['days'] ?? PHP_INT_MAX]
           <=> [$order[$b['reminder']['status']], $b['reminder']['days'] ?? PHP_INT_MAX];
    });
    return $rows;
}

/** Only the vaccines that need attention (overdue or due soon). */
function pending_reminders(array $userVaccines): array
{
    return array_values(array_filter(
        $userVaccines,
        static fn (array $v): bool => in_array($v['reminder']['status'], ['overdue', 'soon'], true)
    ));
}

/** Short French sentence describing a reminder. */
function reminder_text(array $reminder): string
{
    return match ($reminder['status']) {
        'overdue' => 'Rappel en retard depuis ' . days_label(-$reminder['days']) . ' (prévu le ' . date_fr($reminder['due']) . ')',
        'soon'    => $reminder['days'] === 0
            ? "Rappel à faire aujourd'hui"
            : 'Rappel dans ' . days_label($reminder['days']) . ' (le ' . date_fr($reminder['due']) . ')',
        'ok'      => 'Prochain rappel le ' . date_fr($reminder['due']),
        'none'    => 'Pas de rappel nécessaire',
        default   => "Date d'injection à renseigner",
    };
}

function days_label(int $days): string
{
    if ($days >= 60) {
        $months = intdiv($days, 30);
        return $months . ' mois';
    }
    return $days . ' jour' . ($days > 1 ? 's' : '');
}
