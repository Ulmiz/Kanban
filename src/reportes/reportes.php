<?php
declare(strict_types=1);

require_once __DIR__ . '/../cursos/cursos.php';
require_once __DIR__ . '/../cursos/inscripciones.php';
require_once __DIR__ . '/../cursos/sesiones.php';

/**
 * Formatea un porcentaje con hasta 2 decimales evitando ceros finales innecesarios.
 */
function formatear_porcentaje(float $valor): string
{
    $redondeado = round($valor, 2);
    $texto = number_format($redondeado, 2, '.', '');
    if (str_contains($texto, '.')) {
        $texto = rtrim(rtrim($texto, '0'), '.');
    }

    return $texto . ' %';
}

/**
 * Valida un rango opcional de fechas (AAAA-MM-DD) y verifica fecha_inicio <= fecha_fin.
 *
 * @return array{ok: bool, activo: bool, fecha_inicio: ?string, fecha_fin: ?string, error: ?string, http_status: int}
 */
function validar_rango_fechas(?string $fechaInicio, ?string $fechaFin): array
{
    $inicio = trim((string) $fechaInicio);
    $fin = trim((string) $fechaFin);

    if ($inicio === '' && $fin === '') {
        return [
            'ok' => true,
            'activo' => false,
            'fecha_inicio' => null,
            'fecha_fin' => null,
            'error' => null,
            'http_status' => 200,
        ];
    }

    if ($inicio !== '') {
        $validacionInicio = validar_fecha_sesion($inicio);
        if ($validacionInicio['ok'] !== true) {
            return [
                'ok' => false,
                'activo' => true,
                'fecha_inicio' => $inicio,
                'fecha_fin' => $fin !== '' ? $fin : null,
                'error' => 'Ingresa fechas válidas en formato AAAA-MM-DD.',
                'http_status' => 422,
            ];
        }
        $inicio = $validacionInicio['fecha'];
    }

    if ($fin !== '') {
        $validacionFin = validar_fecha_sesion($fin);
        if ($validacionFin['ok'] !== true) {
            return [
                'ok' => false,
                'activo' => true,
                'fecha_inicio' => $inicio !== '' ? $inicio : null,
                'fecha_fin' => $fin,
                'error' => 'Ingresa fechas válidas en formato AAAA-MM-DD.',
                'http_status' => 422,
            ];
        }
        $fin = $validacionFin['fecha'];
    }

    if ($inicio !== '' && $fin !== '' && $inicio > $fin) {
        return [
            'ok' => false,
            'activo' => true,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
            'error' => 'La fecha inicial no puede ser posterior a la fecha final.',
            'http_status' => 422,
        ];
    }

    return [
        'ok' => true,
        'activo' => true,
        'fecha_inicio' => $inicio !== '' ? $inicio : null,
        'fecha_fin' => $fin !== '' ? $fin : null,
        'error' => null,
        'http_status' => 200,
    ];
}

/**
 * Construye condiciones SQL preparadas para filtrar por fecha sobre sesiones_clase.
 *
 * @param array<string, mixed> $params
 */
function construir_condicion_fecha_sesiones(
    string $aliasTabla,
    ?string $fechaInicio,
    ?string $fechaFin,
    array &$params
): string {
    $alias = $aliasTabla === 'sc' ? 'sc' : 's';
    $sql = '';

    if ($fechaInicio !== null && $fechaInicio !== '') {
        $sql .= " AND {$alias}.fecha >= :fecha_inicio";
        $params[':fecha_inicio'] = $fechaInicio;
    }

    if ($fechaFin !== null && $fechaFin !== '') {
        $sql .= " AND {$alias}.fecha <= :fecha_fin";
        $params[':fecha_fin'] = $fechaFin;
    }

    return $sql;
}

/**
 * Lista únicamente las sesiones cerradas de un curso, opcionalmente filtradas por rango de fechas.
 *
 * @return list<array<string, mixed>>
 */
function obtener_sesiones_cerradas_curso(
    PDO $pdo,
    int $cursoId,
    ?string $fechaInicio = null,
    ?string $fechaFin = null,
    string $orden = 'ASC'
): array {
    $direccion = strtoupper($orden) === 'DESC' ? 'DESC' : 'ASC';
    $params = [':curso_id' => $cursoId];
    $condicionFecha = construir_condicion_fecha_sesiones('s', $fechaInicio, $fechaFin, $params);

    $sql = "SELECT s.id, s.curso_id, s.fecha, s.estado, s.creado_en, s.cerrada_en
            FROM sesiones_clase s
            WHERE s.curso_id = :curso_id
              AND s.estado = 'CERRADA'
              {$condicionFecha}
            ORDER BY s.fecha {$direccion}, s.id {$direccion}";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $sesiones = [];
    foreach ($stmt->fetchAll() as $fila) {
        $sesiones[] = [
            'id' => (int) $fila['id'],
            'curso_id' => (int) $fila['curso_id'],
            'fecha' => (string) $fila['fecha'],
            'estado' => (string) $fila['estado'],
            'creado_en' => (string) $fila['creado_en'],
            'cerrada_en' => $fila['cerrada_en'] !== null ? (string) $fila['cerrada_en'] : null,
        ];
    }

    return $sesiones;
}

