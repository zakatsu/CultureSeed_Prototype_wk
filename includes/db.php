<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Tokyo');

function db_conn(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = [
        'host' => getenv('CULTURE_SEED_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('CULTURE_SEED_DB_PORT') ?: '3306',
        'socket' => getenv('CULTURE_SEED_DB_SOCKET') ?: '',
        'name' => getenv('CULTURE_SEED_DB_NAME') ?: 'culture_seed',
        'user' => getenv('CULTURE_SEED_DB_USER') ?: 'root',
        'pass' => getenv('CULTURE_SEED_DB_PASS') ?: '',
    ];
    $localConfig = __DIR__ . '/db_config.local.php';
    if (is_file($localConfig)) {
        $override = require $localConfig;
        if (is_array($override)) {
            $config = array_merge($config, $override);
        }
    }

    $dsn = $config['socket'] !== ''
        ? sprintf('mysql:unix_socket=%s;dbname=%s;charset=utf8mb4', $config['socket'], $config['name'])
        : sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['port'],
            $config['name']
        );

    $pdo = new PDO($dsn, $config['user'], $config['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+09:00'");
    return $pdo;
}
