<?php
declare(strict_types=1);

/**
 * Calcula la longitud de una cadena usando UTF-8 cuando mbstring está disponible.
 */
function longitud_texto(string $texto): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($texto, 'UTF-8')
        : strlen($texto);
}

/**
 * Valida y normaliza los datos de alta de usuario (estudiante o profesor).
 *
 * @param array<string, mixed> $input
 * @return array{
 *     errores: list<string>,
 *     datos: array{nombre: string, correo: string, password: string}
 * }
 */
function validar_registro(array $input, PDO $pdo): array
{
    $nombre = trim((string) ($input['nombre'] ?? ''));
    $correo = strtolower(trim((string) ($input['correo'] ?? '')));
    $password = (string) ($input['password'] ?? '');

    $errores = [];

    if ($nombre === '') {
        $errores[] = 'El nombre es obligatorio.';
    } elseif (longitud_texto($nombre) > 120) {
        $errores[] = 'El nombre no puede superar los 120 caracteres.';
    }

    $correoFormatoValido = false;
    if ($correo === '') {
        $errores[] = 'El correo electrónico es obligatorio.';
    } elseif (filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    } elseif (longitud_texto($correo) > 190) {
        $errores[] = 'El correo electrónico no puede superar los 190 caracteres.';
    } else {
        $correoFormatoValido = true;
    }

    if (trim($password) === '') {
        $errores[] = 'La contraseña es obligatoria.';
    } elseif (longitud_texto($password) < 6) {
        $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
    }

    if ($correoFormatoValido) {
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE correo = :correo LIMIT 1');
        $stmt->execute([':correo' => $correo]);

        if ($stmt->fetch() !== false) {
            $errores[] = 'Ya existe una cuenta registrada con ese correo electrónico.';
        }
    }

    return [
        'errores' => $errores,
        'datos' => [
            'nombre' => $nombre,
            'correo' => $correo,
            'password' => $password,
        ],
    ];
}
