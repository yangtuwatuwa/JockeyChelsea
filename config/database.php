<?php
require_once __DIR__ . '/settings.php';

// Load local settings when the server does not provide environment variables.
$env_file = dirname(__DIR__) . '/.env';
if (is_file($env_file)) {
    $local_env = parse_ini_file($env_file, false, INI_SCANNER_RAW);
    if (is_array($local_env)) {
        foreach ($local_env as $key => $value) {
            if (getenv($key) === false) {
                putenv($key . '=' . $value);
            }
        }
    }
}

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $host = getenv('DB_HOST') ?: 'localhost'; $name = getenv('DB_NAME') ?: 'libra';
        $user = getenv('DB_USER') ?: 'dbadmin'; $pass = getenv('DB_PASS') ?: '';
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}
