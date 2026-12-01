<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';
require_once __DIR__ . '/../../src/cursos/cursos.php';

$pdo = obtener_conexion();
$usuario = cargar_identidad_autenticada($pdo, 'PROFESOR');
$cursos = listar_cursos_profesor($pdo, $usuario['id']);

$tituloPagina = 'Panel de cursos';
require __DIR__ . '/../../views/profesor/cursos.php';
