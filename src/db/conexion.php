<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/config.php';
require_once __DIR__ . '/../helpers/logger.php';

/**
 * Devuelve una conexión PDO configurada hacia MySQL/MariaDB.
 */
function obtener_conexion(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = cargar_config();
    $db = is_array($config['db'] ?? null) ? $config['db'] : [];

    $host = (string) ($db['host'] ?? '127.0.0.1');
    $port = (int) ($db['port'] ?? 3306);
    $name = (string) ($db['name'] ?? 'sgap_db');
    $user = (string) ($db['user'] ?? 'root');
    $pass = (string) ($db['pass'] ?? '');
    $charset = (string) ($db['charset'] ?? 'utf8mb4');

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        log_event('ERROR', 'Error de conexión a MySQL', [
            'host' => $host,
            'port' => $port,
            'db' => $name,
            'error' => $e->getMessage(),
        ]);
        throw $e;
    }
}
