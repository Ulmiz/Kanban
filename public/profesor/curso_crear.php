<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/helpers/logger.php';
require_once __DIR__ . '/../../src/helpers/response.php';
require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/cursos/cursos.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'PROFESOR');

$tituloPagina = 'Crear curso';
$errores = [];
$exito = null;
$cursoCreado = null;
$valores = [
    'nombre' => '',
    'descripcion' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $validacion = validar_datos_curso($_POST);
    $valores = $validacion['datos'];

    if ($validacion['errores'] !== []) {
        $errores = $validacion['errores'];
    } else {
        try {
            $cursoCreado = crear_curso($pdo, $usuario['id'], $valores['nombre'], $valores['descripcion']);
            log_event('INFO', 'Curso creado', [
                'curso_id' => $cursoCreado['id'],
                'profesor_id' => $usuario['id'],
                'codigo' => $cursoCreado['codigo_inscripcion'],
            ]);
            $exito = sprintf(
                'Curso "%s" creado correctamente. Código de inscripción: %s',
                $cursoCreado['nombre'],
                $cursoCreado['codigo_inscripcion']
            );
            $valores = ['nombre' => '', 'descripcion' => ''];
        } catch (Throwable $e) {
            log_event('ERROR', 'Error al crear curso', ['error' => $e->getMessage(), 'profesor_id' => $usuario['id']]);
            $errores[] = 'No se pudo guardar el curso. Inténtalo de nuevo más tarde.';
        }
    }
}

require __DIR__ . '/../../views/profesor/curso_crear.php';