/**
 * Motor compartido de cálculo de asistencia y participaciones (usado en Tareas 13, 14 y 15).
 *
 * @return array{
 *     sesiones_cerradas: int,
 *     total_estudiantes: int,
 *     promedio_asistencia: float,
 *     total_participaciones: int,
 *     estudiantes: list<array{
 *         id: int,
 *         nombre: string,
 *         correo: string,
 *         asistencias: int,
 *         faltas: int,
 *         porcentaje_asistencia: float,
 *         participaciones: int
 *     }>
 * }
 */
function obtener_estadisticas_estudiantes_curso(
    PDO $pdo,
    int $cursoId,
    ?string $fechaInicio = null,
    ?string $fechaFin = null,
    ?int $soloEstudianteId = null
): array {
    $paramsSesiones = [':curso_id' => $cursoId];
    $condFechaSesiones = construir_condicion_fecha_sesiones('s', $fechaInicio, $fechaFin, $paramsSesiones);

    $stmtSesiones = $pdo->prepare(
        "SELECT COUNT(*)
         FROM sesiones_clase s
         WHERE s.curso_id = :curso_id
           AND s.estado = 'CERRADA'
           {$condFechaSesiones}"
    );
    $stmtSesiones->execute($paramsSesiones);
    $sesionesCerradas = (int) $stmtSesiones->fetchColumn();

    $paramsEst = [':curso_id' => $cursoId];
    $filtroEstInscrito = '';
    if ($soloEstudianteId !== null && $soloEstudianteId > 0) {
        $filtroEstInscrito = ' AND u.id = :estudiante_id';
        $paramsEst[':estudiante_id'] = $soloEstudianteId;
    }

    $stmtEst = $pdo->prepare(
        "SELECT u.id, u.nombre, u.correo
         FROM inscripciones i
         INNER JOIN usuarios u ON u.id = i.estudiante_id
         WHERE i.curso_id = :curso_id
           {$filtroEstInscrito}
         ORDER BY u.nombre ASC, u.id ASC"
    );
    $stmtEst->execute($paramsEst);
    $inscritos = $stmtEst->fetchAll();

    if ($inscritos === []) {
        return [
            'sesiones_cerradas' => $sesionesCerradas,
            'total_estudiantes' => 0,
            'promedio_asistencia' => 0.0,
            'total_participaciones' => 0,
            'estudiantes' => [],
        ];
    }

    $paramsAsist = [':curso_id' => $cursoId];
    $condFechaAsist = construir_condicion_fecha_sesiones('s', $fechaInicio, $fechaFin, $paramsAsist);
    $filtroEstAsist = '';
    if ($soloEstudianteId !== null && $soloEstudianteId > 0) {
        $filtroEstAsist = ' AND a.estudiante_id = :estudiante_id';
        $paramsAsist[':estudiante_id'] = $soloEstudianteId;
    }

    $stmtAsist = $pdo->prepare(
        "SELECT a.estudiante_id, COUNT(*) AS total_presentes
         FROM asistencias a
         INNER JOIN sesiones_clase s ON s.id = a.sesion_id
         WHERE s.curso_id = :curso_id
           AND s.estado = 'CERRADA'
           AND a.estado = 'PRESENTE'
           {$condFechaAsist}
           {$filtroEstAsist}
         GROUP BY a.estudiante_id"
    );
    $stmtAsist->execute($paramsAsist);

    $mapaAsistencias = [];
    foreach ($stmtAsist->fetchAll() as $fila) {
        $mapaAsistencias[(int) $fila['estudiante_id']] = (int) $fila['total_presentes'];
    }

    $paramsPart = [':curso_id' => $cursoId];
    $condFechaPart = construir_condicion_fecha_sesiones('s', $fechaInicio, $fechaFin, $paramsPart);
    $filtroEstPart = '';
    if ($soloEstudianteId !== null && $soloEstudianteId > 0) {
        $filtroEstPart = ' AND p.estudiante_id = :estudiante_id';
        $paramsPart[':estudiante_id'] = $soloEstudianteId;
    }

    $stmtPart = $pdo->prepare(
        "SELECT p.estudiante_id, COUNT(*) AS total_participaciones
         FROM participaciones p
         INNER JOIN sesiones_clase s ON s.id = p.sesion_id
         WHERE s.curso_id = :curso_id
           {$condFechaPart}
           {$filtroEstPart}
         GROUP BY p.estudiante_id"
    );
    $stmtPart->execute($paramsPart);

    $mapaParticipaciones = [];
    foreach ($stmtPart->fetchAll() as $fila) {
        $mapaParticipaciones[(int) $fila['estudiante_id']] = (int) $fila['total_participaciones'];
    }

    $estudiantes = [];
    $sumaPorcentajes = 0.0;
    $totalParticipaciones = 0;

    foreach ($inscritos as $fila) {
        $estId = (int) $fila['id'];
        $asistencias = min($sesionesCerradas, $mapaAsistencias[$estId] ?? 0);
        $faltas = max(0, $sesionesCerradas - $asistencias);
        $porcentaje = $sesionesCerradas > 0
            ? round(($asistencias / $sesionesCerradas) * 100, 2)
            : 0.0;
        $participaciones = $mapaParticipaciones[$estId] ?? 0;

        $sumaPorcentajes += $porcentaje;
        $totalParticipaciones += $participaciones;

        $estudiantes[] = [
            'id' => $estId,
            'nombre' => (string) $fila['nombre'],
            'correo' => (string) $fila['correo'],
            'asistencias' => $asistencias,
            'faltas' => $faltas,
            'porcentaje_asistencia' => $porcentaje,
            'participaciones' => $participaciones,
        ];
    }

    $totalEstudiantes = count($estudiantes);
    $promedioAsistencia = ($sesionesCerradas > 0 && $totalEstudiantes > 0)
        ? round($sumaPorcentajes / $totalEstudiantes, 2)
        : 0.0;

    return [
        'sesiones_cerradas' => $sesionesCerradas,
        'total_estudiantes' => $totalEstudiantes,
        'promedio_asistencia' => $promedioAsistencia,
        'total_participaciones' => $totalParticipaciones,
        'estudiantes' => $estudiantes,
    ];
}

