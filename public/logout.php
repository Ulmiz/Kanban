<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers/logger.php';
require_once __DIR__ . '/../src/helpers/response.php';
require_once __DIR__ . '/../src/auth/sesion.php';

iniciar_sesion_segura();
$usuario = usuario_actual();

if ($usuario !== null) {
    log_event('INFO', 'Cierre de sesión', [
        'usuario_id' => $usuario['id'],
        'rol' => $usuario['rol'],
    ]);
}

cerrar_sesion_completa();
redirigir('login.php?cerrado=1');
