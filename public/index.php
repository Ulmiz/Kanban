<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers/response.php';
require_once __DIR__ . '/../src/auth/sesion.php';

iniciar_sesion_segura();
$usuario = usuario_actual();

if ($usuario !== null) {
    redirigir_segun_rol($usuario['rol']);
}

redirigir('login.php');
