<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/helpers/config.php';
require_once __DIR__ . '/../../src/helpers/logger.php';
require_once __DIR__ . '/../../src/helpers/response.php';
require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/cursos/inscripciones.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'ESTUDIANTE');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('estudiante/historial.php');
}

// La identidad del estudiante se toma exclusivamente de la sesión, ignorando cualquier estudiante_id en POST.
$codigo = (string) ($_POST['codigo_inscripcion'] ?? $_POST['codigo'] ?? '');
$resultado = inscribir_estudiante_por_codigo($pdo, (int) $usuario['id'], $codigo);

if ($resultado['ok'] === true) {
    $curso = $resultado['curso'];
    log_event('INFO', 'Estudiante inscrito en curso', [
        'curso_id' => (int) ($curso['id'] ?? 0),
        'estudiante_id' => (int) $usuario['id'],
    ]);
    set_flash('exito', (string) $resultado['mensaje']);
} else {
    log_event('WARNING', 'Intento fallido de inscripción por código', [
        'estudiante_id' => (int) $usuario['id'],
        'codigo' => strtoupper(trim($codigo)),
        'motivo' => (string) ($resultado['error'] ?? ''),
    ]);
    set_flash('error', (string) ($resultado['error'] ?? 'No fue posible completar la inscripción.'));
}

redirigir('estudiante/historial.php');
