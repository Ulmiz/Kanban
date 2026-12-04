<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/helpers/config.php';
require_once __DIR__ . '/../../src/helpers/logger.php';
require_once __DIR__ . '/../../src/helpers/response.php';
require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/asistencias/asistencias.php';
require_once __DIR__ . '/../../src/asistencias/qr_svg.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'PROFESOR');

$sesionId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$sesion = obtener_sesion_de_profesor($pdo, $sesionId, (int) $usuario['id']);

$errorQr = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = generar_o_renovar_qr_sesion($pdo, (int) $sesion['id'], (int) $usuario['id']);

    if ($resultado['ok'] === true) {
        $esRenovacion = (bool) ($resultado['es_renovacion'] ?? false);
        log_event('INFO', $esRenovacion ? 'Código QR de sesión renovado' : 'Código QR de sesión generado', [
            'sesion_id' => (int) $sesion['id'],
            'curso_id' => (int) $sesion['curso_id'],
            'profesor_id' => (int) $usuario['id'],
        ]);
        $mensajeFlash = $esRenovacion
            ? 'Código QR renovado correctamente. El código anterior quedó invalidado y tiene nueva vigencia de 15 minutos.'
            : 'Código QR generado correctamente con vigencia de 15 minutos.';
        set_flash('exito', $mensajeFlash);
        redirigir('profesor/sesion_qr.php?id=' . (int) $sesion['id']);
    }

    http_response_code((int) ($resultado['http_status'] ?? 409));
    $errorQr = (string) ($resultado['error'] ?? 'No fue posible generar el código QR.');
    log_event('WARNING', 'Error al generar o renovar QR de sesión', [
        'sesion_id' => (int) $sesion['id'],
        'profesor_id' => (int) $usuario['id'],
        'motivo' => $errorQr,
    ]);
}

$qrActivo = sesion_tiene_qr_activo($sesion);
$urlQr = null;
$svgQr = null;

if ($qrActivo && !empty($sesion['qr_token'])) {
    $urlQr = app_url_absoluta('estudiante/asistencia_qr.php?token=' . urlencode((string) $sesion['qr_token']));
    $svgQr = generar_qr_svg($urlQr, 260);
}

$tituloPagina = 'Código QR de asistencia';
require __DIR__ . '/../../views/profesor/sesion_qr.php';
