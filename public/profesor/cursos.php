<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/db/conexion.php';
require_once __DIR__ . '/../../src/auth/guards.php';

$usuario = cargar_identidad_autenticada(obtener_conexion(), 'PROFESOR');

$tituloPagina = 'Panel de cursos';
require __DIR__ . '/../../views/profesor/cursos.php';
