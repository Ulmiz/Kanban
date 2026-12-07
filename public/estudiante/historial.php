<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/helpers/logger.php';
require_once __DIR__ . '/../../src/cursos/inscripciones.php';
require_once __DIR__ . '/../../src/reportes/reportes.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'ESTUDIANTE');
$estudianteId = (int) $usuario['id'];

// Bloquear intentos explícitos de consultar a otro estudiante vía URL o POST
$estudianteIdSolicitado = $_GET['estudiante_id'] ?? $_POST['estudiante_id'] ?? null;
if ($estudianteIdSolicitado !== null && (string) $estudianteIdSolicitado !== '' && (int) $estudianteIdSolicitado !== $estudianteId) {
    log_event('WARN', 'Acceso denegado 403 a historial de otro estudiante', [
        'usuario_id' => $estudianteId,
        'estudiante_id_solicitado' => (int) $estudianteIdSolicitado,
        'ruta' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
    ]);
    mostrar_error_403('No tienes permisos para consultar registros de otro estudiante.');
}

// Bloquear operaciones de edición o eliminación en una pantalla estrictamente de solo lectura
$metodoHttp = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$clavesMutacion = ['accion', 'estado', 'editar', 'eliminar', 'borrar', 'sesion_id', 'asistencia_id', 'participacion_id'];
$intentoMutacion = in_array($metodoHttp, ['DELETE', 'PUT', 'PATCH'], true);
if (!$intentoMutacion && $metodoHttp === 'POST') {
    foreach ($clavesMutacion as $clave) {
        if (array_key_exists($clave, $_POST)) {
            $intentoMutacion = true;
            break;
        }
    }
}

if ($intentoMutacion) {
    log_event('WARN', 'Intento de modificación rechazado en historial de estudiante', [
        'usuario_id' => $estudianteId,
        'metodo' => $metodoHttp,
        'ruta' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
    ]);
    mostrar_error_403('El historial del estudiante es de solo lectura y no permite editar ni eliminar registros.');
}

$cursosInscritos = listar_cursos_estudiante($pdo, $estudianteId);

$cursoSeleccionado = null;
$cursoParamRaw = trim((string) ($_GET['curso_id'] ?? ''));

if ($cursoParamRaw !== '') {
    $cursoSolicitadoId = (int) $cursoParamRaw;
    if ($cursoSolicitadoId <= 0 || !esta_inscrito_en_curso($pdo, $cursoSolicitadoId, $estudianteId)) {
        log_event('WARN', 'Acceso denegado 403 a historial de curso no inscrito', [
            'usuario_id' => $estudianteId,
            'curso_id' => $cursoSolicitadoId,
            'ruta' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
        ]);
        mostrar_error_403('No tienes permisos para consultar el historial de un curso en el que no estás inscrito.');
    }

    foreach ($cursosInscritos as $cursoItem) {
        if ((int) $cursoItem['id'] === $cursoSolicitadoId) {
            $cursoSeleccionado = $cursoItem;
            break;
        }
    }
} elseif ($cursosInscritos !== []) {
    $cursoSeleccionado = $cursosInscritos[0];
}

$sesionesCerradasCurso = 0;
$estadisticasCurso = [
    'asistencias' => 0,
    'faltas' => 0,
    'porcentaje_asistencia' => 0.0,
    'participaciones' => 0,
];
$historialSesiones = [];

if ($cursoSeleccionado !== null) {
    $cursoSeleccionadoId = (int) $cursoSeleccionado['id'];
    $resumenCurso = obtener_estadisticas_estudiantes_curso($pdo, $cursoSeleccionadoId, null, null, $estudianteId);
    $sesionesCerradasCurso = (int) $resumenCurso['sesiones_cerradas'];
    if (!empty($resumenCurso['estudiantes'][0])) {
        $estadisticasCurso = $resumenCurso['estudiantes'][0];
    }
    $historialSesiones = obtener_historial_sesiones_estudiante($pdo, $cursoSeleccionadoId, $estudianteId);
}

$tituloPagina = 'Mi historial';
require __DIR__ . '/../../views/estudiante/historial.php';
