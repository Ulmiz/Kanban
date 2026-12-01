<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/usuarios.php';
require_once __DIR__ . '/cursos.php';

/**
 * Verifica que un usuario exista en BD y tenga rol ESTUDIANTE.
 *
 * @return array<string, mixed>|null
 */
function verificar_cuenta_estudiante(PDO $pdo, int $usuarioId): ?array
{
    $usuario = buscar_usuario_por_id($pdo, $usuarioId);
    if ($usuario === null || (string) ($usuario['rol'] ?? '') !== 'ESTUDIANTE') {
        return null;
    }

    return $usuario;
}

/**
 * Busca un curso por su código único de inscripción.
 *
 * @return array<string, mixed>|null
 */
function buscar_curso_por_codigo(PDO $pdo, string $codigo): ?array
{
    $sql = 'SELECT id, profesor_id, nombre, descripcion, codigo_inscripcion, archivado, creado_en, actualizado_en
            FROM cursos
            WHERE codigo_inscripcion = :codigo
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':codigo' => $codigo]);
    $fila = $stmt->fetch();

    return $fila !== false ? mapear_curso($fila) : null;
}

/**
 * Indica si un estudiante ya está inscrito en un curso dado.
 */
function esta_inscrito_en_curso(PDO $pdo, int $cursoId, int $estudianteId): bool
{
    $sql = 'SELECT 1
            FROM inscripciones
            WHERE curso_id = :curso_id AND estudiante_id = :estudiante_id
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':curso_id' => $cursoId,
        ':estudiante_id' => $estudianteId,
    ]);

    return $stmt->fetchColumn() !== false;
}

/**
 * Inscribe a un estudiante autenticado en un curso activo mediante su código de inscripción.
 *
 * @return array<string, mixed>
 */
function inscribir_estudiante_por_codigo(PDO $pdo, int $estudianteId, string $codigo): array
{
    $codigoLimpio = strtoupper(trim($codigo));
    if ($codigoLimpio === '') {
        return [
            'ok' => false,
            'error' => 'Ingresa un código de inscripción.',
            'http_status' => 400,
        ];
    }

    $estudiante = verificar_cuenta_estudiante($pdo, $estudianteId);
    if ($estudiante === null) {
        return [
            'ok' => false,
            'error' => 'Solo cuentas con rol ESTUDIANTE pueden inscribirse en cursos.',
            'http_status' => 403,
        ];
    }

    $curso = buscar_curso_por_codigo($pdo, $codigoLimpio);
    if ($curso === null) {
        return [
            'ok' => false,
            'error' => 'El código de inscripción no es válido.',
            'http_status' => 404,
        ];
    }

    if (!curso_esta_activo($curso)) {
        return [
            'ok' => false,
            'error' => 'No es posible inscribirse porque el curso está archivado.',
            'http_status' => 409,
        ];
    }

    $cursoId = (int) $curso['id'];
    if (esta_inscrito_en_curso($pdo, $cursoId, $estudianteId)) {
        return [
            'ok' => false,
            'error' => 'Ya estás inscrito en este curso.',
            'http_status' => 409,
        ];
    }

    try {
        $sql = 'INSERT INTO inscripciones (curso_id, estudiante_id)
                VALUES (:curso_id, :estudiante_id)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':curso_id' => $cursoId,
            ':estudiante_id' => $estudianteId,
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return [
                'ok' => false,
                'error' => 'Ya estás inscrito en este curso.',
                'http_status' => 409,
            ];
        }
        throw $e;
    }

    return [
        'ok' => true,
        'curso' => $curso,
        'mensaje' => 'Inscripción realizada correctamente en el curso "' . (string) $curso['nombre'] . '".',
        'http_status' => 200,
    ];
}

/**
 * Lista los estudiantes inscritos en un curso ordenados cronológicamente.
 *
 * @return array<int, array<string, mixed>>
 */
function listar_inscritos_curso(PDO $pdo, int $cursoId): array
{
    $sql = 'SELECT u.id, u.nombre, u.correo, i.inscrito_en
            FROM inscripciones i
            INNER JOIN usuarios u ON u.id = i.estudiante_id
            WHERE i.curso_id = :curso_id
            ORDER BY i.inscrito_en ASC, i.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':curso_id' => $cursoId]);

    $inscritos = [];
    foreach ($stmt->fetchAll() as $fila) {
        $inscritos[] = [
            'id' => (int) $fila['id'],
            'nombre' => (string) $fila['nombre'],
            'correo' => (string) $fila['correo'],
            'inscrito_en' => (string) $fila['inscrito_en'],
        ];
    }

    return $inscritos;
}

/**
 * Lista los cursos en los que está inscrito un estudiante.
 *
 * @return array<int, array<string, mixed>>
 */
function listar_cursos_estudiante(PDO $pdo, int $estudianteId): array
{
    $sql = 'SELECT c.id, c.nombre, c.descripcion, c.codigo_inscripcion, c.archivado,
                   u.nombre AS profesor_nombre, i.inscrito_en
            FROM inscripciones i
            INNER JOIN cursos c ON c.id = i.curso_id
            INNER JOIN usuarios u ON u.id = c.profesor_id
            WHERE i.estudiante_id = :estudiante_id
            ORDER BY i.inscrito_en DESC, i.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':estudiante_id' => $estudianteId]);

    $cursos = [];
    foreach ($stmt->fetchAll() as $fila) {
        $cursos[] = [
            'id' => (int) $fila['id'],
            'nombre' => (string) $fila['nombre'],
            'descripcion' => $fila['descripcion'] !== null ? (string) $fila['descripcion'] : '',
            'codigo_inscripcion' => (string) $fila['codigo_inscripcion'],
            'archivado' => (int) $fila['archivado'],
            'profesor_nombre' => (string) $fila['profesor_nombre'],
            'inscrito_en' => (string) $fila['inscrito_en'],
        ];
    }

    return $cursos;
}
