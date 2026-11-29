<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/logger.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/sesion.php';

/**
 * Exige una sesión autenticada antes de procesar cualquier página o acción protegida.
 *
 * @return array{id: int, nombre: string, correo: string, rol: string}
 */
function requerir_autenticacion(): array
{
    iniciar_sesion_segura();
    $usuario = usuario_actual();

    if ($usuario === null) {
        log_event('INFO', 'Acceso sin sesión redirigido a login', [
            'ruta' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
            'metodo' => (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        ]);
        redirigir('login.php');
    }

    return $usuario;
}
