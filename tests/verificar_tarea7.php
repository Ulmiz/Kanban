<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers/config.php';
require_once __DIR__ . '/../src/db/conexion.php';
require_once __DIR__ . '/../src/auth/usuarios.php';
require_once __DIR__ . '/../src/cursos/sesiones.php';

function assert_t7(bool $condicion, string $nombrePrueba): void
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
    $profeAId = crear_usuario($pdo, 'Profesor A T7', "profea.{$sufijo}@sgap.local", 'ClaveSegura123!', 'PROFESOR');
    $usuariosCreados[] = $profeAId;
    $profeBId = crear_usuario($pdo, 'Profesor B T7', "profeb.{$sufijo}@sgap.local", 'ClaveSegura123!', 'PROFESOR');
    $usuariosCreados[] = $profeBId;
    $estId = crear_usuario($pdo, 'Estudiante T7', "est.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $estId;

    $cursoActivo = crear_curso($pdo, $profeAId, 'Curso Activo T7', 'Curso para probar sesiones');
    $cursoActivoId = (int) $cursoActivo['id'];
    $cursosCreados[] = $cursoActivoId;

    $cursoArchivado = crear_curso($pdo, $profeAId, 'Curso Archivado T7', 'Curso archivado');
    $cursoArchivadoId = (int) $cursoArchivado['id'];
    $cursosCreados[] = $cursoArchivadoId;
    archivar_curso($pdo, $cursoArchivadoId, $profeAId);

    // 1. Fecha inválida rechazada
    $resFechaMala = crear_sesion_clase($pdo, $cursoActivoId, $profeAId, '2026-02-30');
    assert_t7($resFechaMala['ok'] === false && (int) $resFechaMala['http_status'] === 422, 'Fecha inválida rechazada');

    // 2. Creación válida inicia en ABIERTA
    $resCrear = crear_sesion_clase($pdo, $cursoActivoId, $profeAId, '2026-12-01');
    $sesion = $resCrear['sesion'] ?? null;
    $sesionId = (int) ($sesion['id'] ?? 0);
    assert_t7(
        $resCrear['ok'] === true
        && is_array($sesion)
        && $sesion['estado'] === 'ABIERTA'
        && $sesion['fecha'] === '2026-12-01',
        'Creación válida guarda fecha y estado ABIERTA'
    );

    // 3. Bloqueo en curso archivado y en usuario ajeno
    $resArch = crear_sesion_clase($pdo, $cursoArchivadoId, $profeAId, '2026-12-01');
    assert_t7($resArch['ok'] === false && (int) $resArch['http_status'] === 409, 'Rechaza creación de sesión en curso archivado');

    $resAjenoCrear = crear_sesion_clase($pdo, $cursoActivoId, $profeBId, '2026-12-01');
    assert_t7($resAjenoCrear['ok'] === false && (int) $resAjenoCrear['http_status'] === 403, 'Rechaza creación de sesión por profesor ajeno');

    $resEstCrear = crear_sesion_clase($pdo, $cursoActivoId, $estId, '2026-12-01');
    assert_t7($resEstCrear['ok'] === false && (int) $resEstCrear['http_status'] === 403, 'Rechaza creación de sesión por estudiante');

    // 4. Listado y detalle de sesiones del curso
    $sesiones = listar_sesiones_curso($pdo, $cursoActivoId);
    assert_t7(count($sesiones) === 1 && $sesiones[0]['id'] === $sesionId && $sesiones[0]['estado'] === 'ABIERTA', 'Listado muestra sesión creada');

    // 5. Profesor ajeno rechazado al intentar cerrar
    $resAjenoCerrar = cerrar_sesion_clase($pdo, $sesionId, $profeBId);
    assert_t7($resAjenoCerrar['ok'] === false && (int) $resAjenoCerrar['http_status'] === 403, 'Rechaza cierre de sesión por profesor ajeno');

    // 6. Cierre válido cambia a CERRADA y registra cerrada_en
    $resCerrar = cerrar_sesion_clase($pdo, $sesionId, $profeAId);
    $sesionCerrada = $resCerrar['sesion'] ?? null;
    assert_t7(
        $resCerrar['ok'] === true
        && ($resCerrar['ya_cerrada'] ?? true) === false
        && is_array($sesionCerrada)
        && $sesionCerrada['estado'] === 'CERRADA'
        && $sesionCerrada['fecha'] === '2026-12-01'
        && $sesionCerrada['cerrada_en'] !== null,
        'Cierre cambia estado a CERRADA y conserva fecha e información'
    );

    // 7. Repetir cierre es idempotente sin alterar estado, fecha ni cerrada_en
    $cerradaEnOriginal = $sesionCerrada['cerrada_en'];
    $resRepetir = cerrar_sesion_clase($pdo, $sesionId, $profeAId);
    $sesionTrasRepetir = $resRepetir['sesion'] ?? null;
    assert_t7(
        $resRepetir['ok'] === true
        && ($resRepetir['ya_cerrada'] ?? false) === true
        && is_array($sesionTrasRepetir)
        && $sesionTrasRepetir['estado'] === 'CERRADA'
        && $sesionTrasRepetir['fecha'] === '2026-12-01'
        && $sesionTrasRepetir['cerrada_en'] === $cerradaEnOriginal,
        'Repetir cierre conserva estado CERRADA e información intacta'
    );

    echo "\nTodas las verificaciones de Tarea 7 finalizaron con éxito.\n";
} finally {
    if ($cursosCreados !== []) {
        $inCursos = implode(',', array_map('intval', $cursosCreados));
        $pdo->exec("DELETE FROM sesiones_clase WHERE curso_id IN ({$inCursos})");
        $pdo->exec("DELETE FROM inscripciones WHERE curso_id IN ({$inCursos})");
        $pdo->exec("DELETE FROM cursos WHERE id IN ({$inCursos})");
    }
    if ($usuariosCreados !== []) {
        $inUsuarios = implode(',', array_map('intval', $usuariosCreados));
        $pdo->exec("DELETE FROM inscripciones WHERE estudiante_id IN ({$inUsuarios})");
        $pdo->exec("DELETE FROM usuarios WHERE id IN ({$inUsuarios})");
    }
}
