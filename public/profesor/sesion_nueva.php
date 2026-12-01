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

$cursoId = (int) ($_GET['curso_id'] ?? $_POST['curso_id'] ?? $_GET['id'] ?? $_POST['id'] ?? 0);
$curso = obtener_curso_de_profesor($pdo, $cursoId, (int) $usuario['id']);

$errorBloqueo = validar_curso_activo_para_operacion($curso, 'nuevas sesiones');
if ($errorBloqueo !== null) {
    http_response_code(409);
    log_event('WARNING', 'Intento de nueva sesión en curso archivado', [
        'curso_id' => (int) $curso['id'],
        'profesor_id' => (int) $usuario['id'],
    ]);
}

$tituloPagina = 'Nueva sesión de clase';
require __DIR__ . '/../../views/profesor/sesion_nueva.php';
