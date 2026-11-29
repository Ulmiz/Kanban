<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/response.php';

/**
 * Inicia la sesión PHP aplicando cookies HttpOnly, SameSite=Lax y modo estricto.
 */
function iniciar_sesion_segura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    $esHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Registra al usuario autenticado en $_SESSION y renueva el ID de sesión.
 *
 * @param array{id: int, nombre: string, correo: string, rol: string} $usuario
 */
function establecer_sesion_usuario(array $usuario): void
{
    iniciar_sesion_segura();
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $_SESSION['usuario_nombre'] = (string) $usuario['nombre'];
    $_SESSION['usuario_correo'] = (string) $usuario['correo'];
    $_SESSION['usuario_rol'] = (string) $usuario['rol'];
}

/**
 * Devuelve la identidad autenticada desde $_SESSION o null si no hay sesión válida.
 *
 * @return array{id: int, nombre: string, correo: string, rol: string}|null
 */
function usuario_actual(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }

    $id = $_SESSION['usuario_id'] ?? null;
    $rol = $_SESSION['usuario_rol'] ?? null;

    if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
        return null;
    }

    $idInt = (int) $id;
    if ($idInt <= 0 || !in_array($rol, ['PROFESOR', 'ESTUDIANTE'], true)) {
        return null;
    }

    return [
        'id' => $idInt,
        'nombre' => (string) ($_SESSION['usuario_nombre'] ?? 'Usuario'),
        'correo' => (string) ($_SESSION['usuario_correo'] ?? ''),
        'rol' => (string) $rol,
    ];
}

/**
 * Indica si existe un usuario autenticado válido en la sesión actual.
 */
function esta_autenticado(): bool
{
    return usuario_actual() !== null;
}

/**
 * Limpia los datos de sesión, expira la cookie en el navegador y destruye la sesión.
 */
function cerrar_sesion_completa(): void
{
    iniciar_sesion_segura();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        $esHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => (string) ($params['path'] ?? '/'),
            'domain' => (string) ($params['domain'] ?? ''),
            'secure' => (bool) ($params['secure'] ?? $esHttps),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    session_destroy();
}

/**
 * Redirige al destino inicial correspondiente según el rol verificado en servidor.
 */
function redirigir_segun_rol(string $rol): never
{
    if ($rol === 'PROFESOR') {
        redirigir('profesor/cursos.php');
    }

    if ($rol === 'ESTUDIANTE') {
        redirigir('estudiante/historial.php');
    }

    redirigir('login.php');
}
