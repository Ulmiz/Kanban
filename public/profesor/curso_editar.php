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

$errores = [];
$valores = [
    'nombre' => (string) $curso['nombre'],
    'descripcion' => (string) ($curso['descripcion'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $validacion = validar_datos_curso($_POST);
    $errores = $validacion['errores'];
    $valores = $validacion['datos'];

    if ($errores === []) {
        actualizar_curso($pdo, (int) $curso['id'], (int) $usuario['id'], $valores['nombre'], $valores['descripcion']);
        log_event('INFO', 'Curso actualizado', [
            'curso_id' => (int) $curso['id'],
            'profesor_id' => (int) $usuario['id'],
        ]);
        set_flash('exito', 'Curso actualizado correctamente.');
        redirigir('profesor/curso_detalle.php?id=' . (int) $curso['id']);
    }
}

$tituloPagina = 'Editar curso';
require __DIR__ . '/../../views/profesor/curso_editar.php';
