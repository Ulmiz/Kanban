<?php
declare(strict_types=1);

/**
 * Plantilla de configuración de SGAP.
 * Copia este archivo como config/config.local.php y ajusta tus credenciales.
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'sgap_db',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name' => 'SGAP',
        // Dejar vacío para autodetección (ej. '/Kanban/public' en XAMPP o '' en php -S).
        'base_url' => '',
        'debug' => true,
        'timezone' => 'America/Mexico_City',
    ],
];
