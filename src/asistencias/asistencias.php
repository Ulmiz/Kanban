<?php
declare(strict_types=1);

require_once __DIR__ . '/../cursos/sesiones.php';
require_once __DIR__ . '/../cursos/inscripciones.php';

/**
 * Genera o renueva el token QR de una sesión ABIERTA con vigencia de 15 minutos.
 *
 * @return array<string, mixed>
 */
function generar_o_renovar_qr_sesion(PDO $pdo, int $sesionId, int $profesorId): array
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
            'error' => 'No tienes permisos para generar el código QR de esta sesión.',
            'http_status' => 403,
        ];
    }

    if ((string) $sesion['estado'] !== 'ABIERTA') {
        return [
            'ok' => false,
            'error' => 'Solo se puede generar o renovar un código QR para una sesión abierta.',
            'http_status' => 409,
        ];
    }

    $esRenovacion = !empty($sesion['qr_token']);

    for ($intento = 0; $intento < 5; $intento++) {
        $token = bin2hex(random_bytes(24)); // 192 bits >= 128 bits, independiente del id
        try {
            $sql = "UPDATE sesiones_clase
                    SET qr_token = :token,
                        qr_expira_en = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                    WHERE id = :id AND estado = 'ABIERTA'";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':token' => $token,
                ':id' => $sesionId,
            ]);

            $sesionActualizada = obtener_sesion_por_id($pdo, $sesionId);
            if ($sesionActualizada === null) {
                throw new RuntimeException('No se pudo recuperar la sesión después de generar el QR.');
            }

            return [
                'ok' => true,
                'sesion' => $sesionActualizada,
                'es_renovacion' => $esRenovacion,
                'http_status' => 200,
            ];
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                continue;
            }
            throw $e;
        }
    }

    throw new RuntimeException('No se pudo generar un token QR único después de varios intentos.');
}

/**
 * Busca una sesión a partir de su token QR vigente o previo.
 *
 * @return array<string, mixed>|null
 */
function obtener_sesion_por_qr_token(PDO $pdo, string $token): ?array
{
    $tokenLimpio = trim($token);
    if ($tokenLimpio === '') {
        return null;
    }

    $sql = 'SELECT s.id, s.curso_id, s.fecha, s.estado, s.qr_token, s.qr_expira_en,
                   s.creado_en, s.cerrada_en,
                   (s.qr_expira_en IS NOT NULL AND s.qr_expira_en > NOW()) AS qr_vigente,
                   c.nombre AS curso_nombre, c.codigo_inscripcion AS curso_codigo,
                   c.archivado AS curso_archivado, c.profesor_id
            FROM sesiones_clase s
            INNER JOIN cursos c ON c.id = s.curso_id
            WHERE s.qr_token = :token
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':token' => $tokenLimpio]);
    $fila = $stmt->fetch();

    return $fila === false ? null : mapear_sesion($fila);
}

/**
 * Obtiene el registro existente de asistencia para un par (sesión, estudiante).
 *
 * @return array<string, mixed>|null
 */
function obtener_asistencia_estudiante(PDO $pdo, int $sesionId, int $estudianteId): ?array
{
    $sql = 'SELECT id, sesion_id, estudiante_id, estado, origen, registrado_en, actualizado_en
            FROM asistencias
            WHERE sesion_id = :sesion_id AND estudiante_id = :estudiante_id
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':sesion_id' => $sesionId,
        ':estudiante_id' => $estudianteId,
    ]);
    $fila = $stmt->fetch();

    if ($fila === false) {
        return null;
    }

    return [
        'id' => (int) $fila['id'],
        'sesion_id' => (int) $fila['sesion_id'],
        'estudiante_id' => (int) $fila['estudiante_id'],
        'estado' => (string) $fila['estado'],
        'origen' => (string) $fila['origen'],
        'registrado_en' => (string) $fila['registrado_en'],
        'actualizado_en' => (string) $fila['actualizado_en'],
    ];
}

/**
 * Valida en servidor el escaneo QR y registra la asistencia (PRESENTE, QR) sin duplicar ni pisar MANUAL.
 *
 * @return array<string, mixed>
 */
