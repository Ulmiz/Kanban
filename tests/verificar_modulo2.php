<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers/config.php';
require_once __DIR__ . '/../src/db/conexion.php';
require_once __DIR__ . '/../src/auth/usuarios.php';
require_once __DIR__ . '/../src/cursos/cursos.php';
require_once __DIR__ . '/../src/cursos/inscripciones.php';

function assert_m2(bool $condicion, string $nombrePrueba): void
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
    // 1. Usuarios de prueba aislados
    $profeAId = crear_usuario($pdo, 'Profe A Mod2', "profea.{$sufijo}@sgap.local", 'ClaveSegura123!', 'PROFESOR');
    $usuariosCreados[] = $profeAId;
    $profeBId = crear_usuario($pdo, 'Profe B Mod2', "profeb.{$sufijo}@sgap.local", 'ClaveSegura123!', 'PROFESOR');
    $usuariosCreados[] = $profeBId;
    $est1Id = crear_usuario($pdo, 'Estudiante Uno Mod2', "est1.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $est1Id;

    // 2. Validación de nombre vacío / espacios y creación de curso (Tarea 4)
    $validacionVacia = validar_datos_curso(['nombre' => '   ', 'descripcion' => 'Desc']);
    assert_m2(count($validacionVacia['errores']) > 0, 'Validación rechaza nombre vacío o solo espacios');

    $curso1 = crear_curso($pdo, $profeAId, 'Curso Integral M2', 'Descripción inicial');
    $curso1Id = (int) $curso1['id'];
    $cursosCreados[] = $curso1Id;
    assert_m2((int) $curso1['profesor_id'] === $profeAId && $curso1['codigo_inscripcion'] !== '' && (int) $curso1['archivado'] === 0, 'Creación de curso activo con código único');

    $listaProfeA = listar_cursos_profesor($pdo, $profeAId);
    $listaProfeB = listar_cursos_profesor($pdo, $profeBId);
    assert_m2(count($listaProfeA) === 1 && count($listaProfeB) === 0, 'Aislamiento de listado de cursos por profesor');

    // 3. Edición de curso (Tarea 5.1)
    actualizar_curso($pdo, $curso1Id, $profeAId, 'Curso Integral Editado', 'Descripción actualizada');
    $cursoEditado = obtener_curso_por_id($pdo, $curso1Id);
    assert_m2($cursoEditado !== null && $cursoEditado['nombre'] === 'Curso Integral Editado', 'Edición conserva cambios en BD');

    // 4. Inscripciones por código (Tarea 6.1 y 6.2)
    $codigoCurso1 = (string) $curso1['codigo_inscripcion'];

    $resCodigoInvalido = inscribir_estudiante_por_codigo($pdo, $est1Id, 'INVALID99');
    assert_m2($resCodigoInvalido['ok'] === false && (int) $resCodigoInvalido['http_status'] === 404, 'Rechazo de código inexistente');

    $resRolProfe = inscribir_estudiante_por_codigo($pdo, $profeAId, $codigoCurso1);
    assert_m2($resRolProfe['ok'] === false && (int) $resRolProfe['http_status'] === 403, 'Rechazo de inscripción con cuenta PROFESOR');

    $resOk = inscribir_estudiante_por_codigo($pdo, $est1Id, strtolower($codigoCurso1));
    assert_m2($resOk['ok'] === true, 'Inscripción válida de estudiante en curso activo');

    $resDup = inscribir_estudiante_por_codigo($pdo, $est1Id, $codigoCurso1);
    assert_m2($resDup['ok'] === false && (int) $resDup['http_status'] === 409, 'Rechazo de inscripción duplicada');

    // 5. Consultas de inscritos y cursos del estudiante (Tarea 6.3)
    $inscritos = listar_inscritos_curso($pdo, $curso1Id);
    assert_m2(count($inscritos) === 1 && $inscritos[0]['correo'] === "est1.{$sufijo}@sgap.local", 'Listado de inscritos del curso muestra nombre y correo');

    $cursosEst = listar_cursos_estudiante($pdo, $est1Id);
    assert_m2(count($cursosEst) === 1 && $cursosEst[0]['nombre'] === 'Curso Integral Editado', 'Listado de cursos inscritos del estudiante actualizado');

    // 6. Archivado sin eliminar registros y restricciones (Tarea 5.2 y 5.3)
    archivar_curso($pdo, $curso1Id, $profeAId);
    $cursoArchivado = obtener_curso_por_id($pdo, $curso1Id);
    $inscritosTrasArchivar = listar_inscritos_curso($pdo, $curso1Id);
    assert_m2(
        $cursoArchivado !== null && !curso_esta_activo($cursoArchivado) && count($inscritosTrasArchivar) === 1,
        'Archivado conserva curso e inscripciones previas'
    );

    $errorSesionArchivada = validar_curso_activo_para_operacion($cursoArchivado, 'nuevas sesiones');
    assert_m2($errorSesionArchivada !== null, 'Validación de servidor bloquea nuevas sesiones en curso archivado');

    $est2Id = crear_usuario($pdo, 'Estudiante Dos Mod2', "est2.{$sufijo}@sgap.local", 'ClaveSegura123!', 'ESTUDIANTE');
    $usuariosCreados[] = $est2Id;
    $resArchivado = inscribir_estudiante_por_codigo($pdo, $est2Id, $codigoCurso1);
    assert_m2($resArchivado['ok'] === false && (int) $resArchivado['http_status'] === 409, 'Inscripción rechazada en curso archivado');

    echo "\nTodas las verificaciones de Módulo 2 finalizaron con éxito.\n";
} finally {
    if ($cursosCreados !== []) {
        $inCursos = implode(',', array_map('intval', $cursosCreados));
        $pdo->exec("DELETE FROM inscripciones WHERE curso_id IN ({$inCursos})");
        $pdo->exec("DELETE FROM cursos WHERE id IN ({$inCursos})");
    }
    if ($usuariosCreados !== []) {
        $inUsuarios = implode(',', array_map('intval', $usuariosCreados));
        $pdo->exec("DELETE FROM inscripciones WHERE estudiante_id IN ({$inUsuarios})");
        $pdo->exec("DELETE FROM usuarios WHERE id IN ({$inUsuarios})");
    }
}
