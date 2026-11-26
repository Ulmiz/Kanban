<?php
declare(strict_types=1);

/**
 * Carga la configuración local si existe; de lo contrario usa config.example.php.
 *
 * @return array<string, mixed>
 */
function cargar_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $rutaLocal = __DIR__ . '/../../config/config.local.php';
    $rutaEjemplo = __DIR__ . '/../../config/config.example.php';

    $archivo = is_file($rutaLocal) ? $rutaLocal : $rutaEjemplo;
    $datos = require $archivo;

    if (!is_array($datos)) {
        $datos = [];
    }

    $zona = $datos['app']['timezone'] ?? 'America/Mexico_City';
    if (is_string($zona) && $zona !== '') {
        @date_default_timezone_set($zona);
    }

    $config = $datos;
    return $config;
}
