<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/cursos/cursos.php';
require_once __DIR__ . '/../../src/cursos/inscripciones.php';
require_once __DIR__ . '/../../src/cursos/sesiones.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'PROFESOR');

$cursoId = (int) ($_GET['id'] ?? 0);
$curso = obtener_curso_de_profesor($pdo, $cursoId, $usuario['id']);
$inscritos = listar_inscritos_curso($pdo, (int) $curso['id']);
$sesiones = listar_sesiones_curso($pdo, (int) $curso['id']);

$tituloPagina = 'Detalle del curso';
require __DIR__ . '/../../views/profesor/curso_detalle.php';
