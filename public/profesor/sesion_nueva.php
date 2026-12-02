<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/helpers/config.php';
require_once __DIR__ . '/../../src/helpers/logger.php';
require_once __DIR__ . '/../../src/helpers/response.php';
require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/cursos/sesiones.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'PROFESOR');

$cursoId = (int) ($_GET['curso_id'] ?? $_POST['curso_id'] ?? $_GET['id'] ?? $_POST['id'] ?? 0);
$curso = obtener_curso_de_profesor($pdo, $cursoId, (int) $usuario['id']);

$errorBloqueo = validar_curso_activo_para_operacion($curso, 'nuevas sesiones');
$errores = [];
$fechaValor = date('Y-m-d');

if ($errorBloqueo !== null) {
    http_response_code(409);
    log_event('WARNING', 'Intento de nueva sesión en curso archivado', [
        'curso_id' => (int) $curso['id'],
        'profesor_id' => (int) $usuario['id'],
    ]);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fechaValor = (string) ($_POST['fecha'] ?? '');
    $resultado = crear_sesion_clase($pdo, (int) $curso['id'], (int) $usuario['id'], $fechaValor);

    if ($resultado['ok'] === true) {
        $sesion = $resultado['sesion'];
        log_event('INFO', 'Sesión de clase creada', [
            'sesion_id' => (int) $sesion['id'],
            'curso_id' => (int) $curso['id'],
            'profesor_id' => (int) $usuario['id'],
            'fecha' => (string) $sesion['fecha'],
        ]);
        set_flash('exito', 'Sesión de clase abierta correctamente.');
        redirigir('profesor/sesion_detalle.php?id=' . (int) $sesion['id']);
    }

    http_response_code((int) ($resultado['http_status'] ?? 422));
    $errores[] = (string) ($resultado['error'] ?? 'No fue posible abrir la sesión de clase.');
}

$tituloPagina = 'Nueva sesión de clase';
require __DIR__ . '/../../views/profesor/sesion_nueva.php';
