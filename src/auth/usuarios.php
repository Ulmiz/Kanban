<?php
declare(strict_types=1);

/**
 * Crea una cuenta de usuario en MySQL con contraseña protegida mediante password_hash().
 */
function crear_usuario(PDO $pdo, string $nombre, string $correo, string $password, string $rol): int
{
    if (!in_array($rol, ['PROFESOR', 'ESTUDIANTE'], true)) {
        throw new InvalidArgumentException('Rol de usuario no válido.');
    }

    $nombreLimpio = trim($nombre);
    $correoNormalizado = strtolower(trim($correo));
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO usuarios (nombre, correo, password_hash, rol) VALUES (:nombre, :correo, :password_hash, :rol)'
    );
    $stmt->execute([
        ':nombre' => $nombreLimpio,
        ':correo' => $correoNormalizado,
        ':password_hash' => $passwordHash,
        ':rol' => $rol,
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Consulta los datos públicos de un usuario por su identificador (sin password_hash).
 *
 * @return array{id: int, nombre: string, correo: string, rol: string, creado_en: string}|null
 */
function buscar_usuario_por_id(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, nombre, correo, rol, creado_en FROM usuarios WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $fila = $stmt->fetch();

    if ($fila === false) {
        return null;
    }

    return [
        'id' => (int) $fila['id'],
        'nombre' => (string) $fila['nombre'],
        'correo' => (string) $fila['correo'],
        'rol' => (string) $fila['rol'],
        'creado_en' => (string) $fila['creado_en'],
    ];
}
