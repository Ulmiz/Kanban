<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/helpers/config.php';
require_once __DIR__ . '/../../src/helpers/logger.php';
require_once __DIR__ . '/../../src/helpers/response.php';
require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/asistencias/asistencias.php';

$pdo = obtener_conexion();
// Si el estudiante no ha iniciado sesión, conserva la URL del QR y regresa automáticamente tras autenticarse.
$usuario = cargar_identidad_autenticada($pdo, 'ESTUDIANTE', true);

$token = (string) ($_GET['token'] ?? '');
$resultado = registrar_asistencia_por_qr($pdo, (int) $usuario['id'], $token);

http_response_code((int) ($resultado['http_status'] ?? 200));

if ($resultado['ok'] === true) {
    $sesion = $resultado['sesion'] ?? [];
    log_event('INFO', !empty($resultado['ya_registrada']) ? 'Escaneo QR repetido en sesión ya registrada' : 'Asistencia QR registrada', [
        'estudiante_id' => (int) $usuario['id'],
        'sesion_id' => (int) ($sesion['id'] ?? 0),
        'curso_id' => (int) ($sesion['curso_id'] ?? 0),
    ]);
} else {
    $sesion = $resultado['sesion'] ?? [];
    log_event('WARNING', 'Registro de asistencia QR rechazado', [
        'estudiante_id' => (int) $usuario['id'],
        'sesion_id' => (int) ($sesion['id'] ?? 0),
        'http_status' => (int) ($resultado['http_status'] ?? 400),
        'motivo' => (string) ($resultado['error'] ?? ''),
    ]);
}

$tituloPagina = 'Registro de asistencia por QR';
require __DIR__ . '/../../views/estudiante/asistencia_qr.php';
