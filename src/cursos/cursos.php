<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/logger.php';
require_once __DIR__ . '/../helpers/response.php';

/**
 * Calcula longitud en UTF-8 cuando mbstring está disponible.
 */
function longitud_curso(string $texto): int
{
    return function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
}

/**
 * Valida y normaliza nombre y descripción de un curso.
 *
 * @param array<string, mixed> $input
 * @return array{errores: list<string>, datos: array{nombre: string, descripcion: string}}
 */
function validar_datos_curso(array $input): array
{
    $nombre = trim((string) ($input['nombre'] ?? ''));
    $descripcion = trim((string) ($input['descripcion'] ?? ''));
    $errores = [];

    if ($nombre === '') {
        $errores[] = 'El nombre del curso es obligatorio.';
    } elseif (longitud_curso($nombre) > 150) {
        $errores[] = 'El nombre del curso no puede superar los 150 caracteres.';
    }

    if (longitud_curso($descripcion) > 2000) {
        $errores[] = 'La descripción no puede superar los 2000 caracteres.';
    }

    return [
        'errores' => $errores,
        'datos' => [
            'nombre' => $nombre,
            'descripcion' => $descripcion,
        ],
    ];
}

/**
 * Genera un código de inscripción único de 8 caracteres mayúsculas legibles.
 */
function generar_codigo_inscripcion(PDO $pdo): string
{
    $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $maxIndice = strlen($alfabeto) - 1;
    $stmt = $pdo->prepare('SELECT id FROM cursos WHERE codigo_inscripcion = :codigo LIMIT 1');

    for ($intento = 0; $intento < 20; $intento++) {
        $codigo = '';
        for ($i = 0; $i < 8; $i++) {
            $codigo .= $alfabeto[random_int(0, $maxIndice)];
        }

        $stmt->execute([':codigo' => $codigo]);
        if ($stmt->fetch() === false) {
            return $codigo;
        }
    }

    throw new RuntimeException('No se pudo generar un código de inscripción único.');
}

/**
 * Normaliza los tipos de una fila de la tabla cursos.
 *
 * @param array<string, mixed> $fila
 * @return array{id: int, profesor_id: int, nombre: string, descripcion: string, codigo_inscripcion: string, archivado: int, creado_en: string, actualizado_en: string}
 */
function mapear_curso(array $fila): array
{
    return [
        'id' => (int) $fila['id'],
        'profesor_id' => (int) $fila['profesor_id'],
        'nombre' => (string) $fila['nombre'],
        'descripcion' => (string) ($fila['descripcion'] ?? ''),
        'codigo_inscripcion' => (string) $fila['codigo_inscripcion'],
        'archivado' => (int) $fila['archivado'],
        'creado_en' => (string) $fila['creado_en'],
        'actualizado_en' => (string) $fila['actualizado_en'],
    ];
}

/**
 * Consulta un curso por su identificador.
 *
 * @return array{id: int, profesor_id: int, nombre: string, descripcion: string, codigo_inscripcion: string, archivado: int, creado_en: string, actualizado_en: string}|null
 */
function obtener_curso_por_id(PDO $pdo, int $cursoId): ?array
{
    if ($cursoId <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, profesor_id, nombre, descripcion, codigo_inscripcion, archivado, creado_en, actualizado_en
         FROM cursos
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $cursoId]);
    $fila = $stmt->fetch();

    return $fila === false ? null : mapear_curso($fila);
}

/**
 * Lista todos los cursos pertenecientes a un profesor (activos primero, más recientes arriba).
 *
 * @return list<array{id: int, profesor_id: int, nombre: string, descripcion: string, codigo_inscripcion: string, archivado: int, creado_en: string, actualizado_en: string}>
 */
function listar_cursos_profesor(PDO $pdo, int $profesorId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, profesor_id, nombre, descripcion, codigo_inscripcion, archivado, creado_en, actualizado_en
         FROM cursos
         WHERE profesor_id = :profesor_id
         ORDER BY archivado ASC, id DESC'
    );
    $stmt->execute([':profesor_id' => $profesorId]);

    $cursos = [];
    foreach ($stmt->fetchAll() as $fila) {
        $cursos[] = mapear_curso($fila);
    }

    return $cursos;
}

/**
 * Verifica existencia y propiedad del curso; responde 403 si pertenece a otro profesor o 404 si no existe.
 *
 * @return array{id: int, profesor_id: int, nombre: string, descripcion: string, codigo_inscripcion: string, archivado: int, creado_en: string, actualizado_en: string}
 */
