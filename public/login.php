<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers/logger.php';
require_once __DIR__ . '/../src/helpers/response.php';
require_once __DIR__ . '/../src/db/conexion.php';
require_once __DIR__ . '/../src/auth/autenticacion.php';
require_once __DIR__ . '/../src/auth/sesion.php';

iniciar_sesion_segura();

$tituloPagina = 'Iniciar sesión';
$errores = [];
$exito = null;
$aviso = null;
$valores = [
    'correo' => '',
];

if (($_GET['cerrado'] ?? '') === '1') {
    $exito = 'Has cerrado sesión correctamente.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $correo = trim((string) ($_POST['correo'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $valores['correo'] = $correo;

    if ($correo === '' || trim($password) === '') {
        $errores[] = 'Ingresa tu correo y contraseña.';
    } else {
        try {
            $pdo = obtener_conexion();
            $usuario = autenticar_usuario($pdo, $correo, $password);

            if ($usuario === null) {
                log_event('WARN', 'Intento de login fallido', [
                    'correo' => strtolower($correo),
                ]);
                $errores[] = 'Credenciales incorrectas';
            } else {
                establecer_sesion_usuario($usuario);
                log_event('INFO', 'Sesión iniciada correctamente', [
                    'usuario_id' => $usuario['id'],
                    'rol' => $usuario['rol'],
                ]);
                $destinoPendiente = $_SESSION['destino_post_login'] ?? null;
                unset($_SESSION['destino_post_login']);
                $destinoSeguro = is_string($destinoPendiente) ? sanitizar_destino_interno($destinoPendiente) : null;
                if ($destinoSeguro !== null) {
                    redirigir($destinoSeguro);
                }
                redirigir_segun_rol($usuario['rol']);
            }
        } catch (Throwable $e) {
            log_event('ERROR', 'Error al validar credenciales de acceso', ['error' => $e->getMessage()]);
            $errores[] = 'Ocurrió un error al validar tus credenciales. Inténtalo de nuevo más tarde.';
        }
    }
}

require __DIR__ . '/../views/auth/login.php';
