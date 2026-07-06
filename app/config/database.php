<?php
$envPath = dirname(__DIR__, 2) . '/.env';
if (is_readable($envPath)) {
    $envVars = parse_ini_file($envPath, false, INI_SCANNER_RAW);
    if (is_array($envVars)) {
        foreach ($envVars as $key => $value) {
            if (getenv((string)$key) === false) {
                putenv($key . '=' . $value);
            }
            $_ENV[(string)$key] = $value;
        }
    }
}

function envValue(string $key, string $default = ''): string
{
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }

    return (string)$value;
}

$host = envValue('DB_HOST', 'localhost');
$port = envValue('DB_PORT', '3306');
$dbname = envValue('DB_DATABASE', 'anas_sistema');
$username = envValue('DB_USERNAME', 'root');
$password = envValue('DB_PASSWORD', '');

try {
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Não foi possível conectar ao banco de dados.');
}
