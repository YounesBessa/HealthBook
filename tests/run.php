<?php
/**
 * Small dependency-free tests for the reminder and validation helpers.
 *   php tests/run.php
 *   docker compose -f compose.demo.yaml exec app php tests/run.php
 */
declare(strict_types=1);
require __DIR__ . '/../inc/function.php';
require __DIR__ . '/../inc/reminders.php';
date_default_timezone_set('Europe/Paris');

$failures = 0;
function check(bool $condition, string $label): void
{
    global $failures;
    echo ($condition ? 'ok   ' : 'FAIL ') . $label . PHP_EOL;
    $failures += $condition ? 0 : 1;
}

$today = new DateTimeImmutable('2026-06-15');

$s = reminder_state(null, 12, $today);
check($s['status'] === 'missing', 'no injection date -> missing');

$s = reminder_state('2010-01-01', 0, $today);
check($s['status'] === 'none' && $s['due'] === null, 'delay 0 -> no booster');

$s = reminder_state('2025-05-01', 12, $today);
check($s['status'] === 'overdue' && $s['due']->format('Y-m-d') === '2026-05-01' && $s['days'] === -45, 'yearly booster 45 days late -> overdue');

$s = reminder_state('2025-07-01', 12, $today);
check($s['status'] === 'soon' && $s['days'] === 16, 'due in 16 days -> soon');

$s = reminder_state('2025-06-15', 12, $today);
check($s['status'] === 'soon' && $s['days'] === 0, 'due today -> soon, 0 days');

$s = reminder_state('2007-01-10', 240, $today);
check($s['status'] === 'ok' && $s['due']->format('Y-m-d') === '2027-01-10', '20-year booster -> ok, due 2027-01-10');

check(str_contains(reminder_text(reminder_state('2025-05-01', 12, $today)), 'en retard depuis 45 jours'), 'overdue text');
check(delay_label(0) === 'Pas de rappel' && delay_label(12) === 'Tous les ans' && delay_label(240) === 'Tous les 20 ans' && delay_label(6) === 'Tous les 6 mois', 'delay labels');

check(validate_injection_date('') === null, 'empty injection date is allowed');
check(validate_injection_date('2020-02-30') !== null, 'impossible date rejected');
check(validate_injection_date('2999-01-01') !== null, 'future date rejected');
check(validate_injection_date(date('Y-m-d')) === null, 'today accepted');

check(validate_new_password('abc', 'abc') !== null, 'short password rejected');
check(validate_new_password('long-enough', 'different!!') !== null, 'mismatch rejected');
check(validate_new_password('long-enough', 'long-enough') === null, 'valid password accepted');

check(e('<script>"x"</script>') === '&lt;script&gt;&quot;x&quot;&lt;/script&gt;', 'e() escapes HTML and quotes');
check(date_fr('2026-08-03') === '3 août 2026', 'French date');

echo $failures === 0 ? "All tests passed.\n" : "$failures test(s) failed.\n";
exit($failures === 0 ? 0 : 1);
