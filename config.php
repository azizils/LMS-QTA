<?php
$env = static function (array $keys, string $default): string {
    foreach ($keys as $key) {
        $value = getenv($key);
        if ($value !== false && $value !== '') {
            return $value;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string) $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string) $_SERVER[$key];
        }
    }
    return $default;
};

define('DB_HOST', $env(['DB_HOST', 'MYSQLHOST'], '127.0.0.1'));
define('DB_PORT', $env(['DB_PORT', 'MYSQLPORT'], '3306'));
define('DB_NAME', $env(['DB_NAME', 'MYSQLDATABASE'], 'db_qta'));
define('DB_USER', $env(['DB_USER', 'MYSQLUSER'], 'root'));
define('DB_PASS', $env(['DB_PASS', 'MYSQLPASSWORD'], ''));
define('APP_NAME', $env(['APP_NAME'], 'LMS Bimbel QTA'));

date_default_timezone_set('Asia/Jakarta');