/**
 * Ordena las filas de estadísticas individuales por columna permitida sin alterar los datos.
 *
 * @param list<array<string, mixed>> $estudiantes
 * @return array{columna: string, direccion: string, filas: list<array<string, mixed>>}
 */
function ordenar_tabla_estudiantes(array $estudiantes, string $columna = 'nombre', string $direccion = 'asc'): array
{
    $columnasValidas = ['nombre', 'porcentaje_asistencia', 'faltas', 'participaciones'];
    $col = in_array($columna, $columnasValidas, true) ? $columna : 'nombre';
    $dir = strtolower($direccion) === 'desc' ? 'desc' : 'asc';

    $filas = array_values($estudiantes);

    usort($filas, static function (array $a, array $b) use ($col, $dir): int {
        if ($col === 'nombre') {
            $nombreA = function_exists('mb_strtolower') ? mb_strtolower((string) $a['nombre'], 'UTF-8') : strtolower((string) $a['nombre']);
            $nombreB = function_exists('mb_strtolower') ? mb_strtolower((string) $b['nombre'], 'UTF-8') : strtolower((string) $b['nombre']);
            $cmp = strcmp($nombreA, $nombreB);
        } else {
            $cmp = $a[$col] <=> $b[$col];
        }

        if ($cmp === 0) {
            $nombreA = function_exists('mb_strtolower') ? mb_strtolower((string) $a['nombre'], 'UTF-8') : strtolower((string) $a['nombre']);
            $nombreB = function_exists('mb_strtolower') ? mb_strtolower((string) $b['nombre'], 'UTF-8') : strtolower((string) $b['nombre']);
            $cmpNombre = strcmp($nombreA, $nombreB);
            return $cmpNombre !== 0 ? $cmpNombre : ((int) $a['id'] <=> (int) $b['id']);
        }

        return $dir === 'desc' ? -$cmp : $cmp;
    });

    return [
        'columna' => $col,
        'direccion' => $dir,
        'filas' => $filas,
    ];
}

/**
 * Calcula la serie de asistencia por sesión cerrada para el gráfico del curso.
 *
 * @return list<array{sesion_id: int, fecha: string, presentes: int, ausentes: int, total_inscritos: int, porcentaje_asistencia: float}>
 */
