<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers/config.php';
require_once __DIR__ . '/../src/helpers/logger.php';
require_once __DIR__ . '/../src/helpers/response.php';
require_once __DIR__ . '/../src/auth/sesion.php';

iniciar_sesion_segura();

$config = cargar_config();
$debug = (bool) ($config['app']['debug'] ?? false);

$verificaciones = [];

// 1. Versión de PHP
$phpOk = version_compare(PHP_VERSION, '8.0.0', '>=');
$verificaciones[] = [
    'nombre' => 'Versión de PHP (>= 8.0)',
    'ok' => $phpOk,
    'detalle' => 'PHP ' . PHP_VERSION,
];

// 2. Extensión pdo_mysql
$pdoMysqlOk = extension_loaded('pdo_mysql');
$verificaciones[] = [
    'nombre' => 'Extensión pdo_mysql',
    'ok' => $pdoMysqlOk,
    'detalle' => $pdoMysqlOk ? 'Disponible' : 'Falta habilitar extension=pdo_mysql en php.ini',
];

// 3. Archivo config.local.php
$tieneLocal = is_file(__DIR__ . '/../config/config.local.php');
$verificaciones[] = [
    'nombre' => 'Configuración local (config/config.local.php)',
    'ok' => $tieneLocal,
    'detalle' => $tieneLocal
        ? 'Cargado correctamente'
        : 'Usando config.example.php (copia config.example.php a config.local.php)',
];

// 4. Permisos de escritura en storage/logs/
$rutaLogs = __DIR__ . '/../storage/logs';
$logsOk = is_dir($rutaLogs) && is_writable($rutaLogs);
if ($logsOk) {
    log_event('INFO', 'Diagnóstico health.php consultado');
}
$verificaciones[] = [
    'nombre' => 'Escritura en storage/logs/',
    'ok' => $logsOk,
    'detalle' => $logsOk ? 'Escribible (app.log activo)' : 'Verifica permisos de escritura en storage/logs/',
];

// 5. Conexión MySQL y tabla usuarios (disponible desde Subtarea 1.1)
$rutaConexion = __DIR__ . '/../src/db/conexion.php';
if (is_file($rutaConexion)) {
    try {
        require_once $rutaConexion;
        if (!function_exists('obtener_conexion')) {
            throw new RuntimeException('No se encontró la función obtener_conexion().');
        }
        $pdo = obtener_conexion();
        $pdo->query('SELECT 1');
        $verificaciones[] = [
            'nombre' => 'Conexión a MySQL (PDO)',
            'ok' => true,
            'detalle' => 'Conectado a ' . (string) ($config['db']['name'] ?? 'sgap_db'),
        ];

        foreach (['usuarios', 'cursos', 'inscripciones', 'sesiones_clase', 'asistencias', 'participaciones'] as $tabla) {
            $stmt = $pdo->query("SHOW TABLES LIKE '{$tabla}'");
            $existeTabla = $stmt !== false && $stmt->fetchColumn() !== false;
            $verificaciones[] = [
                'nombre' => "Tabla {$tabla}",
                'ok' => $existeTabla,
                'detalle' => $existeTabla
                    ? 'Existe y es consultable'
                    : 'No existe aún (ejecuta database/schema.sql)',
            ];
        }
    } catch (Throwable $e) {
        log_event('ERROR', 'Fallo en diagnóstico de base de datos', ['error' => $e->getMessage()]);
        $verificaciones[] = [
            'nombre' => 'Conexión a MySQL (PDO)',
            'ok' => false,
            'detalle' => $debug ? $e->getMessage() : 'No se pudo conectar con MySQL. Revisa storage/logs/app.log.',
        ];
    }
} else {
    $verificaciones[] = [
        'nombre' => 'Conexión a MySQL (Subtarea 1.1)',
        'ok' => false,
        'detalle' => 'Pendiente de crear src/db/conexion.php (Subtarea 1.1)',
    ];
}

$tituloPagina = 'Diagnóstico del entorno';
require __DIR__ . '/../views/layouts/header.php';
?>
<section class="card">
    <h1>Diagnóstico del entorno SGAP</h1>
    <p class="subtitle">Verificación rápida para desarrolladores sin herramientas adicionales.</p>

    <table>
        <thead>
            <tr>
                <th>Componente</th>
                <th>Estado</th>
                <th>Detalle</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($verificaciones as $item): ?>
                <tr>
                    <td><?= e($item['nombre']) ?></td>
                    <td>
                        <?php if ($item['ok']): ?>
                            <span class="badge" style="background:#ecfdf5;color:#065f46;border-color:#10b981;">OK</span>
                        <?php else: ?>
                            <span class="badge" style="background:#fef2f2;color:#991b1b;border-color:#ef4444;">Pendiente / Revisar</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($item['detalle']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="actions">
        <a class="btn btn-secondary" href="<?= e(app_url('index.php')) ?>">Volver al inicio</a>
    </div>
</section>
<?php
require __DIR__ . '/../views/layouts/footer.php';
