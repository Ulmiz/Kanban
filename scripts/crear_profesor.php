<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo '403 — Acceso denegado. Este script solo puede ejecutarse desde consola.';
    exit(1);
}

require_once __DIR__ . '/../src/helpers/logger.php';
require_once __DIR__ . '/../src/db/conexion.php';
require_once __DIR__ . '/../src/auth/validaciones.php';
require_once __DIR__ . '/../src/auth/usuarios.php';

/**
 * Solicita un valor desde consola en modo interactivo.
 */
function leer_entrada_consola(string $etiqueta): string
{
    fwrite(STDOUT, $etiqueta);
    $linea = fgets(STDIN);
    if ($linea === false) {
        return '';
    }

    return rtrim($linea, "\r\n");
}

$opciones = getopt('', ['nombre:', 'correo:', 'password:', 'ayuda', 'help']);
if (!is_array($opciones)) {
    $opciones = [];
}

if (isset($opciones['ayuda']) || isset($opciones['help'])) {
    fwrite(STDOUT, "Uso: php scripts/crear_profesor.php [--nombre=\"Nombre\"] [--correo=\"correo@dominio.com\"] [--password=\"ClaveSegura\"]\n");
    fwrite(STDOUT, "Si omites alguna opción, el script la solicitará de forma interactiva.\n");
    exit(0);
}

$nombre = array_key_exists('nombre', $opciones)
    ? (string) $opciones['nombre']
    : leer_entrada_consola('Nombre completo del profesor: ');

$correo = array_key_exists('correo', $opciones)
    ? (string) $opciones['correo']
    : leer_entrada_consola('Correo electrónico: ');

$password = array_key_exists('password', $opciones)
    ? (string) $opciones['password']
    : leer_entrada_consola('Contraseña (mínimo 6 caracteres): ');

try {
    $pdo = obtener_conexion();
    $resultado = validar_registro([
        'nombre' => $nombre,
        'correo' => $correo,
        'password' => $password,
    ], $pdo);

    if ($resultado['errores'] !== []) {
        fwrite(STDERR, "No se pudo crear la cuenta de profesor:\n");
        foreach ($resultado['errores'] as $error) {
            fwrite(STDERR, " - {$error}\n");
        }

        log_event('WARN', 'Rechazo al habilitar profesor por CLI', [
            'correo' => $resultado['datos']['correo'],
            'errores' => $resultado['errores'],
        ]);
        exit(1);
    }

    $datos = $resultado['datos'];
    $usuarioId = crear_usuario(
        $pdo,
        $datos['nombre'],
        $datos['correo'],
        $datos['password'],
        'PROFESOR'
    );

    log_event('INFO', 'Profesor habilitado por CLI', [
        'usuario_id' => $usuarioId,
        'correo' => $datos['correo'],
        'rol' => 'PROFESOR',
    ]);

    fwrite(STDOUT, "Cuenta de profesor creada correctamente.\n");
    fwrite(STDOUT, "ID: {$usuarioId}\n");
    fwrite(STDOUT, "Nombre: {$datos['nombre']}\n");
    fwrite(STDOUT, "Correo: {$datos['correo']}\n");
    fwrite(STDOUT, "Rol: PROFESOR\n");
    exit(0);
} catch (PDOException $e) {
    if ((string) $e->getCode() === '23000') {
        fwrite(STDERR, "No se pudo crear la cuenta de profesor:\n - Ya existe una cuenta registrada con ese correo electrónico.\n");
    } else {
        log_event('ERROR', 'Error de base de datos al habilitar profesor por CLI', ['error' => $e->getMessage()]);
        fwrite(STDERR, "Error de base de datos al crear la cuenta de profesor.\n");
    }
    exit(1);
} catch (Throwable $e) {
    log_event('ERROR', 'Error inesperado al habilitar profesor por CLI', ['error' => $e->getMessage()]);
    fwrite(STDERR, "Ocurrió un error inesperado al crear la cuenta de profesor.\n");
    exit(1);
}
