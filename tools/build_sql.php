<?php
/**
 * Builds database/portfolio.sql (schema + sample records) for import via phpMyAdmin or the mysql CLI.
 * Usage:  php tools/build_sql.php "<admin password>"
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit('CLI only.'); }
$pw = $argv[1] ?? '';
if (strlen($pw) < 10) { fwrite(STDERR, "Pass an admin password of at least 10 characters.\n"); exit(1); }
$root = dirname(__DIR__);
$hash = password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12]);
$schema = file_get_contents($root . '/database/schema.sql');
$seed = str_replace('__ADMIN_HASH__', $hash, file_get_contents($root . '/database/seed.sql'));
$head = "-- Portfolio database: schema + sample records.\n"
      . "-- Import with phpMyAdmin (Import tab) or:  mysql -u root < database/portfolio.sql\n"
      . "-- Re-importing resets the data to this state.\n\n"
      . "CREATE DATABASE IF NOT EXISTS portfolio_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\nUSE portfolio_db;\n\n";
file_put_contents($root . '/database/portfolio.sql', $head . $schema . "\n" . $seed);
echo "Wrote database/portfolio.sql\n";
