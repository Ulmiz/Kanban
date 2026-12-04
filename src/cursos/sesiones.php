<?php
declare(strict_types=1);

require_once __DIR__ . '/cursos.php';

/**
 * Valida una fecha de sesión en formato estricto YYYY-MM-DD (AAAA-MM-DD).
 *
 * @return array{ok: bool, fecha: string, error: ?string}
 */
function validar_fecha_sesion(string $fecha): array
{
    $fechaLimpia = trim($fecha);
    if ($fechaLimpia === '') {
        return [
            'ok' => false,
            'fecha' => '',
            'error' => 'Ingresa una fecha válida en formato AAAA-MM-DD.',
        ];
    }

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaLimpia);
    if ($dt === false || $dt->format('Y-m-d') !== $fechaLimpia) {
        return [
            'ok' => false,
            'fecha' => $fechaLimpia,
            'error' => 'Ingresa una fecha válida en formato AAAA-MM-DD.',
        ];
    }

    return [
        'ok' => true,
        'fecha' => $fechaLimpia,
        'error' => null,
    ];
}

/**
 * Normaliza una fila de sesiones_clase.
 *
 * @param array<string, mixed> $fila
 * @return array<string, mixed>
 */
function mapear_sesion(array $fila): array
{
    $sesion = [
        'id' => (int) $fila['id'],
        'curso_id' => (int) $fila['curso_id'],
        'fecha' => (string) $fila['fecha'],
        'estado' => (string) $fila['estado'],
        'qr_token' => ($fila['qr_token'] ?? null) !== null ? (string) $fila['qr_token'] : null,
        'qr_expira_en' => ($fila['qr_expira_en'] ?? null) !== null ? (string) $fila['qr_expira_en'] : null,
        'creado_en' => (string) $fila['creado_en'],
        'cerrada_en' => $fila['cerrada_en'] !== null ? (string) $fila['cerrada_en'] : null,
    ];

    if (array_key_exists('qr_vigente', $fila)) {
        $sesion['qr_vigente'] = ((int) $fila['qr_vigente']) === 1;
    }

    if (array_key_exists('curso_nombre', $fila)) {
        $sesion['curso_nombre'] = (string) $fila['curso_nombre'];
    }
    if (array_key_exists('curso_codigo', $fila)) {
        $sesion['curso_codigo'] = (string) $fila['curso_codigo'];
    }
    if (array_key_exists('curso_archivado', $fila)) {
        $sesion['curso_archivado'] = (int) $fila['curso_archivado'];
    }
    if (array_key_exists('profesor_id', $fila)) {
        $sesion['profesor_id'] = (int) $fila['profesor_id'];
    }

    return $sesion;
}

/**
 * Obtiene una sesión por su ID junto con datos del curso propietario.
 *
 * @return array<string, mixed>|null
 */
function obtener_sesion_por_id(PDO $pdo, int $sesionId): ?array
{
    if ($sesionId <= 0) {
        return null;
    }

    $sql = 'SELECT s.id, s.curso_id, s.fecha, s.estado, s.qr_token, s.qr_expira_en,
                   s.creado_en, s.cerrada_en,
                   (s.qr_expira_en IS NOT NULL AND s.qr_expira_en > NOW()) AS qr_vigente,
                   c.nombre AS curso_nombre, c.codigo_inscripcion AS curso_codigo,
                   c.archivado AS curso_archivado, c.profesor_id
            FROM sesiones_clase s
            INNER JOIN cursos c ON c.id = s.curso_id
            WHERE s.id = :id
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $sesionId]);
    $fila = $stmt->fetch();

    return $fila === false ? null : mapear_sesion($fila);
}

/**
 * Verifica existencia y propiedad de la sesión; responde 404 si no existe o 403 si pertenece a otro profesor.
 *
 * @return array<string, mixed>
 */
function obtener_sesion_de_profesor(PDO $pdo, int $sesionId, int $profesorId): array
{
    $sesion = obtener_sesion_por_id($pdo, $sesionId);

    if ($sesion === null) {
        http_response_code(404);
        $tituloPagina = 'Sesión no encontrada';
        require __DIR__ . '/../../views/layouts/header.php';
        ?>
        <section class="card card-narrow">
            <div class="alert alert-error" role="alert">
                <strong>Sesión no encontrada</strong>
                <p>La sesión solicitada no existe.</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="<?= e(app_url('profesor/cursos.php')) ?>">Volver a mis cursos</a>
            </div>
        </section>
        <?php
        require __DIR__ . '/../../views/layouts/footer.php';
        exit;
    }

    if ((int) ($sesion['profesor_id'] ?? 0) !== $profesorId) {
        log_event('WARNING', 'Acceso denegado 403 a sesión de curso ajeno', [
            'usuario_id' => $profesorId,
            'sesion_id' => $sesionId,
            'propietario_id' => (int) ($sesion['profesor_id'] ?? 0),
        ]);
        mostrar_error_403('No tienes permisos para consultar o administrar esta sesión.');
    }

    return $sesion;
}

