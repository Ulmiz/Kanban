<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/cursos/cursos.php';
require_once __DIR__ . '/../../src/reportes/reportes.php';
require_once __DIR__ . '/../../src/reportes/grafico_svg.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'PROFESOR');

$cursoId = (int) ($_GET['id'] ?? $_GET['curso_id'] ?? 0);
$curso = obtener_curso_de_profesor($pdo, $cursoId, (int) $usuario['id']);

$fechaInicioRaw = trim((string) ($_GET['fecha_inicio'] ?? ''));
$fechaFinRaw = trim((string) ($_GET['fecha_fin'] ?? ''));
$ordenColumna = (string) ($_GET['orden'] ?? 'nombre');
$ordenDireccion = (string) ($_GET['dir'] ?? 'asc');

$rango = validar_rango_fechas($fechaInicioRaw, $fechaFinRaw);
$errorFiltro = null;
$filtroActivo = false;
$fechaInicioConsulta = null;
$fechaFinConsulta = null;

if ($rango['ok'] !== true) {
    http_response_code($rango['http_status']);
    $errorFiltro = $rango['error'];
} else {
    $filtroActivo = $rango['activo'];
    $fechaInicioConsulta = $rango['fecha_inicio'];
    $fechaFinConsulta = $rango['fecha_fin'];
}

$reporte = obtener_estadisticas_estudiantes_curso(
    $pdo,
    (int) $curso['id'],
    $fechaInicioConsulta,
    $fechaFinConsulta
);

$tablaOrdenada = ordenar_tabla_estudiantes(
    $reporte['estudiantes'],
    $ordenColumna,
    $ordenDireccion
);

$serieGrafico = obtener_asistencia_por_sesion(
    $pdo,
    (int) $curso['id'],
    $fechaInicioConsulta,
    $fechaFinConsulta
);
$svgGrafico = $serieGrafico !== [] ? generar_grafico_asistencia_svg($serieGrafico) : '';

$tituloPagina = 'Reportes — ' . (string) $curso['nombre'];
require __DIR__ . '/../../views/profesor/reportes.php';
