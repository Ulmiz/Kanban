<?php
declare(strict_types=1);

require_once __DIR__ . '/../cursos/sesiones.php';
require_once __DIR__ . '/../cursos/inscripciones.php';

/**
 * Valida en orden estricto: sesión existente y del profesor propietario -> sesión ABIERTA -> estudiante inscrito.
 *
 * @return array<string, mixed>
 */
function validar_contexto_participacion(PDO $pdo, int $sesionId, int $profesorId, int $estudianteId): array
{
    $sesion = obtener_sesion_por_id($pdo, $sesionId);
    if ($sesion === null) {
        return [
            'ok' => false,
            'error' => 'La sesión solicitada no existe.',
            'http_status' => 404,
        ];
    }

    if ((int) ($sesion['profesor_id'] ?? 0) !== $profesorId) {
        return [
            'ok' => false,
            'error' => 'No tienes permisos para registrar o modificar participaciones en esta sesión.',
            'http_status' => 403,
        ];
    }

    if ((string) $sesion['estado'] !== 'ABIERTA') {
        return [
            'ok' => false,
            'error' => 'No se pueden registrar ni deshacer participaciones porque la sesión está cerrada.',
            'http_status' => 409,
        ];
    }

    $estudiante = verificar_cuenta_estudiante($pdo, $estudianteId);
    if ($estudiante === null || !esta_inscrito_en_curso($pdo, (int) $sesion['curso_id'], $estudianteId)) {
        return [
            'ok' => false,
            'error' => 'El estudiante seleccionado no está inscrito en este curso.',
            'http_status' => 403,
        ];
    }

    return [
        'ok' => true,
        'sesion' => $sesion,
        'estudiante' => $estudiante,
    ];
}

/**
 * Obtiene el total de participaciones de un estudiante en una sesión específica.
 */
function contar_participaciones_estudiante(PDO $pdo, int $sesionId, int $estudianteId): int
{
    $sql = 'SELECT COUNT(*)
            FROM participaciones
            WHERE sesion_id = :sesion_id AND estudiante_id = :estudiante_id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':sesion_id' => $sesionId,
        ':estudiante_id' => $estudianteId,
    ]);

    return (int) $stmt->fetchColumn();
}

/**
 * Lista los estudiantes inscritos de un curso junto con su contador de participaciones en la sesión.
 *
 * @return list<array<string, mixed>>
 */
function listar_participaciones_sesion(PDO $pdo, int $cursoId, int $sesionId): array
{
    $sql = 'SELECT u.id AS estudiante_id, u.nombre, u.correo,
                   COUNT(p.id) AS total_participaciones,
                   MAX(p.creado_en) AS ultima_en
            FROM inscripciones i
            INNER JOIN usuarios u ON u.id = i.estudiante_id
            LEFT JOIN participaciones p
                ON p.sesion_id = :sesion_id
               AND p.estudiante_id = u.id
            WHERE i.curso_id = :curso_id
            GROUP BY u.id, u.nombre, u.correo
            ORDER BY u.nombre ASC, u.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':sesion_id' => $sesionId,
        ':curso_id' => $cursoId,
    ]);

    $filas = [];
    foreach ($stmt->fetchAll() as $fila) {
        $filas[] = [
            'estudiante_id' => (int) $fila['estudiante_id'],
            'nombre' => (string) $fila['nombre'],
            'correo' => (string) $fila['correo'],
            'total_participaciones' => (int) $fila['total_participaciones'],
            'ultima_en' => $fila['ultima_en'] !== null ? (string) $fila['ultima_en'] : null,
        ];
    }

    return $filas;
}

/**
 * Registra una nueva participación (+1) para un estudiante inscrito en una sesión abierta.
 *
 * @return array<string, mixed>
 */
function registrar_participacion(PDO $pdo, int $sesionId, int $profesorId, int $estudianteId): array
{
    $validacion = validar_contexto_participacion($pdo, $sesionId, $profesorId, $estudianteId);
    if (($validacion['ok'] ?? false) !== true) {
        return $validacion;
    }

    $sql = 'INSERT INTO participaciones (sesion_id, estudiante_id, registrado_por)
            VALUES (:sesion_id, :estudiante_id, :registrado_por)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':sesion_id' => $sesionId,
        ':estudiante_id' => $estudianteId,
        ':registrado_por' => $profesorId,
    ]);

    $participacionId = (int) $pdo->lastInsertId();
    $contador = contar_participaciones_estudiante($pdo, $sesionId, $estudianteId);

    return [
        'ok' => true,
        'participacion_id' => $participacionId,
        'contador' => $contador,
        'mensaje' => 'Participación (+1) registrada correctamente.',
        'http_status' => 200,
    ];
}

/**
 * Elimina únicamente la participación más reciente del estudiante en esa sesión (deshacer último +1).
 * Si el contador está en 0, no elimina nada y mantiene 0.
 *
 * @return array<string, mixed>
 */
function deshacer_ultima_participacion(PDO $pdo, int $sesionId, int $profesorId, int $estudianteId): array
{
    $validacion = validar_contexto_participacion($pdo, $sesionId, $profesorId, $estudianteId);
    if (($validacion['ok'] ?? false) !== true) {
        return $validacion;
    }

    try {
        $pdo->beginTransaction();

        $sqlBuscar = 'SELECT id
                      FROM participaciones
                      WHERE sesion_id = :sesion_id AND estudiante_id = :estudiante_id
                      ORDER BY creado_en DESC, id DESC
                      LIMIT 1
                      FOR UPDATE';
        $stmtBuscar = $pdo->prepare($sqlBuscar);
        $stmtBuscar->execute([
            ':sesion_id' => $sesionId,
            ':estudiante_id' => $estudianteId,
        ]);
        $ultimaId = $stmtBuscar->fetchColumn();

        if ($ultimaId === false) {
            $pdo->commit();
            return [
                'ok' => true,
                'eliminada' => false,
                'contador' => 0,
                'mensaje' => 'El estudiante no tiene participaciones registradas en esta sesión (el contador se mantiene en 0).',
                'http_status' => 200,
            ];
        }

        $idEliminar = (int) $ultimaId;
        $stmtDel = $pdo->prepare('DELETE FROM participaciones WHERE id = :id');
        $stmtDel->execute([':id' => $idEliminar]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $contador = contar_participaciones_estudiante($pdo, $sesionId, $estudianteId);

    return [
        'ok' => true,
        'eliminada' => true,
        'participacion_eliminada_id' => $idEliminar,
        'contador' => $contador,
        'mensaje' => 'Última participación deshecha correctamente.',
        'http_status' => 200,
    ];
}
