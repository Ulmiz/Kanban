<?php
declare(strict_types=1);

/**
 * Verifica correo y contraseña contra MySQL mediante consulta preparada y password_verify().
 *
 * @return array{id: int, nombre: string, correo: string, rol: string}|null
 */
function autenticar_usuario(PDO $pdo, string $correo, string $password): ?array
{
    $correoNormalizado = strtolower(trim($correo));
    if ($correoNormalizado === '' || trim($password) === '') {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, nombre, correo, password_hash, rol FROM usuarios WHERE correo = :correo LIMIT 1'
    );
    $stmt->execute([':correo' => $correoNormalizado]);
    $fila = $stmt->fetch();

    if ($fila === false) {
        return null;
    }

    if (!password_verify($password, (string) $fila['password_hash'])) {
        return null;
    }

    return [
        'id' => (int) $fila['id'],
        'nombre' => (string) $fila['nombre'],
        'correo' => (string) $fila['correo'],
        'rol' => (string) $fila['rol'],
    ];
}