function registrar_asistencia_por_qr(PDO $pdo, int $estudianteId, string $token): array
{
    $tokenLimpio = trim($token);
    if ($tokenLimpio === '') {
        return [
            'ok' => false,
            'error' => 'El código QR no es válido o fue reemplazado por uno nuevo.',
            'http_status' => 404,
        ];
    }

    $sesion = obtener_sesion_por_qr_token($pdo, $tokenLimpio);
    if ($sesion === null) {
        return [
            'ok' => false,
            'error' => 'El código QR no es válido o fue reemplazado por uno nuevo.',
            'http_status' => 404,
        ];
    }

    if (verificar_cuenta_estudiante($pdo, $estudianteId) === null) {
        return [
            'ok' => false,
            'error' => 'Solo cuentas con rol ESTUDIANTE pueden registrar asistencia mediante QR.',
            'http_status' => 403,
        ];
    }

    if ((string) $sesion['estado'] !== 'ABIERTA') {
        return [
            'ok' => false,
            'error' => 'El código QR pertenece a una sesión cerrada y ya no admite registros de asistencia.',
            'sesion' => $sesion,
            'http_status' => 409,
        ];
    }

    if (empty($sesion['qr_vigente'])) {
        return [
            'ok' => false,
            'error' => 'El código QR ha vencido. Solicita al profesor que genere uno nuevo.',
            'sesion' => $sesion,
            'http_status' => 410,
        ];
    }

    $cursoId = (int) $sesion['curso_id'];
    if (!esta_inscrito_en_curso($pdo, $cursoId, $estudianteId)) {
        return [
            'ok' => false,
            'error' => 'No estás inscrito en este curso y no puedes registrar asistencia en esta sesión.',
            'sesion' => $sesion,
            'http_status' => 403,
        ];
    }

    $sesionId = (int) $sesion['id'];
    $existente = obtener_asistencia_estudiante($pdo, $sesionId, $estudianteId);
    if ($existente !== null) {
        return [
            'ok' => true,
            'ya_registrada' => true,
            'asistencia' => $existente,
            'sesion' => $sesion,
            'mensaje' => 'Tu asistencia ya está registrada en esta sesión.',
            'http_status' => 200,
        ];
    }

    try {
        $sql = "INSERT INTO asistencias (sesion_id, estudiante_id, estado, origen)
                VALUES (:sesion_id, :estudiante_id, 'PRESENTE', 'QR')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':sesion_id' => $sesionId,
            ':estudiante_id' => $estudianteId,
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            $duplicada = obtener_asistencia_estudiante($pdo, $sesionId, $estudianteId);
            return [
                'ok' => true,
                'ya_registrada' => true,
                'asistencia' => $duplicada,
                'sesion' => $sesion,
                'mensaje' => 'Tu asistencia ya está registrada en esta sesión.',
                'http_status' => 200,
            ];
        }
        throw $e;
    }

    $nueva = obtener_asistencia_estudiante($pdo, $sesionId, $estudianteId);

    return [
        'ok' => true,
        'ya_registrada' => false,
        'asistencia' => $nueva,
        'sesion' => $sesion,
        'mensaje' => 'Asistencia registrada correctamente como PRESENTE.',
        'http_status' => 200,
    ];
}

/**
 * Lista todos los estudiantes inscritos del curso junto con su asistencia actual en la sesión.
 *
 * @return list<array<string, mixed>>
 */
function listar_asistencia_sesion(PDO $pdo, int $cursoId, int $sesionId): array
{
    $sql = 'SELECT u.id AS estudiante_id, u.nombre, u.correo,
                   a.id AS asistencia_id, a.estado, a.origen, a.registrado_en, a.actualizado_en
            FROM inscripciones i
            INNER JOIN usuarios u ON u.id = i.estudiante_id
            LEFT JOIN asistencias a
                ON a.sesion_id = :sesion_id
               AND a.estudiante_id = u.id
            WHERE i.curso_id = :curso_id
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
            'asistencia_id' => $fila['asistencia_id'] !== null ? (int) $fila['asistencia_id'] : null,
            'estado' => $fila['estado'] !== null ? (string) $fila['estado'] : null,
            'origen' => $fila['origen'] !== null ? (string) $fila['origen'] : null,
            'registrado_en' => $fila['registrado_en'] !== null ? (string) $fila['registrado_en'] : null,
            'actualizado_en' => $fila['actualizado_en'] !== null ? (string) $fila['actualizado_en'] : null,
        ];
    }

    return $filas;
}

/**
 * Guarda o actualiza la asistencia manual de estudiantes inscritos en una sesión del profesor propietario.
 *
 * @param array<int|string, mixed> $estadosPorEstudiante
 * @return array<string, mixed>
 */
function guardar_asistencia_manual(PDO $pdo, int $sesionId, int $profesorId, array $estadosPorEstudiante): array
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
            'error' => 'No tienes permisos para modificar la asistencia de esta sesión.',
            'http_status' => 403,
        ];
    }

    if ($estadosPorEstudiante === []) {
        return [
            'ok' => false,
            'error' => 'No se recibieron registros de asistencia para guardar.',
            'http_status' => 422,
        ];
    }

    $cursoId = (int) $sesion['curso_id'];
    $normalizados = [];

    foreach ($estadosPorEstudiante as $estIdRaw => $estadoRaw) {
        $estId = is_int($estIdRaw) ? $estIdRaw : (ctype_digit((string) $estIdRaw) ? (int) $estIdRaw : 0);
        if ($estId <= 0 || !esta_inscrito_en_curso($pdo, $cursoId, $estId)) {
            return [
                'ok' => false,
                'error' => 'No es posible registrar asistencia para un estudiante que no está inscrito en este curso.',
                'http_status' => 403,
            ];
        }

        $estado = strtoupper(trim((string) $estadoRaw));
        if ($estado === '') {
            continue;
        }
        if (!in_array($estado, ['PRESENTE', 'AUSENTE'], true)) {
            return [
                'ok' => false,
                'error' => 'Estado de asistencia inválido. Selecciona PRESENTE o AUSENTE.',
                'http_status' => 422,
            ];
        }

        $normalizados[$estId] = $estado;
    }

    if ($normalizados === []) {
        return [
            'ok' => false,
            'error' => 'Selecciona al menos un estado (PRESENTE o AUSENTE) antes de guardar.',
            'http_status' => 422,
        ];
    }

    try {
        $pdo->beginTransaction();

        $sql = "INSERT INTO asistencias (sesion_id, estudiante_id, estado, origen)
                VALUES (:sesion_id, :estudiante_id, :estado, 'MANUAL')
                ON DUPLICATE KEY UPDATE
                    estado = VALUES(estado),
                    origen = 'MANUAL',
                    actualizado_en = NOW()";
        $stmt = $pdo->prepare($sql);

        foreach ($normalizados as $estId => $estado) {
            $stmt->execute([
                ':sesion_id' => $sesionId,
                ':estudiante_id' => $estId,
                ':estado' => $estado,
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'ok' => true,
        'actualizados' => count($normalizados),
        'mensaje' => 'Asistencia manual guardada correctamente.',
        'http_status' => 200,
    ];
}
