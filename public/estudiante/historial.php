<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/auth/guards.php';

$usuario = requerir_autenticacion();

$tituloPagina = 'Mi historial';
require __DIR__ . '/../../views/estudiante/historial.php';
