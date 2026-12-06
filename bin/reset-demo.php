<?php
/**
 * Wipe the database and reload the schema and demo data.
 *
 *   php bin/reset-demo.php
 *   docker compose -f compose.demo.yaml exec app php bin/reset-demo.php   (nightly cron)
 *
 * Refuses to run unless APP_DEMO=1 or --force is given.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/../inc/app.php';

if (!$config['app']['demo'] && !in_array('--force', $argv, true)) {
    fwrite(STDERR, "Not in demo mode (APP_DEMO=1). Use --force to wipe this database anyway.\n");
    exit(1);
}

foreach (['01_schema.sql', '02_seed.sql'] as $file) {
    $sql = file_get_contents(__DIR__ . '/../database/' . $file);
    // Statements end with ";" at the end of a line; comments are skipped.
    $statements = preg_split('/;\s*\n/', preg_replace('/^--.*$/m', '', $sql));
    foreach ($statements as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
    echo "Loaded database/$file\n";
}

// Logged e-mails belong to the previous demo session.
@file_put_contents(MAIL_LOG, '');
echo "Demo data reset.\n";
