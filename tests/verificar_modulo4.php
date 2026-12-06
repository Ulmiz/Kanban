<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers/config.php';
require_once __DIR__ . '/../src/db/conexion.php';
require_once __DIR__ . '/../src/auth/usuarios.php';
require_once __DIR__ . '/../src/cursos/inscripciones.php';
require_once __DIR__ . '/../src/participaciones/participaciones.php';

function assert_m4(bool $condicion, string $nombrePrueba): void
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
    // 1. Verificar DDL de tabla participaciones
    $ddlPart = (string) ($pdo->query('SHOW CREATE TABLE participaciones')->fetch()['Create Table'] ?? '');
    assert_m4(
        str_contains($ddlPart, 'fk_participaciones_sesion')
        && str_contains($ddlPart, 'fk_participaciones_estudiante')
        && str_contains($ddlPart, 'fk_participaciones_profesor'),
        'Tabla participaciones existe con llaves foráneas a sesiones_clase y usuarios'
    );

    // 2. Actores y datos base
    $profeAId = crear_usuario($pdo, 'Profe A Mod4', "profea.{$sufijo}@sgap.local", 'ClaveSegura123!', 'PROFESOR');
    $usuariosCreados[] = $profeAId;
    $profeBId = crear_usuario($pdo, 'Profe B Mod4', "profeb.{$sufijo}@sgap.local", 'ClaveSegura123!', 'PROFESOR');
    $usuariosCreados[] = $profeBId;

    $est1Id = crear_usuario($pdo, 'Estudiante Uno M4', "est1.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $est1Id;
    $est2Id = crear_usuario($pdo, 'Estudiante Dos M4', "est2.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $est2Id;
    $est3NoInscritoId = crear_usuario($pdo, 'Estudiante Ajeno M4', "est3.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $est3NoInscritoId;

    $curso = crear_curso($pdo, $profeAId, 'Curso Participación M4', 'Curso para pruebas RF-09');
    $cursoId = (int) $curso['id'];
    $cursosCreados[] = $cursoId;

    inscribir_estudiante_por_codigo($pdo, $est1Id, (string) $curso['codigo_inscripcion']);
    inscribir_estudiante_por_codigo($pdo, $est2Id, (string) $curso['codigo_inscripcion']);

    $s1 = crear_sesion_clase($pdo, $cursoId, $profeAId, '2026-12-05');
    $s1Id = (int) $s1['sesion']['id'];
    $s2 = crear_sesion_clase($pdo, $cursoId, $profeAId, '2026-12-06');
    $s2Id = (int) $s2['sesion']['id'];

    // Caso 1: Estudiante sin participaciones -> Contador en 0
    $listaIni = listar_participaciones_sesion($pdo, $cursoId, $s1Id);
    assert_m4(
        count($listaIni) === 2
        && $listaIni[0]['total_participaciones'] === 0
        && $listaIni[1]['total_participaciones'] === 0,
        'Caso 1: Estudiante sin participaciones inicia con contador en 0'
    );

    // Caso 2: Registrar +1 dos veces -> Contador 0 -> 1 -> 2
    $rSum1 = registrar_participacion($pdo, $s1Id, $profeAId, $est1Id);
    $p1Id = (int) ($rSum1['participacion_id'] ?? 0);
    assert_m4($rSum1['ok'] === true && (int) $rSum1['contador'] === 1, 'Caso 2a: Primer +1 deja contador en 1');

    $rSum2 = registrar_participacion($pdo, $s1Id, $profeAId, $est1Id);
    $p2Id = (int) ($rSum2['participacion_id'] ?? 0);
    assert_m4($rSum2['ok'] === true && (int) $rSum2['contador'] === 2 && $p2Id > $p1Id, 'Caso 2b: Segundo +1 deja contador en 2');

    // Caso 3: Deshacer último +1 con contador en 2 -> baja a 1 eliminando SOLO la más reciente (p2Id)
    $rUndo = deshacer_ultima_participacion($pdo, $s1Id, $profeAId, $est1Id);
    $restanteId = (int) $pdo->query("SELECT id FROM participaciones WHERE sesion_id = {$s1Id} AND estudiante_id = {$est1Id}")->fetchColumn();
    assert_m4(
        $rUndo['ok'] === true
        && ($rUndo['eliminada'] ?? false) === true
        && (int) $rUndo['contador'] === 1
        && (int) ($rUndo['participacion_eliminada_id'] ?? 0) === $p2Id
        && $restanteId === $p1Id,
        'Caso 3: Deshacer último +1 baja de 2 a 1 eliminando únicamente el registro más reciente'
    );

    // Caso 4: Deshacer con contador en 0 -> no elimina nada y contador sigue en 0
    $rUndo0 = deshacer_ultima_participacion($pdo, $s1Id, $profeAId, $est2Id);
    assert_m4(
        $rUndo0['ok'] === true
        && ($rUndo0['eliminada'] ?? true) === false
        && (int) $rUndo0['contador'] === 0,
        'Caso 4: Deshacer con contador en 0 no elimina nada y mantiene 0'
    );

    // Caso 5 y 6: Recargar consulta conserva resultado y otros estudiantes mantienen sus contadores
    $listaPost = listar_participaciones_sesion($pdo, $cursoId, $s1Id);
    $porEst = [];
    foreach ($listaPost as $fila) {
        $porEst[(int) $fila['estudiante_id']] = (int) $fila['total_participaciones'];
    }
    assert_m4(
        ($porEst[$est1Id] ?? -1) === 1 && ($porEst[$est2Id] ?? -1) === 0,
        'Casos 5 y 6: Persistencia al consultar de nuevo sin alterar otros estudiantes'
    );

    // Caso 7: Misma acción en otra sesión -> registros de otra sesión no se alteran
    $rOtraSes = registrar_participacion($pdo, $s2Id, $profeAId, $est2Id);
    assert_m4(
        $rOtraSes['ok'] === true
        && contar_participaciones_estudiante($pdo, $s2Id, $est2Id) === 1
        && contar_participaciones_estudiante($pdo, $s1Id, $est2Id) === 0
        && contar_participaciones_estudiante($pdo, $s1Id, $est1Id) === 1,
        'Caso 7: Contadores entre sesiones distintas permanecen completamente aislados'
    );

    // Caso 8: Estudiante u otro profesor intenta registrar o deshacer -> rechazado (403) sin alterar
    $rEstSum = registrar_participacion($pdo, $s1Id, $est1Id, $est1Id);
    $rEstUndo = deshacer_ultima_participacion($pdo, $s1Id, $est1Id, $est1Id);
    $rProfBSum = registrar_participacion($pdo, $s1Id, $profeBId, $est1Id);
    $rProfBUndo = deshacer_ultima_participacion($pdo, $s1Id, $profeBId, $est1Id);
    assert_m4(
        (int) $rEstSum['http_status'] === 403
        && (int) $rEstUndo['http_status'] === 403
        && (int) $rProfBSum['http_status'] === 403
        && (int) $rProfBUndo['http_status'] === 403
        && contar_participaciones_estudiante($pdo, $s1Id, $est1Id) === 1,
        'Caso 8: Rechaza estudiante y profesor ajeno con HTTP 403 conservando registros intactos'
    );

    // Caso 10 (antes de cerrar sesión): Corregir/sumar a estudiante no inscrito -> rechazado (403)
    $rAjenoSum = registrar_participacion($pdo, $s1Id, $profeAId, $est3NoInscritoId);
    $rAjenoUndo = deshacer_ultima_participacion($pdo, $s1Id, $profeAId, $est3NoInscritoId);
    assert_m4(
        (int) $rAjenoSum['http_status'] === 403
        && (int) $rAjenoUndo['http_status'] === 403
        && contar_participaciones_estudiante($pdo, $s1Id, $est3NoInscritoId) === 0,
        'Caso 10: Rechaza registrar o corregir estudiante no inscrito en el curso'
    );

    // Caso 9: Sesión cerrada -> rechaza registrar y deshacer (409), conservando historial
    $resCerrar = cerrar_sesion_clase($pdo, $s1Id, $profeAId);
    assert_m4($resCerrar['ok'] === true, 'Cierre previo de sesión s1');

    $rCerradaSum = registrar_participacion($pdo, $s1Id, $profeAId, $est1Id);
    $rCerradaUndo = deshacer_ultima_participacion($pdo, $s1Id, $profeAId, $est1Id);
    assert_m4(
        (int) $rCerradaSum['http_status'] === 409
        && (int) $rCerradaUndo['http_status'] === 409
        && contar_participaciones_estudiante($pdo, $s1Id, $est1Id) === 1,
        'Caso 9 (lógica): Sesión cerrada rechaza registrar y deshacer (409) manteniendo contador en 1'
    );

    // Prueba HTTP directa contra servidor temporal si está escuchando en 127.0.0.1:8088
    $sock = @fsockopen('127.0.0.1', 8088, $errno, $errstr, 1.0);
    if ($sock !== false) {
        fclose($sock);

        $httpReq = static function (string $url, string $method, array $post, string $cookie): array {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HEADER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
            if ($method === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
            }
            $raw = (string) curl_exec($ch);
            $st = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            return ['status' => $st, 'body' => substr($raw, $hs)];
        };

        $cA = sys_get_temp_dir() . "/sgap_m4_a_{$sufijo}.txt";
        $cE = sys_get_temp_dir() . "/sgap_m4_e_{$sufijo}.txt";
        $httpReq('http://127.0.0.1:8088/login.php', 'POST', ['correo' => "profea.{$sufijo}@sgap.local", 'password' => 'ClaveSegura123!'], $cA);
        $httpReq('http://127.0.0.1:8088/login.php', 'POST', ['correo' => "est1.{$sufijo}@sgap.local", 'password' => 'ClaveSegura123!'], $cE);

        $rHttpCerrada = $httpReq("http://127.0.0.1:8088/profesor/sesion_participacion.php?id={$s1Id}", 'POST', [
            'id' => $s1Id,
            'estudiante_id' => $est1Id,
            'accion' => 'deshacer',
        ], $cA);
        $rHttpEst = $httpReq("http://127.0.0.1:8088/profesor/sesion_participacion.php?id={$s2Id}", 'POST', [
            'id' => $s2Id,
            'estudiante_id' => $est1Id,
            'accion' => 'sumar',
        ], $cE);

        @unlink($cA);
        @unlink($cE);

        assert_m4(
            $rHttpCerrada['status'] === 409 && $rHttpEst['status'] === 403,
            'Caso 9/8 HTTP directo: POST en sesión cerrada responde 409 y POST de estudiante responde 403'
        );
    }

    echo "\nTodas las verificaciones de Módulo 4 finalizaron con éxito.\n";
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