function obtener_asistencia_por_sesion(
    PDO $pdo,
    int $cursoId,
    ?string $fechaInicio = null,
    ?string $fechaFin = null
): array {
    $sesiones = obtener_sesiones_cerradas_curso($pdo, $cursoId, $fechaInicio, $fechaFin, 'ASC');
    if ($sesiones === []) {
        return [];
    }

    $stmtInsc = $pdo->prepare('SELECT COUNT(*) FROM inscripciones WHERE curso_id = :curso_id');
    $stmtInsc->execute([':curso_id' => $cursoId]);
    $totalInscritos = (int) $stmtInsc->fetchColumn();

    $paramsPres = [':curso_id' => $cursoId];
    $condFechaPres = construir_condicion_fecha_sesiones('s', $fechaInicio, $fechaFin, $paramsPres);
    $stmtPres = $pdo->prepare(
        "SELECT a.sesion_id, COUNT(*) AS total_presentes
         FROM asistencias a
         INNER JOIN sesiones_clase s ON s.id = a.sesion_id
         INNER JOIN inscripciones i ON i.curso_id = s.curso_id AND i.estudiante_id = a.estudiante_id
         WHERE s.curso_id = :curso_id
           AND s.estado = 'CERRADA'
           AND a.estado = 'PRESENTE'
           {$condFechaPres}
         GROUP BY a.sesion_id"
    );
    $stmtPres->execute($paramsPres);

    $mapaPresentes = [];
    foreach ($stmtPres->fetchAll() as $fila) {
        $mapaPresentes[(int) $fila['sesion_id']] = (int) $fila['total_presentes'];
    }

    $serie = [];
    foreach ($sesiones as $sesion) {
        $sid = (int) $sesion['id'];
        $presentes = min($totalInscritos, $mapaPresentes[$sid] ?? 0);
        $ausentes = max(0, $totalInscritos - $presentes);
        $porcentaje = $totalInscritos > 0
            ? round(($presentes / $totalInscritos) * 100, 2)
            : 0.0;

        $serie[] = [
            'sesion_id' => $sid,
            'fecha' => (string) $sesion['fecha'],
            'presentes' => $presentes,
            'ausentes' => $ausentes,
            'total_inscritos' => $totalInscritos,
            'porcentaje_asistencia' => $porcentaje,
        ];
    }

    return $serie;
}

/**
 * Obtiene el historial por sesión cerrada de un estudiante dentro de un curso en orden descendente.
 *
 * @return list<array{sesion_id: int, fecha: string, estado: string, origen: string, participaciones: int}>
 */
function obtener_historial_sesiones_estudiante(PDO $pdo, int $cursoId, int $estudianteId): array
{
    $sql = "SELECT s.id AS sesion_id,
                   s.fecha,
                   a.estado AS estado_asistencia,
                   a.origen AS origen_asistencia,
                   COALESCE(pc.total_participaciones, 0) AS total_participaciones
            FROM sesiones_clase s
            LEFT JOIN asistencias a
                ON a.sesion_id = s.id AND a.estudiante_id = :est_asist
            LEFT JOIN (
                SELECT sesion_id, COUNT(*) AS total_participaciones
                FROM participaciones
                WHERE estudiante_id = :est_part
                GROUP BY sesion_id
            ) pc ON pc.sesion_id = s.id
            WHERE s.curso_id = :curso_id
              AND s.estado = 'CERRADA'
            ORDER BY s.fecha DESC, s.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':est_asist' => $estudianteId,
        ':est_part' => $estudianteId,
        ':curso_id' => $cursoId,
    ]);

    $historial = [];
    foreach ($stmt->fetchAll() as $fila) {
        $estado = $fila['estado_asistencia'] !== null ? (string) $fila['estado_asistencia'] : 'AUSENTE';
        $origen = $fila['origen_asistencia'] !== null ? (string) $fila['origen_asistencia'] : 'SIN_REGISTRO';

        $historial[] = [
            'sesion_id' => (int) $fila['sesion_id'],
            'fecha' => (string) $fila['fecha'],
            'estado' => $estado,
            'origen' => $origen,
            'participaciones' => (int) $fila['total_participaciones'],
        ];
    }

    return $historial;
}

/**
 * Genera el contenido CSV en UTF-8 con BOM compatible con Excel para la tabla de estudiantes.
 *
 * @param list<array<string, mixed>> $filas
 */
function generar_csv_reporte_estudiantes(array $filas): string
{
    $stream = fopen('php://temp', 'r+');
    if ($stream === false) {
        throw new RuntimeException('No se pudo inicializar el flujo temporal para exportar CSV.');
    }

    fwrite($stream, "\xEF\xBB\xBF");
    fputcsv($stream, ['Estudiante', 'Porcentaje de asistencia (%)', 'Faltas', 'Puntos de participación'], ',', '"', '');

    foreach ($filas as $fila) {
        fputcsv(
            $stream,
            [
                (string) ($fila['nombre'] ?? ''),
                number_format((float) ($fila['porcentaje_asistencia'] ?? 0), 2, '.', ''),
                (int) ($fila['faltas'] ?? 0),
                (int) ($fila['participaciones'] ?? 0),
            ],
            ',',
            '"',
            ''
        );
    }

    rewind($stream);
    $contenido = (string) stream_get_contents($stream);
    fclose($stream);

    return $contenido;
}
