<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/helpers/config.php';
require_once __DIR__ . '/../../src/helpers/logger.php';
require_once __DIR__ . '/../../src/helpers/response.php';
require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/cursos/cursos.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'PROFESOR');

$cursoId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$curso = obtener_curso_de_profesor($pdo, $cursoId, (int) $usuario['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    archivar_curso($pdo, (int) $curso['id'], (int) $usuario['id']);
    log_event('INFO', 'Curso archivado', [
        'curso_id' => (int) $curso['id'],
        'profesor_id' => (int) $usuario['id'],
    ]);
    set_flash('exito', 'Curso archivado correctamente. Sus datos e historial permanecen disponibles.');
    redirigir('profesor/curso_detalle.php?id=' . (int) $curso['id']);
}

if (!curso_esta_activo($curso)) {
    set_flash('exito', 'Este curso ya se encuentra archivado.');
    redirigir('profesor/curso_detalle.php?id=' . (int) $curso['id']);
}

$tituloPagina = 'Archivar curso';
require __DIR__ . '/../../views/profesor/curso_archivar.php';
