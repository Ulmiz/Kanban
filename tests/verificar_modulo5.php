<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo '403 — Acceso denegado. Solo ejecutable por consola.';
    exit(1);
}

require_once __DIR__ . '/../src/helpers/config.php';
require_once __DIR__ . '/../src/db/conexion.php';
require_once __DIR__ . '/../src/auth/usuarios.php';
require_once __DIR__ . '/../src/cursos/cursos.php';
require_once __DIR__ . '/../src/cursos/inscripciones.php';
require_once __DIR__ . '/../src/cursos/sesiones.php';
require_once __DIR__ . '/../src/asistencias/asistencias.php';
require_once __DIR__ . '/../src/participaciones/participaciones.php';
require_once __DIR__ . '/../src/reportes/reportes.php';
require_once __DIR__ . '/../src/reportes/grafico_svg.php';

function assert_m5(bool $condicion, string $nombrePrueba): void
{
    if ($condicion) {
        echo "[PASS] {$nombrePrueba}\n";
        return;
    }

    fwrite(STDERR, "[FAIL] {$nombrePrueba}\n");
    exit(1);
}

$pdo = obtener_conexion();
$sufijo = bin2hex(random_bytes(4));

$usuariosCreados = [];
$cursosCreados = [];

try {
    // Actores base
    $profeAId = crear_usuario($pdo, 'Profesor A M5', "profea.{$sufijo}@sgap.local", 'ClaveSegura123!', 'PROFESOR');
    $usuariosCreados[] = $profeAId;
    $profeBId = crear_usuario($pdo, 'Profesor B M5', "profeb.{$sufijo}@sgap.local", 'ClaveSegura123!', 'PROFESOR');
    $usuariosCreados[] = $profeBId;

    $est1Id = crear_usuario($pdo, 'Ana García M5', "est1.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $est1Id;
    $est2Id = crear_usuario($pdo, 'Beto Díaz M5', "est2.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $est2Id;
    $est3SinCursosId = crear_usuario($pdo, 'Carla Nueva M5', "est3.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $est3SinCursosId;

    // Cursos
    $cursoActivo = crear_curso($pdo, $profeAId, 'Curso Reportes M5', 'Pruebas módulo 5');
    $cursoActivoId = (int) $cursoActivo['id'];
    $cursosCreados[] = $cursoActivoId;

    $cursoVacio = crear_curso($pdo, $profeAId, 'Curso Vacío M5', 'Sin registros');
    $cursoVacioId = (int) $cursoVacio['id'];
    $cursosCreados[] = $cursoVacioId;

    $cursoAjeno = crear_curso($pdo, $profeBId, 'Curso Ajeno M5', 'Propiedad Profesor B');
    $cursoAjenoId = (int) $cursoAjeno['id'];
    $cursosCreados[] = $cursoAjenoId;

    inscribir_estudiante_por_codigo($pdo, $est1Id, (string) $cursoActivo['codigo_inscripcion']);
    inscribir_estudiante_por_codigo($pdo, $est2Id, (string) $cursoActivo['codigo_inscripcion']);
    inscribir_estudiante_por_codigo($pdo, $est1Id, (string) $cursoVacio['codigo_inscripcion']);

    // Caso 1 y 4 (lógica): Curso sin registros ni sesiones cerradas
    $repVacio = obtener_estadisticas_estudiantes_curso($pdo, $cursoVacioId);
    $serieVacia = obtener_asistencia_por_sesion($pdo, $cursoVacioId);
    assert_m5(
        $repVacio['sesiones_cerradas'] === 0
        && $repVacio['promedio_asistencia'] === 0.0
        && $repVacio['total_participaciones'] === 0
        && count($repVacio['estudiantes']) === 1
        && $serieVacia === [],
        'Casos 1 y 4 (lógica): Curso sin sesiones cerradas ni registros devuelve ceros y serie vacía'
    );

    // Poblar sesiones, asistencias y participaciones reales
    $s1 = crear_sesion_clase($pdo, $cursoActivoId, $profeAId, '2026-12-01');
    $s1Id = (int) $s1['sesion']['id'];
    $s2 = crear_sesion_clase($pdo, $cursoActivoId, $profeAId, '2026-12-03');
    $s2Id = (int) $s2['sesion']['id'];
    $s3 = crear_sesion_clase($pdo, $cursoActivoId, $profeAId, '2026-12-05');
    $s3Id = (int) $s3['sesion']['id'];
    $s4Abierta = crear_sesion_clase($pdo, $cursoActivoId, $profeAId, '2026-12-06');
    $s4Id = (int) $s4Abierta['sesion']['id'];

    // S1: est1 PRESENTE (2 participaciones + 1 deshecha = 2), est2 PRESENTE (1 participación)
    guardar_asistencia_manual($pdo, $s1Id, $profeAId, [$est1Id => 'PRESENTE', $est2Id => 'PRESENTE']);
    registrar_participacion($pdo, $s1Id, $profeAId, $est1Id);
    registrar_participacion($pdo, $s1Id, $profeAId, $est1Id);
    registrar_participacion($pdo, $s1Id, $profeAId, $est1Id);
    deshacer_ultima_participacion($pdo, $s1Id, $profeAId, $est1Id);
    registrar_participacion($pdo, $s1Id, $profeAId, $est2Id);
    cerrar_sesion_clase($pdo, $s1Id, $profeAId);

    // S2: est1 PRESENTE (1 participación), est2 AUSENTE automático al cerrar
    guardar_asistencia_manual($pdo, $s2Id, $profeAId, [$est1Id => 'PRESENTE']);
    registrar_participacion($pdo, $s2Id, $profeAId, $est1Id);
    cerrar_sesion_clase($pdo, $s2Id, $profeAId);

    // S3: est1 AUSENTE automático, est2 PRESENTE (0 participaciones)
    guardar_asistencia_manual($pdo, $s3Id, $profeAId, [$est2Id => 'PRESENTE']);
    cerrar_sesion_clase($pdo, $s3Id, $profeAId);

    // S4 abierta: est1 PRESENTE en sesión aún abierta (NO debe contar en sesiones cerradas ni gráfico)
    guardar_asistencia_manual($pdo, $s4Id, $profeAId, [$est1Id => 'PRESENTE']);

    // Caso 2: Indicadores globales exactos
    // est1: 2/3 cerradas = 66.67%, 1 falta, 3 participaciones
    // est2: 2/3 cerradas = 66.67%, 1 falta, 1 participación
    // promedio: 66.67%, total participaciones: 4, sesiones cerradas: 3
    $repFull = obtener_estadisticas_estudiantes_curso($pdo, $cursoActivoId);
    $serieFull = obtener_asistencia_por_sesion($pdo, $cursoActivoId);
    $svgFull = generar_grafico_asistencia_svg($serieFull);

    assert_m5(
        $repFull['sesiones_cerradas'] === 3
        && $repFull['total_participaciones'] === 4
        && abs($repFull['promedio_asistencia'] - 66.67) < 0.01
        && count($serieFull) === 3
        && str_contains($svgFull, '2026-12-01')
        && str_contains($svgFull, '2026-12-03')
        && str_contains($svgFull, '2026-12-05')
        && !str_contains($svgFull, '2026-12-06'),
        'Caso 2: Indicadores generales y gráfico por sesiones cerradas excluyendo sesión abierta'
    );

    // Caso 3: Ordenar tabla por cada columna sin alterar valores
    $ordNomDesc = ordenar_tabla_estudiantes($repFull['estudiantes'], 'nombre', 'desc')['filas'];
    $ordPartAsc = ordenar_tabla_estudiantes($repFull['estudiantes'], 'participaciones', 'asc')['filas'];
    $ordPartDesc = ordenar_tabla_estudiantes($repFull['estudiantes'], 'participaciones', 'desc')['filas'];
    assert_m5(
        (int) $ordNomDesc[0]['id'] === $est2Id
        && (int) $ordPartAsc[0]['id'] === $est2Id
        && (int) $ordPartDesc[0]['id'] === $est1Id
        && (int) $ordPartDesc[0]['participaciones'] === 3,
        'Caso 3: Ordenamiento por columnas mantiene integridad de valores'
    );

    // Casos 5, 6, 7 y 9 (lógica): Filtro válido, inválido, vacío y CSV BOM UTF-8
    $rangoInvalido = validar_rango_fechas('2026-12-10', '2026-12-01');
    $rangoValido = validar_rango_fechas('2026-12-01', '2026-12-03');
    $repFiltrado = obtener_estadisticas_estudiantes_curso($pdo, $cursoActivoId, '2026-12-01', '2026-12-03');
    $repSinReg = obtener_estadisticas_estudiantes_curso($pdo, $cursoActivoId, '2026-10-01', '2026-10-10');
    $csvFiltrado = generar_csv_reporte_estudiantes(ordenar_tabla_estudiantes($repFiltrado['estudiantes'], 'participaciones', 'desc')['filas']);

    assert_m5(
        $rangoInvalido['ok'] === false && $rangoInvalido['http_status'] === 422
        && $rangoValido['ok'] === true
        && $repFiltrado['sesiones_cerradas'] === 2
        && $repFiltrado['total_participaciones'] === 4
        && abs($repFiltrado['promedio_asistencia'] - 75.0) < 0.01
        && $repSinReg['sesiones_cerradas'] === 0 && $repSinReg['total_participaciones'] === 0
        && str_starts_with($csvFiltrado, "\xEF\xBB\xBF")
        && str_contains($csvFiltrado, '"Ana García M5",100.00,0,3')
        && str_contains($csvFiltrado, '"Beto Díaz M5",50.00,1,1'),
        'Casos 5, 6, 7 y 9 (lógica): Filtro de fechas, rechazo 422 y CSV UTF-8 BOM exacto'
    );

    // Caso 10 (lógica): Historial del estudiante en sesión cerrada
    $histEst1 = obtener_historial_sesiones_estudiante($pdo, $cursoActivoId, $est1Id);
    assert_m5(
        count($histEst1) === 3
        && $histEst1[0]['fecha'] === '2026-12-05' && $histEst1[0]['estado'] === 'AUSENTE'
        && $histEst1[1]['fecha'] === '2026-12-03' && $histEst1[1]['estado'] === 'PRESENTE' && $histEst1[1]['participaciones'] === 1
        && $histEst1[2]['fecha'] === '2026-12-01' && $histEst1[2]['estado'] === 'PRESENTE' && $histEst1[2]['participaciones'] === 2,
        'Caso 10 (lógica): Historial del estudiante refleja estados y participaciones por sesión cerrada'
    );

    // Pruebas HTTP completas contra 127.0.0.1:8088
    $sock = @fsockopen('127.0.0.1', 8088, $errno, $errstr, 1.0);
    assert_m5($sock !== false, 'Servidor PHP en 127.0.0.1:8088 disponible para pruebas HTTP');
    if ($sock !== false) {
        fclose($sock);
    }

    $httpReq = static function (string $url, string $method, array $post, string $cookie): array {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if ($cookie !== '') {
            curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
        }
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        } elseif ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        }
        $raw = (string) curl_exec($ch);
        $st = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $ct = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        return [
            'status' => $st,
            'headers' => substr($raw, 0, $hs),
            'body' => substr($raw, $hs),
            'content_type' => $ct,
        ];
    };

    $cProfA = sys_get_temp_dir() . "/sgap_m5_pa_{$sufijo}.txt";
    $cEst1 = sys_get_temp_dir() . "/sgap_m5_e1_{$sufijo}.txt";
    $cEst3 = sys_get_temp_dir() . "/sgap_m5_e3_{$sufijo}.txt";

    $httpReq('http://127.0.0.1:8088/login.php', 'POST', ['correo' => "profea.{$sufijo}@sgap.local", 'password' => 'ClaveSegura123!'], $cProfA);
    $httpReq('http://127.0.0.1:8088/login.php', 'POST', ['correo' => "est1.{$sufijo}@sgap.local", 'password' => 'ClaveSegura123!'], $cEst1);
    $httpReq('http://127.0.0.1:8088/login.php', 'POST', ['correo' => "est3.{$sufijo}@sgap.local", 'password' => 'ClaveSegura123!'], $cEst3);

    // Caso 14 HTTP: Visitante sin autenticar -> 302 a login.php
    $rAnon1 = $httpReq("http://127.0.0.1:8088/profesor/reportes.php?id={$cursoActivoId}", 'GET', [], '');
    $rAnon2 = $httpReq("http://127.0.0.1:8088/profesor/reportes_csv.php?id={$cursoActivoId}", 'GET', [], '');
    $rAnon3 = $httpReq('http://127.0.0.1:8088/estudiante/historial.php', 'GET', [], '');
    assert_m5(
        $rAnon1['status'] === 302 && str_contains($rAnon1['headers'], 'login.php')
        && $rAnon2['status'] === 302 && str_contains($rAnon2['headers'], 'login.php')
        && $rAnon3['status'] === 302 && str_contains($rAnon3['headers'], 'login.php'),
        'Caso 14 HTTP: Visitante sin autenticar redirigido a login.php en reportes, CSV e historial'
    );

    // Caso 1 y 4 HTTP: Curso vacío renderiza ceros y mensaje de gráfico vacío
    $rVacio = $httpReq("http://127.0.0.1:8088/profesor/reportes.php?id={$cursoVacioId}", 'GET', [], $cProfA);
    assert_m5(
        $rVacio['status'] === 200
        && str_contains($rVacio['body'], '0 %')
        && str_contains($rVacio['body'], 'No existen sesiones cerradas'),
        'Casos 1 y 4 HTTP: Dashboard de curso sin sesiones cerradas muestra ceros y aviso en gráfico'
    );

    // Caso 5, 6, 7, 8, 9 HTTP: Filtro válido, inválido (422), vacío, limpio y descarga CSV
    $rFiltOk = $httpReq("http://127.0.0.1:8088/profesor/reportes.php?id={$cursoActivoId}&fecha_inicio=2026-12-01&fecha_fin=2026-12-03", 'GET', [], $cProfA);
    $rFiltBad = $httpReq("http://127.0.0.1:8088/profesor/reportes.php?id={$cursoActivoId}&fecha_inicio=2026-12-10&fecha_fin=2026-12-01", 'GET', [], $cProfA);
    $rFiltEmpty = $httpReq("http://127.0.0.1:8088/profesor/reportes.php?id={$cursoActivoId}&fecha_inicio=2026-10-01&fecha_fin=2026-10-10", 'GET', [], $cProfA);
    $rCsv = $httpReq("http://127.0.0.1:8088/profesor/reportes_csv.php?id={$cursoActivoId}&fecha_inicio=2026-12-01&fecha_fin=2026-12-03&orden=participaciones&dir=desc", 'GET', [], $cProfA);
    $rCsvBad = $httpReq("http://127.0.0.1:8088/profesor/reportes_csv.php?id={$cursoActivoId}&fecha_inicio=2026-12-10&fecha_fin=2026-12-01", 'GET', [], $cProfA);
    assert_m5(
        $rFiltOk['status'] === 200 && str_contains($rFiltOk['body'], '75 %')
        && $rFiltBad['status'] === 422 && str_contains($rFiltBad['body'], 'posterior a la fecha final')
        && $rFiltEmpty['status'] === 200 && str_contains($rFiltEmpty['body'], 'No existen registros en el periodo seleccionado')
        && $rCsv['status'] === 200 && str_contains(strtolower($rCsv['content_type']), 'text/csv')
        && str_starts_with($rCsv['body'], "\xEF\xBB\xBF") && str_contains($rCsv['body'], '"Ana García M5",100.00,0,3')
        && $rCsvBad['status'] === 422,
        'Casos 5, 6, 7 y 9 HTTP: Filtros de fechas, rechazo 422 y descarga CSV coincidente'
    );

    // Caso 13 HTTP: Profesor A consulta curso de Profesor B -> 403
    $rProfAjenoDash = $httpReq("http://127.0.0.1:8088/profesor/reportes.php?id={$cursoAjenoId}", 'GET', [], $cProfA);
    $rProfAjenoCsv = $httpReq("http://127.0.0.1:8088/profesor/reportes_csv.php?id={$cursoAjenoId}", 'GET', [], $cProfA);
    $rEstEnDash = $httpReq("http://127.0.0.1:8088/profesor/reportes.php?id={$cursoActivoId}", 'GET', [], $cEst1);
    assert_m5(
        $rProfAjenoDash['status'] === 403 && str_contains($rProfAjenoDash['body'], '403 — Acceso denegado')
        && $rProfAjenoCsv['status'] === 403 && str_contains($rProfAjenoCsv['body'], '403 — Acceso denegado')
        && $rEstEnDash['status'] === 403 && str_contains($rEstEnDash['body'], '403 — Acceso denegado'),
        'Caso 13 HTTP: Acceso 403 a curso ajeno o rol no profesor en dashboard y CSV'
    );

    // Casos 10, 11, 12 y 15 HTTP: Historial estudiante, aislamiento URL, bloqueo mutación y sin registros
    $rHistOk = $httpReq("http://127.0.0.1:8088/estudiante/historial.php?curso_id={$cursoActivoId}", 'GET', [], $cEst1);
    $rHistOtroEst = $httpReq("http://127.0.0.1:8088/estudiante/historial.php?estudiante_id={$est2Id}", 'GET', [], $cEst1);
    $rHistCursoAjeno = $httpReq("http://127.0.0.1:8088/estudiante/historial.php?curso_id={$cursoAjenoId}", 'GET', [], $cEst1);
    $rHistEditPost = $httpReq("http://127.0.0.1:8088/estudiante/historial.php", 'POST', ['accion' => 'eliminar', 'sesion_id' => $s1Id], $cEst1);
    $rHistDelete = $httpReq("http://127.0.0.1:8088/estudiante/historial.php", 'DELETE', [], $cEst1);
    $rHistSinReg = $httpReq("http://127.0.0.1:8088/estudiante/historial.php?curso_id={$cursoVacioId}", 'GET', [], $cEst1);
    $rHistEst3SinCursos = $httpReq('http://127.0.0.1:8088/estudiante/historial.php', 'GET', [], $cEst3);

    assert_m5(
        $rHistOk['status'] === 200
        && str_contains($rHistOk['body'], '66.67 %')
        && str_contains($rHistOk['body'], '2026-12-05')
        && !str_contains($rHistOk['body'], 'Beto Díaz M5')
        && $rHistOtroEst['status'] === 403 && str_contains($rHistOtroEst['body'], '403 — Acceso denegado')
        && $rHistCursoAjeno['status'] === 403 && str_contains($rHistCursoAjeno['body'], '403 — Acceso denegado')
        && $rHistEditPost['status'] === 403 && str_contains($rHistEditPost['body'], '403 — Acceso denegado')
        && $rHistDelete['status'] === 403 && str_contains($rHistDelete['body'], '403 — Acceso denegado')
        && $rHistSinReg['status'] === 200 && str_contains($rHistSinReg['body'], 'Aún no existen registros de sesiones cerradas')
        && $rHistEst3SinCursos['status'] === 200 && str_contains($rHistEst3SinCursos['body'], 'Aún no estás inscrito en ningún curso'),
        'Casos 10, 11, 12 y 15 HTTP: Historial solo lectura, bloqueo URL/mutación (403) y estados vacíos'
    );

    @unlink($cProfA);
    @unlink($cEst1);
    @unlink($cEst3);

    echo "\nTodas las verificaciones de Módulo 5 finalizaron con éxito.\n";
} finally {
    if ($cursosCreados !== []) {
        $inCursos = implode(',', array_map('intval', $cursosCreados));
        $pdo->exec("DELETE p FROM participaciones p INNER JOIN sesiones_clase s ON s.id = p.sesion_id WHERE s.curso_id IN ({$inCursos})");
        $pdo->exec("DELETE a FROM asistencias a INNER JOIN sesiones_clase s ON s.id = a.sesion_id WHERE s.curso_id IN ({$inCursos})");
        $pdo->exec("DELETE FROM sesiones_clase WHERE curso_id IN ({$inCursos})");
        $pdo->exec("DELETE FROM inscripciones WHERE curso_id IN ({$inCursos})");
        $pdo->exec("DELETE FROM cursos WHERE id IN ({$inCursos})");
    }
    if ($usuariosCreados !== []) {
        $inUsuarios = implode(',', array_map('intval', $usuariosCreados));
        $pdo->exec("DELETE FROM participaciones WHERE estudiante_id IN ({$inUsuarios}) OR registrado_por IN ({$inUsuarios})");
        $pdo->exec("DELETE FROM asistencias WHERE estudiante_id IN ({$inUsuarios})");
        $pdo->exec("DELETE FROM inscripciones WHERE estudiante_id IN ({$inUsuarios})");
        $pdo->exec("DELETE FROM usuarios WHERE id IN ({$inUsuarios})");
    }
}
