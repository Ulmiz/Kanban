<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers/logger.php';
require_once __DIR__ . '/../src/helpers/response.php';
require_once __DIR__ . '/../src/db/conexion.php';
require_once __DIR__ . '/../src/auth/validaciones.php';
require_once __DIR__ . '/../src/auth/usuarios.php';
require_once __DIR__ . '/../src/auth/sesion.php';

iniciar_sesion_segura();

$tituloPagina = 'Registro de estudiante';
$errores = [];
$exito = null;
$aviso = null;
$valores = [
    'nombre' => '',
    'correo' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        $pdo = obtener_conexion();
        $resultado = validar_registro($_POST, $pdo);

        $valores['nombre'] = $resultado['datos']['nombre'];
        $valores['correo'] = $resultado['datos']['correo'];

        if ($resultado['errores'] !== []) {
            $errores = $resultado['errores'];
        } else {
            $datos = $resultado['datos'];
            // El registro público siempre asigna ESTUDIANTE en servidor, ignorando cualquier rol enviado.
            $usuarioId = crear_usuario(
                $pdo,
                $datos['nombre'],
                $datos['correo'],
                $datos['password'],
                'ESTUDIANTE'
            );

            log_event('INFO', 'Estudiante registrado', [
                'usuario_id' => $usuarioId,
                'correo' => $datos['correo'],
                'rol' => 'ESTUDIANTE',
            ]);

            $exito = 'Cuenta de estudiante registrada correctamente. Ya puedes iniciar sesión.';
            $valores = [
                'nombre' => '',
                'correo' => '',
            ];
        }
    } catch (PDOException $e) {
        if ((string) $e->getCode() === '23000') {
            $errores[] = 'Ya existe una cuenta registrada con ese correo electrónico.';
        } else {
            log_event('ERROR', 'Error de base de datos al registrar estudiante', ['error' => $e->getMessage()]);
            $errores[] = 'Ocurrió un error al guardar tu cuenta. Inténtalo de nuevo más tarde.';
        }
    } catch (Throwable $e) {
        log_event('ERROR', 'Error al registrar estudiante', ['error' => $e->getMessage()]);
        $errores[] = 'Ocurrió un error al guardar tu cuenta. Inténtalo de nuevo más tarde.';
    }
}

require __DIR__ . '/../views/auth/registro.php';
