<?php

declare(strict_types=1);

$root = dirname(__DIR__);
if (file_exists($root.'/.env.local')) {
    echo ".env.local exists: preserved. Check your local database and SMTP settings before setup.\n";
    exit(0);
}
$password = bin2hex(random_bytes(24));
$contents = 'APP_SECRET='.bin2hex(random_bytes(32))."\n"
    .'PORTFOLIO_DB_PASSWORD='.$password."\n"
    .'PORTFOLIO_DB_ROOT_PASSWORD='.bin2hex(random_bytes(24))."\n"
    .'DATABASE_URL="mysql://portfolio:'.$password.'@127.0.0.1:3310/portfolio?serverVersion=8.4.0&charset=utf8mb4"'."\n"
    ."MAILER_DSN=smtp://127.0.0.1:1025\nCONTACT_FROM=portfolio@example.test\nCONTACT_TO=kevin@example.test\nDEFAULT_URI=http://portfolio.localhost\n";
$handle = fopen($root.'/.env.local', 'x');
if (false === $handle) { throw new RuntimeException('Cannot create local configuration safely.'); }
chmod($root.'/.env.local', 0600);
fwrite($handle, $contents);
fclose($handle);
echo "Local configuration created with random secrets. No administrator account was created.\n";
