<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/helpers/config.php';
require_once __DIR__ . '/../../src/helpers/logger.php';
require_once __DIR__ . '/../../src/helpers/response.php';
require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/cursos/sesiones.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'PROFESOR');

$sesionId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$sesion = obtener_sesion_de_profesor($pdo, $sesionId, (int) $usuario['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = cerrar_sesion_clase($pdo, (int) $sesion['id'], (int) $usuario['id']);

    if ($resultado['ok'] === true) {
        $yaCerrada = (bool) ($resultado['ya_cerrada'] ?? false);
        log_event('INFO', $yaCerrada ? 'Intento repetido de cierre en sesión ya cerrada' : 'Sesión de clase cerrada', [
            'sesion_id' => (int) $sesion['id'],
            'curso_id' => (int) $sesion['curso_id'],
            'profesor_id' => (int) $usuario['id'],
        ]);
        set_flash($yaCerrada ? 'info' : 'exito', (string) $resultado['mensaje']);
        redirigir('profesor/sesion_detalle.php?id=' . (int) $sesion['id']);
    }

    set_flash('error', (string) ($resultado['error'] ?? 'No fue posible cerrar la sesión.'));
    redirigir('profesor/sesion_detalle.php?id=' . (int) $sesion['id']);
}

$tituloPagina = 'Cerrar sesión de clase';
require __DIR__ . '/../../views/profesor/sesion_cerrar.php';
