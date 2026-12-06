<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/helpers/config.php';
require_once __DIR__ . '/../../src/helpers/logger.php';
require_once __DIR__ . '/../../src/helpers/response.php';
require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/participaciones/participaciones.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'PROFESOR');

$sesionId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$sesion = obtener_sesion_de_profesor($pdo, $sesionId, (int) $usuario['id']);

$errorOperacion = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));
    $estudianteId = (int) ($_POST['estudiante_id'] ?? 0);

    if ($accion === 'sumar') {
        $resultado = registrar_participacion($pdo, (int) $sesion['id'], (int) $usuario['id'], $estudianteId);
    } elseif ($accion === 'deshacer') {
        $resultado = deshacer_ultima_participacion($pdo, (int) $sesion['id'], (int) $usuario['id'], $estudianteId);
    } else {
        $resultado = [
            'ok' => false,
            'error' => 'Acción de participación no válida.',
            'http_status' => 422,
        ];
    }

    if (($resultado['ok'] ?? false) === true) {
        log_event('INFO', $accion === 'sumar' ? 'Participación +1 registrada' : 'Participación deshecha', [
            'sesion_id' => (int) $sesion['id'],
            'curso_id' => (int) $sesion['curso_id'],
            'profesor_id' => (int) $usuario['id'],
            'estudiante_id' => $estudianteId,
            'contador' => (int) ($resultado['contador'] ?? 0),
        ]);
        $tipoFlash = ($accion === 'deshacer' && empty($resultado['eliminada'])) ? 'info' : 'exito';
        set_flash($tipoFlash, (string) $resultado['mensaje']);
        redirigir('profesor/sesion_participacion.php?id=' . (int) $sesion['id']);
    }

    http_response_code((int) ($resultado['http_status'] ?? 422));
    $errorOperacion = (string) ($resultado['error'] ?? 'No se pudo procesar la participación.');
    log_event('WARNING', 'Operación de participación rechazada', [
        'sesion_id' => (int) $sesion['id'],
        'profesor_id' => (int) $usuario['id'],
        'estudiante_id' => $estudianteId,
        'accion' => $accion,
        'http_status' => (int) ($resultado['http_status'] ?? 422),
        'motivo' => $errorOperacion,
    ]);
}

$listaParticipaciones = listar_participaciones_sesion($pdo, (int) $sesion['curso_id'], (int) $sesion['id']);
$totalSesion = 0;
foreach ($listaParticipaciones as $fila) {
    $totalSesion += (int) $fila['total_participaciones'];
}

$tituloPagina = 'Participaciones de la sesión';
require __DIR__ . '/../../views/profesor/sesion_participacion.php';
