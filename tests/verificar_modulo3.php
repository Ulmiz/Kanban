<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers/config.php';
require_once __DIR__ . '/../src/db/conexion.php';
require_once __DIR__ . '/../src/auth/usuarios.php';
require_once __DIR__ . '/../src/cursos/inscripciones.php';
require_once __DIR__ . '/../src/asistencias/asistencias.php';
require_once __DIR__ . '/../src/asistencias/qr_svg.php';

function assert_m3(bool $condicion, string $nombrePrueba): void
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
    // 1. Verificar DDL de sesiones_clase y asistencias
    $ddlSes = (string) ($pdo->query('SHOW CREATE TABLE sesiones_clase')->fetch()['Create Table'] ?? '');
    $ddlAsi = (string) ($pdo->query('SHOW CREATE TABLE asistencias')->fetch()['Create Table'] ?? '');
    assert_m3(
        str_contains($ddlSes, 'qr_token')
        && str_contains($ddlSes, 'qr_expira_en')
        && str_contains($ddlSes, 'uq_sesiones_qr_token'),
        'Tabla sesiones_clase incluye qr_token UNIQUE y qr_expira_en'
    );
    assert_m3(
        str_contains($ddlAsi, 'uq_asistencias_sesion_estudiante')
        && str_contains($ddlAsi, 'fk_asistencias_sesion')
        && str_contains($ddlAsi, 'fk_asistencias_estudiante')
        && str_contains($ddlAsi, "enum('QR','MANUAL','CIERRE_AUTO')"),
        'Tabla asistencias incluye FKs, origen y UNIQUE(sesion_id, estudiante_id)'
    );

    // 2. Preparar actores y cursos
    $profeAId = crear_usuario($pdo, 'Profe A Mod3', "profea.{$sufijo}@sgap.local", 'ClaveSegura123!', 'PROFESOR');
    $usuariosCreados[] = $profeAId;
    $profeBId = crear_usuario($pdo, 'Profe B Mod3', "profeb.{$sufijo}@sgap.local", 'ClaveSegura123!', 'PROFESOR');
    $usuariosCreados[] = $profeBId;

    $est1Id = crear_usuario($pdo, 'Est Uno Mod3', "est1.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $est1Id;
    $est2Id = crear_usuario($pdo, 'Est Dos Mod3', "est2.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $est2Id;
    $est3NoInscritoId = crear_usuario($pdo, 'Est Tres Ajeno', "est3.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $est3NoInscritoId;

    $curso = crear_curso($pdo, $profeAId, 'Seguridad Informática', 'Curso de pruebas M3');
    $cursoId = (int) $curso['id'];
    $cursosCreados[] = $cursoId;

    inscribir_estudiante_por_codigo($pdo, $est1Id, (string) $curso['codigo_inscripcion']);
    inscribir_estudiante_por_codigo($pdo, $est2Id, (string) $curso['codigo_inscripcion']);

    $sesionRes = crear_sesion_clase($pdo, $cursoId, $profeAId, '2026-12-03');
    $sesionId = (int) $sesionRes['sesion']['id'];

    // 3. Tarea 8: Generación de QR, bits >= 128, SVG válido, permisos y renovación
    $qrProfeB = generar_o_renovar_qr_sesion($pdo, $sesionId, $profeBId);
    assert_m3($qrProfeB['ok'] === false && (int) $qrProfeB['http_status'] === 403, 'Profesor B bloqueado al intentar generar QR');

    $qr1Res = generar_o_renovar_qr_sesion($pdo, $sesionId, $profeAId);
    $token1 = (string) ($qr1Res['sesion']['qr_token'] ?? '');
    assert_m3(
        $qr1Res['ok'] === true
        && strlen($token1) >= 32 // 48 hex chars = 192 bits >= 128 bits
        && $token1 !== (string) $sesionId
        && sesion_tiene_qr_activo($qr1Res['sesion']),
        'QR generado con token aleatorio >= 128 bits distinto al ID de sesión y vigencia 15 min'
    );

    $svg = generar_qr_svg('http://127.0.0.1:8088/estudiante/asistencia_qr.php?token=' . $token1);
    assert_m3(str_contains($svg, '<svg ') && str_contains($svg, '<path '), 'Generador SVG puro produce un código QR válido');

    $qr2Res = generar_o_renovar_qr_sesion($pdo, $sesionId, $profeAId);
    $token2 = (string) ($qr2Res['sesion']['qr_token'] ?? '');
    assert_m3(
        $qr2Res['ok'] === true && $token2 !== '' && $token2 !== $token1 && ($qr2Res['es_renovacion'] ?? false) === true,
        'Renovar QR genera nuevo token e invalida el anterior'
    );

    // 4. Tarea 9: Rechazos QR sin insertar fila alguna
    $rInexistente = registrar_asistencia_por_qr($pdo, $est1Id, 'token_que_no_existe_123456');
    assert_m3($rInexistente['ok'] === false && (int) $rInexistente['http_status'] === 404, 'Rechazo token inexistente');

    $rRenovado = registrar_asistencia_por_qr($pdo, $est1Id, $token1);
    assert_m3($rRenovado['ok'] === false && (int) $rRenovado['http_status'] === 404, 'Rechazo token renovado/invalidado');

    $rNoInscrito = registrar_asistencia_por_qr($pdo, $est3NoInscritoId, $token2);
    assert_m3($rNoInscrito['ok'] === false && (int) $rNoInscrito['http_status'] === 403, 'Rechazo estudiante no inscrito');

    // Simular QR vencido y comprobar rechazo 410
    $pdo->prepare('UPDATE sesiones_clase SET qr_expira_en = DATE_SUB(NOW(), INTERVAL 5 MINUTE) WHERE id = :id')
        ->execute([':id' => $sesionId]);
    $rVencido = registrar_asistencia_por_qr($pdo, $est1Id, $token2);
    assert_m3($rVencido['ok'] === false && (int) $rVencido['http_status'] === 410, 'Rechazo token vencido');

    $cntTrasRechazos = (int) $pdo->query("SELECT COUNT(*) FROM asistencias WHERE sesion_id = {$sesionId}")->fetchColumn();
    assert_m3($cntTrasRechazos === 0, 'Ningún rechazo generó registros en asistencias');

    // Renovar para probar registro válido y duplicado
    $qr3Res = generar_o_renovar_qr_sesion($pdo, $sesionId, $profeAId);
    $token3 = (string) $qr3Res['sesion']['qr_token'];

    $rValido = registrar_asistencia_por_qr($pdo, $est1Id, $token3);
    assert_m3(
        $rValido['ok'] === true
        && ($rValido['ya_registrada'] ?? true) === false
        && ($rValido['asistencia']['estado'] ?? '') === 'PRESENTE'
        && ($rValido['asistencia']['origen'] ?? '') === 'QR',
        'Escaneo QR válido registra PRESENTE con origen QR'
    );

    $rDup = registrar_asistencia_por_qr($pdo, $est1Id, $token3);
    $cntDup = (int) $pdo->query("SELECT COUNT(*) FROM asistencias WHERE sesion_id = {$sesionId} AND estudiante_id = {$est1Id}")->fetchColumn();
    assert_m3(
        $rDup['ok'] === true && ($rDup['ya_registrada'] ?? false) === true && $cntDup === 1,
        'Segundo escaneo QR informa ya registrada y conserva 1 solo registro'
    );

    // 5. Tarea 10: Lista, corrección manual, prioridad manual y rechazo ajenos
    $lista = listar_asistencia_sesion($pdo, $cursoId, $sesionId);
    assert_m3(count($lista) === 2, 'Lista muestra a los 2 inscritos (Est1 con QR, Est2 sin registro)');

    $rManualProfeB = guardar_asistencia_manual($pdo, $sesionId, $profeBId, [$est1Id => 'AUSENTE']);
    assert_m3($rManualProfeB['ok'] === false && (int) $rManualProfeB['http_status'] === 403, 'Profesor B bloqueado en asistencia manual');

    $rManualAjeno = guardar_asistencia_manual($pdo, $sesionId, $profeAId, [$est3NoInscritoId => 'PRESENTE']);
    assert_m3($rManualAjeno['ok'] === false && (int) $rManualAjeno['http_status'] === 403, 'Rechaza estudiante ajeno no inscrito en corrección manual');

    $rManualOk = guardar_asistencia_manual($pdo, $sesionId, $profeAId, [$est1Id => 'AUSENTE']);
    assert_m3($rManualOk['ok'] === true, 'Profesor corrige manualmente Est1 a AUSENTE');

    // Prioridad manual: un nuevo escaneo QR NO debe sobrescribir la corrección manual
    $rQrPostManual = registrar_asistencia_por_qr($pdo, $est1Id, $token3);
    $asistEst1 = obtener_asistencia_estudiante($pdo, $sesionId, $est1Id);
    assert_m3(
        $rQrPostManual['ok'] === true
        && ($rQrPostManual['ya_registrada'] ?? false) === true
        && $asistEst1 !== null
        && $asistEst1['estado'] === 'AUSENTE'
        && $asistEst1['origen'] === 'MANUAL',
        'Prioridad manual: escaneo QR posterior NO sobrescribe corrección MANUAL'
    );

    // 6. Cierre de sesión: invalida QR, marca AUSENTE (CIERRE_AUTO) a Est2 sin tocar Est1
    $resCierre = cerrar_sesion_clase($pdo, $sesionId, $profeAId);
    assert_m3($resCierre['ok'] === true && $resCierre['sesion']['estado'] === 'CERRADA', 'Cierre de sesión cambia estado a CERRADA');

    $rQrCerrada = registrar_asistencia_por_qr($pdo, $est2Id, $token3);
    assert_m3($rQrCerrada['ok'] === false && (int) $rQrCerrada['http_status'] === 409, 'QR de sesión cerrada rechazado');

    $rQrEnCerrada = generar_o_renovar_qr_sesion($pdo, $sesionId, $profeAId);
    assert_m3($rQrEnCerrada['ok'] === false && (int) $rQrEnCerrada['http_status'] === 409, 'No permite generar QR en sesión cerrada');

    $asistEst1Post = obtener_asistencia_estudiante($pdo, $sesionId, $est1Id);
    $asistEst2Post = obtener_asistencia_estudiante($pdo, $sesionId, $est2Id);
    assert_m3(
        $asistEst1Post !== null && $asistEst1Post['estado'] === 'AUSENTE' && $asistEst1Post['origen'] === 'MANUAL'
        && $asistEst2Post !== null && $asistEst2Post['estado'] === 'AUSENTE' && $asistEst2Post['origen'] === 'CIERRE_AUTO',
        'Cierre marca AUSENTE (CIERRE_AUTO) a estudiantes sin registro conservando registros previos'
    );

    echo "\nTodas las verificaciones integrales de Módulo 3 finalizaron con éxito.\n";
} finally {
    if ($cursosCreados !== []) {
        $inCursos = implode(',', array_map('intval', $cursosCreados));
        $pdo->exec("DELETE a FROM asistencias a INNER JOIN sesiones_clase s ON s.id = a.sesion_id WHERE s.curso_id IN ({$inCursos})");
        $pdo->exec("DELETE FROM sesiones_clase WHERE curso_id IN ({$inCursos})");
        $pdo->exec("DELETE FROM inscripciones WHERE curso_id IN ({$inCursos})");
        $pdo->exec("DELETE FROM cursos WHERE id IN ({$inCursos})");
    }
    if ($usuariosCreados !== []) {
        $inUsuarios = implode(',', array_map('intval', $usuariosCreados));
        $pdo->exec("DELETE FROM asistencias WHERE estudiante_id IN ({$inUsuarios})");
        $pdo->exec("DELETE FROM inscripciones WHERE estudiante_id IN ({$inUsuarios})");
        $pdo->exec("DELETE FROM usuarios WHERE id IN ({$inUsuarios})");
    }
}
