<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/cursos/inscripciones.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'ESTUDIANTE');
$cursosInscritos = listar_cursos_estudiante($pdo, (int) $usuario['id']);

$tituloPagina = 'Mi historial';
require __DIR__ . '/../../views/estudiante/historial.php';