function obtener_curso_de_profesor(PDO $pdo, int $cursoId, int $profesorId): array
{
    $curso = obtener_curso_por_id($pdo, $cursoId);

    if ($curso === null) {
        http_response_code(404);
        $tituloPagina = 'Curso no encontrado';
        require __DIR__ . '/../../views/layouts/header.php';
        ?>
        <section class="card card-narrow">
            <div class="alert alert-error" role="alert">
                <strong>Curso no encontrado</strong>
                <p>El curso solicitado no existe.</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="<?= e(app_url('profesor/cursos.php')) ?>">Volver a mis cursos</a>
            </div>
        </section>
        <?php
        require __DIR__ . '/../../views/layouts/footer.php';
        exit;
    }

    if ($curso['profesor_id'] !== $profesorId) {
        log_event('WARN', 'Acceso denegado 403 a curso ajeno', [
            'usuario_id' => $profesorId,
            'curso_id' => $cursoId,
            'propietario_id' => $curso['profesor_id'],
            'ruta' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
        ]);
        mostrar_error_403('No tienes permisos para consultar o administrar este curso.');
    }

    return $curso;
}

/**
 * Crea un curso activo vinculado a un profesor existente en la tabla usuarios.
 *
 * @return array{id: int, profesor_id: int, nombre: string, descripcion: string, codigo_inscripcion: string, archivado: int, creado_en: string, actualizado_en: string}
 */
function crear_curso(PDO $pdo, int $profesorId, string $nombre, string $descripcion): array
{
    $stmtProf = $pdo->prepare('SELECT rol FROM usuarios WHERE id = :id LIMIT 1');
    $stmtProf->execute([':id' => $profesorId]);
    $rol = $stmtProf->fetchColumn();

    if ($rol !== 'PROFESOR') {
        throw new InvalidArgumentException('Solo una cuenta con rol PROFESOR puede ser propietaria de un curso.');
    }

    $codigo = generar_codigo_inscripcion($pdo);

    $stmt = $pdo->prepare(
        'INSERT INTO cursos (profesor_id, nombre, descripcion, codigo_inscripcion, archivado)
         VALUES (:profesor_id, :nombre, :descripcion, :codigo, 0)'
    );
    $stmt->execute([
        ':profesor_id' => $profesorId,
        ':nombre' => trim($nombre),
        ':descripcion' => trim($descripcion),
        ':codigo' => $codigo,
    ]);

    $cursoId = (int) $pdo->lastInsertId();
    $curso = obtener_curso_por_id($pdo, $cursoId);

    if ($curso === null) {
        throw new RuntimeException('No se pudo recuperar el curso recién creado.');
    }

    return $curso;
}

/**
 * Actualiza nombre y descripción de un curso verificando su propietario.
 */
function actualizar_curso(PDO $pdo, int $cursoId, int $profesorId, string $nombre, string $descripcion): void
{
    $sql = 'UPDATE cursos
            SET nombre = :nombre,
                descripcion = :descripcion,
                actualizado_en = NOW()
            WHERE id = :id AND profesor_id = :profesor_id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nombre' => $nombre,
        ':descripcion' => $descripcion !== '' ? $descripcion : null,
        ':id' => $cursoId,
        ':profesor_id' => $profesorId,
    ]);
}

/**
 * Marca un curso como archivado (archivado = 1) sin eliminar registros previos.
 */
function archivar_curso(PDO $pdo, int $cursoId, int $profesorId): void
{
    $sql = 'UPDATE cursos
            SET archivado = 1,
                actualizado_en = NOW()
            WHERE id = :id AND profesor_id = :profesor_id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id' => $cursoId,
        ':profesor_id' => $profesorId,
    ]);
}

/**
 * Indica si un curso se encuentra activo (archivado = 0).
 */
function curso_esta_activo(array $curso): bool
{
    return ((int) ($curso['archivado'] ?? 0)) === 0;
}

/**
 * Valida si un curso activo admite operaciones nuevas; retorna mensaje de error si está archivado.
 */
function validar_curso_activo_para_operacion(array $curso, string $operacion): ?string
{
    if (curso_esta_activo($curso)) {
        return null;
    }

    return sprintf('Este curso está archivado y no admite %s.', $operacion);
}
