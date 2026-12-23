<?php
// Usage: php bin/create-admin.php username  (creates the account or changes its password)
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../src/bootstrap.php';
$user = $argv[1] ?? exit("Usage: php bin/create-admin.php username\n");
echo 'Password (at least 10 characters, visible while typing): ';
$pass = trim((string)fgets(STDIN));
if (strlen($pass) < 10) exit("Password too short.\n");
q('INSERT INTO admins (username, password) VALUES (?,?) ON CONFLICT(username) DO UPDATE SET password=excluded.password', [$user, password_hash($pass, PASSWORD_DEFAULT)]);
echo "Account saved.\n";
