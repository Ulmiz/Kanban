<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/logger.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/usuarios.php';

/**
 * Exige una sesión autenticada antes de procesar cualquier página o acción protegida.
 *
 * @return array{id: int, nombre: string, correo: string, rol: string}
 */
function requerir_autenticacion(bool $guardarDestino = false): array
{
    iniciar_sesion_segura();
    $usuario = usuario_actual();

    if ($usuario === null) {
        if ($guardarDestino) {
            $destinoSeguro = sanitizar_destino_interno($_SERVER['REQUEST_URI'] ?? null);
            if ($destinoSeguro !== null) {
                $_SESSION['destino_post_login'] = $destinoSeguro;
                set_flash('info', 'Inicia sesión para continuar con tu registro de asistencia.');
            }
        }
        log_event('INFO', 'Acceso sin sesión redirigido a login', [
            'ruta' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
            'metodo' => (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        ]);
        redirigir('login.php');
    }

    return $usuario;
}

/**
 * Exige autenticación previa y verifica que el rol del usuario coincida con el requerido.
 * Si no coincide, responde HTTP 403 y detiene la ejecución.
 *
 * @return array{id: int, nombre: string, correo: string, rol: string}
 */
function requerir_rol(string $rolRequerido, bool $guardarDestino = false): array
{
    $usuario = requerir_autenticacion($guardarDestino);

    if ($usuario['rol'] !== $rolRequerido) {
        log_event('WARN', 'Acceso denegado 403 por rol no autorizado', [
            'usuario_id' => $usuario['id'],
            'rol_actual' => $usuario['rol'],
            'rol_requerido' => $rolRequerido,
            'ruta' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
        ]);
        mostrar_error_403('No tienes permisos para acceder a esta sección.');
    }

    return $usuario;
}

/**
 * Carga el perfil personal desde MySQL usando exclusivamente el ID de la sesión
 * e ignora cualquier parámetro de identidad o rol enviado por el navegador.
 *
 * @return array{id: int, nombre: string, correo: string, rol: string, creado_en: string}
 */
function cargar_identidad_autenticada(PDO $pdo, string $rolRequerido, bool $guardarDestino = false): array
{
    $usuarioSesion = requerir_rol($rolRequerido, $guardarDestino);

    foreach (['id', 'usuario_id', 'rol'] as $parametro) {
        if (isset($_GET[$parametro]) || isset($_POST[$parametro])) {
            log_event('WARN', 'Parámetros de identidad/rol ignorados en pantalla protegida', [
                'usuario_id' => $usuarioSesion['id'],
                'parametro' => $parametro,
                'ruta' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
            ]);
            break;
        }
    }

    $usuarioBd = buscar_usuario_por_id($pdo, $usuarioSesion['id']);
    if ($usuarioBd === null || $usuarioBd['rol'] !== $usuarioSesion['rol']) {
        log_event('WARN', 'Sesión invalidada por inconsistencia con base de datos', [
            'usuario_id' => $usuarioSesion['id'],
        ]);
        cerrar_sesion_completa();
        redirigir('login.php');
    }

    return $usuarioBd;
}
