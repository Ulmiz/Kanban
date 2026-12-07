<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/helpers/logger.php';
require_once __DIR__ . '/../../src/cursos/cursos.php';
require_once __DIR__ . '/../../src/reportes/reportes.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'PROFESOR');

$cursoId = (int) ($_GET['id'] ?? $_GET['curso_id'] ?? 0);
$curso = obtener_curso_de_profesor($pdo, $cursoId, (int) $usuario['id']);

$fechaInicioRaw = trim((string) ($_GET['fecha_inicio'] ?? ''));
$fechaFinRaw = trim((string) ($_GET['fecha_fin'] ?? ''));
$ordenColumna = (string) ($_GET['orden'] ?? 'nombre');
$ordenDireccion = (string) ($_GET['dir'] ?? 'asc');

$rango = validar_rango_fechas($fechaInicioRaw, $fechaFinRaw);
if ($rango['ok'] !== true) {
    http_response_code($rango['http_status']);
    header('Content-Type: text/plain; charset=UTF-8');
    echo (string) ($rango['error'] ?? 'Rango de fechas inválido.');
    exit;
}

$reporte = obtener_estadisticas_estudiantes_curso(
    $pdo,
    (int) $curso['id'],
    $rango['fecha_inicio'],
    $rango['fecha_fin']
);

$tablaOrdenada = ordenar_tabla_estudiantes(
    $reporte['estudiantes'],
    $ordenColumna,
    $ordenDireccion
);

$csv = generar_csv_reporte_estudiantes($tablaOrdenada['filas']);

$sufijoPeriodo = '';
if ($rango['fecha_inicio'] !== null || $rango['fecha_fin'] !== null) {
    $desde = $rango['fecha_inicio'] ?? 'inicio';
    $hasta = $rango['fecha_fin'] ?? 'fin';
    $sufijoPeriodo = "_{$desde}_a_{$hasta}";
}
$nombreArchivo = sprintf('reporte-curso-%d%s.csv', (int) $curso['id'], $sufijoPeriodo);

log_event('INFO', 'Reporte CSV exportado', [
    'profesor_id' => (int) $usuario['id'],
    'curso_id' => (int) $curso['id'],
    'fecha_inicio' => $rango['fecha_inicio'],
    'fecha_fin' => $rango['fecha_fin'],
    'filas' => count($tablaOrdenada['filas']),
]);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('X-Content-Type-Options: nosniff');
echo $csv;
exit;