/**
 * Lista todas las sesiones registradas de un curso ordenadas por fecha más reciente.
 *
 * @return list<array<string, mixed>>
 */
function listar_sesiones_curso(PDO $pdo, int $cursoId): array
{
    $sql = 'SELECT id, curso_id, fecha, estado, qr_token, qr_expira_en, creado_en, cerrada_en
            FROM sesiones_clase
            WHERE curso_id = :curso_id
            ORDER BY fecha DESC, id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':curso_id' => $cursoId]);

    $sesiones = [];
    foreach ($stmt->fetchAll() as $fila) {
        $sesiones[] = mapear_sesion($fila);
    }

    return $sesiones;
}

/**
 * Crea una nueva sesión de clase con estado inicial ABIERTA validando fecha, propiedad y curso activo.
 *
 * @return array<string, mixed>
 */
function crear_sesion_clase(PDO $pdo, int $cursoId, int $profesorId, string $fecha): array
{
    $validacionFecha = validar_fecha_sesion($fecha);
    if ($validacionFecha['ok'] !== true) {
        return [
            'ok' => false,
            'error' => (string) $validacionFecha['error'],
            'http_status' => 422,
        ];
    }

    $curso = obtener_curso_por_id($pdo, $cursoId);
    if ($curso === null) {
        return [
            'ok' => false,
            'error' => 'El curso solicitado no existe.',
            'http_status' => 404,
        ];
    }

    if ((int) $curso['profesor_id'] !== $profesorId) {
        return [
            'ok' => false,
            'error' => 'No tienes permisos para crear sesiones en este curso.',
            'http_status' => 403,
        ];
    }

    $errorBloqueo = validar_curso_activo_para_operacion($curso, 'nuevas sesiones');
    if ($errorBloqueo !== null) {
        return [
            'ok' => false,
            'error' => $errorBloqueo,
            'http_status' => 409,
        ];
    }

    $sql = "INSERT INTO sesiones_clase (curso_id, fecha, estado)
            VALUES (:curso_id, :fecha, 'ABIERTA')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':curso_id' => $cursoId,
        ':fecha' => $validacionFecha['fecha'],
    ]);

    $sesionId = (int) $pdo->lastInsertId();
    $sesion = obtener_sesion_por_id($pdo, $sesionId);
    if ($sesion === null) {
        throw new RuntimeException('No se pudo recuperar la sesión recién creada.');
    }

    return [
        'ok' => true,
        'sesion' => $sesion,
        'http_status' => 201,
    ];
}

/**
 * Cierra una sesión abierta de forma idempotente verificando al propietario.
 *
 * @return array<string, mixed>
 */
function cerrar_sesion_clase(PDO $pdo, int $sesionId, int $profesorId): array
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
            'error' => 'No tienes permisos para cerrar esta sesión.',
            'http_status' => 403,
        ];
    }

    if ((string) $sesion['estado'] === 'CERRADA') {
        return [
            'ok' => true,
            'ya_cerrada' => true,
            'sesion' => $sesion,
            'mensaje' => 'La sesión ya se encontraba cerrada. Su estado e información se conservan sin cambios.',
            'http_status' => 200,
        ];
    }

    try {
        $pdo->beginTransaction();

        $sql = "UPDATE sesiones_clase
                SET estado = 'CERRADA',
                    cerrada_en = COALESCE(cerrada_en, NOW())
                WHERE id = :id AND estado = 'ABIERTA'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $sesionId]);

        $sqlAusentes = "INSERT INTO asistencias (sesion_id, estudiante_id, estado, origen)
                        SELECT :sid_ins, i.estudiante_id, 'AUSENTE', 'CIERRE_AUTO'
                        FROM inscripciones i
                        WHERE i.curso_id = :curso_id
                          AND NOT EXISTS (
                              SELECT 1
                              FROM asistencias a
                              WHERE a.sesion_id = :sid_chk
                                AND a.estudiante_id = i.estudiante_id
                          )";
        $stmtAusentes = $pdo->prepare($sqlAusentes);
        $stmtAusentes->execute([
            ':sid_ins' => $sesionId,
            ':curso_id' => (int) $sesion['curso_id'],
            ':sid_chk' => $sesionId,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $sesionActualizada = obtener_sesion_por_id($pdo, $sesionId);
    if ($sesionActualizada === null) {
        throw new RuntimeException('No se pudo recuperar la sesión tras cerrarla.');
    }

    return [
        'ok' => true,
        'ya_cerrada' => false,
        'sesion' => $sesionActualizada,
        'mensaje' => 'Sesión cerrada correctamente. Su información se conserva para consulta.',
        'http_status' => 200,
    ];
}

/**
 * Indica si la sesión está ABIERTA y tiene un código QR vigente.
 */
function sesion_tiene_qr_activo(array $sesion): bool
{
    return (string) ($sesion['estado'] ?? '') === 'ABIERTA'
        && !empty($sesion['qr_token'])
        && !empty($sesion['qr_vigente']);
}
