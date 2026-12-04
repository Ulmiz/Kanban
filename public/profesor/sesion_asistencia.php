<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/helpers/config.php';
require_once __DIR__ . '/../../src/helpers/logger.php';
require_once __DIR__ . '/../../src/helpers/response.php';
require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/asistencias/asistencias.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'PROFESOR');

$sesionId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$sesion = obtener_sesion_de_profesor($pdo, $sesionId, (int) $usuario['id']);

$errorGuardado = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $estados = is_array($_POST['asistencia'] ?? null) ? $_POST['asistencia'] : [];
    $resultado = guardar_asistencia_manual($pdo, (int) $sesion['id'], (int) $usuario['id'], $estados);

    if ($resultado['ok'] === true) {
        log_event('INFO', 'Asistencia manual guardada', [
            'sesion_id' => (int) $sesion['id'],
            'curso_id' => (int) $sesion['curso_id'],
            'profesor_id' => (int) $usuario['id'],
            'actualizados' => (int) ($resultado['actualizados'] ?? 0),
        ]);
        set_flash('exito', (string) $resultado['mensaje']);
        redirigir('profesor/sesion_asistencia.php?id=' . (int) $sesion['id']);
    }

    http_response_code((int) ($resultado['http_status'] ?? 422));
    $errorGuardado = (string) ($resultado['error'] ?? 'No se pudo guardar la asistencia manual.');
    log_event('WARNING', 'Rechazo al guardar asistencia manual', [
        'sesion_id' => (int) $sesion['id'],
        'profesor_id' => (int) $usuario['id'],
        'http_status' => (int) ($resultado['http_status'] ?? 422),
        'motivo' => $errorGuardado,
    ]);
}

$listaAsistencia = listar_asistencia_sesion($pdo, (int) $sesion['curso_id'], (int) $sesion['id']);

$tituloPagina = 'Lista de asistencia';
require __DIR__ . '/../../views/profesor/sesion_asistencia.php';
