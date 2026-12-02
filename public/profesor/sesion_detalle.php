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

$sesionId = (int) ($_GET['id'] ?? 0);
$sesion = obtener_sesion_de_profesor($pdo, $sesionId, (int) $usuario['id']);

$tituloPagina = 'Detalle de sesión';
require __DIR__ . '/../../views/profesor/sesion_detalle.php';
