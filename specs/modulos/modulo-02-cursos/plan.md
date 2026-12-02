# Plan Técnico — Módulo 2: Gestión de Cursos (`modulo-02-cursos`)

Este plan traduce cada subtarea de `spec.md` a tablas SQL, archivos PHP, firmas de funciones y vistas en español sin dependencias externas.

---

## Mapa Subtarea → Archivos y Contratos

| Subtarea | Archivos a crear / modificar | Contratos principales |
| --- | --- | --- |
| **4.1** | `database/schema.sql`, `public/health.php` | Tabla `cursos`, FK `profesor_id -> usuarios(id)`, `UNIQUE(codigo_inscripcion)`, `archivado TINYINT(1) DEFAULT 0` |
| **4.2** | `src/cursos/cursos.php`, `public/profesor/curso_crear.php`, `views/profesor/curso_crear.php` | `generar_codigo_inscripcion(PDO $pdo): string`, `validar_datos_curso(array $input): array`, `crear_curso(PDO $pdo, int $profesorId, string $nombre, string $descripcion): array` |
| **4.3** | `src/cursos/cursos.php`, `public/profesor/cursos.php`, `views/profesor/cursos.php`, `public/profesor/curso_detalle.php`, `views/profesor/curso_detalle.php` | `listar_cursos_profesor(PDO $pdo, int $profesorId): array`, `obtener_curso_por_id(PDO $pdo, int $cursoId): ?array`, `obtener_curso_de_profesor(PDO $pdo, int $cursoId, int $profesorId): array` |
| **5.1** | `src/cursos/cursos.php`, `public/profesor/curso_editar.php`, `views/profesor/curso_editar.php` | `actualizar_curso(PDO $pdo, int $cursoId, int $profesorId, string $nombre, string $descripcion): void` |
| **5.2** | `src/cursos/cursos.php`, `public/profesor/curso_archivar.php`, `views/profesor/curso_archivar.php`, `views/profesor/curso_detalle.php` | `archivar_curso(PDO $pdo, int $cursoId, int $profesorId): void` (pantalla de confirmación explícita) |
| **5.3** | `src/cursos/cursos.php`, `public/profesor/sesion_nueva.php`, `views/profesor/curso_detalle.php`, `views/profesor/cursos.php` | `curso_esta_activo(array $curso): bool`, validación en servidor que rechaza nuevas sesiones/inscripciones cuando `archivado === 1` |
| **6.1** | `database/schema.sql`, `src/cursos/inscripciones.php`, `public/health.php` | Tabla `inscripciones`, `UNIQUE(curso_id, estudiante_id)`, verificación de rol `'ESTUDIANTE'` |
| **6.2** | `src/cursos/inscripciones.php`, `public/estudiante/inscribirse.php`, `public/estudiante/historial.php`, `views/estudiante/historial.php` | `inscribir_estudiante_por_codigo(PDO $pdo, int $estudianteId, string $codigo): array` |
| **6.3** | `src/cursos/inscripciones.php`, `public/profesor/curso_detalle.php`, `views/profesor/curso_detalle.php`, `public/estudiante/historial.php`, `views/estudiante/historial.php`, `tests/verificar_modulo2.php` | `listar_inscritos_curso(PDO $pdo, int $cursoId): array`, `listar_cursos_estudiante(PDO $pdo, int $estudianteId): array` |
| **7.1** | `database/schema.sql`, `src/cursos/sesiones.php`, `public/health.php` | Tabla `sesiones_clase` (`id`, `curso_id -> cursos(id)`, `fecha DATE`, `estado ENUM('ABIERTA','CERRADA') DEFAULT 'ABIERTA'`, `creado_en`, `cerrada_en`) |
| **7.2** | `src/cursos/sesiones.php`, `public/profesor/sesion_nueva.php`, `views/profesor/sesion_nueva.php`, `public/profesor/sesion_detalle.php`, `views/profesor/sesion_detalle.php`, `public/profesor/curso_detalle.php`, `views/profesor/curso_detalle.php` | `validar_fecha_sesion()`, `crear_sesion_clase()`, `listar_sesiones_curso()`, `obtener_sesion_de_profesor()` |
| **7.3** | `src/cursos/sesiones.php`, `public/profesor/sesion_cerrar.php`, `views/profesor/sesion_cerrar.php`, `views/profesor/sesion_detalle.php`, `tests/verificar_tarea7.php` | `cerrar_sesion_clase()` (confirmación explícita, idempotencia, propiedad de propietario) |

---

## Diseño Detallado por Subtarea

### Subtarea 4.1 — Almacenamiento de cursos
1. `database/schema.sql`:
   ```sql
   CREATE TABLE IF NOT EXISTS cursos (
       id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
       profesor_id INT UNSIGNED NOT NULL,
       nombre VARCHAR(150) NOT NULL,
       descripcion TEXT NULL,
       codigo_inscripcion VARCHAR(16) NOT NULL,
       archivado TINYINT(1) NOT NULL DEFAULT 0,
       creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
       actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
       CONSTRAINT uq_cursos_codigo UNIQUE (codigo_inscripcion),
       CONSTRAINT fk_cursos_profesor FOREIGN KEY (profesor_id)
           REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE,
       INDEX idx_cursos_profesor (profesor_id)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
   ```
2. `public/health.php`: comprobar `SHOW TABLES LIKE 'cursos'` para observar su disponibilidad.

### Subtarea 4.2 — Crear el formulario y guardar los cursos
1. `src/cursos/cursos.php`:
   - `validar_datos_curso(array $input): array`: normaliza `nombre` y `descripcion` con `trim()`. Exige `nombre !== ''` (`'El nombre del curso es obligatorio.'`) y longitud `<= 150`. Retorna `['errores' => [...], 'datos' => ['nombre' => ..., 'descripcion' => ...]]`.
   - `generar_codigo_inscripcion(PDO $pdo): string`: genera un código legible de 8 caracteres alfanuméricos en mayúsculas sin caracteres ambiguos (`ABCDEFGHJKLMNPQRSTUVWXYZ23456789`) usando `random_int()` y verifica unicidad contra `cursos.codigo_inscripcion`.
   - `crear_curso(PDO $pdo, int $profesorId, string $nombre, string $descripcion): array`: verifica que el usuario sea `PROFESOR`, inserta con `archivado = 0` mediante consulta preparada y retorna el curso creado.
2. `public/profesor/curso_crear.php` + `views/profesor/curso_crear.php`:
   - Protegido con `cargar_identidad_autenticada(obtener_conexion(), 'PROFESOR')` (si entra un `ESTUDIANTE`, responde HTTP `403 — Acceso denegado`).
   - Formulario `POST` con `nombre`, `descripcion` y botón `Guardar curso`. Al guardar, redirige con flash o muestra confirmación clara con el código generado.

### Subtarea 4.3 — Mostrar los cursos propios y su detalle
1. `src/cursos/cursos.php`:
   - `listar_cursos_profesor(PDO $pdo, int $profesorId): array`: consulta preparada `WHERE profesor_id = :profesor_id ORDER BY archivado ASC, id DESC`.
   - `obtener_curso_por_id(PDO $pdo, int $cursoId): ?array`: consulta por `id`.
   - `obtener_curso_de_profesor(PDO $pdo, int $cursoId, int $profesorId): array`: si el curso no existe muestra `404`/`error controlado` o redirige al listado con aviso; si existe y `$curso['profesor_id'] !== $profesorId`, registra `log_event('WARN', ...)` y llama `mostrar_error_403('No tienes permisos para acceder a un curso de otro profesor.')`.
2. `public/profesor/cursos.php` + `views/profesor/cursos.php`: lista `nombre`, `codigo_inscripcion`, badge `Activo` / `Archivado`, botón `Crear curso` y enlace `Ver detalle` (`profesor/curso_detalle.php?id=...`); si está vacía, muestra aviso `"Aún no has creado ningún curso."`.
3. `public/profesor/curso_detalle.php` + `views/profesor/curso_detalle.php`: protege con `PROFESOR` + `obtener_curso_de_profesor()`.

### Subtarea 5.1 — Implementar la edición del curso
1. `src/cursos/cursos.php`:
   - `actualizar_curso(PDO $pdo, int $cursoId, int $profesorId, string $nombre, string $descripcion): void`: ejecuta `UPDATE cursos SET nombre = :nombre, descripcion = :descripcion WHERE id = :id AND profesor_id = :profesor_id`.
2. `public/profesor/curso_editar.php` + `views/profesor/curso_editar.php`:
   - Exige `PROFESOR` y `obtener_curso_de_profesor()`.
   - Carga `nombre` y `descripcion` actuales en el formulario; valida con `validar_datos_curso()`; al guardar confirma y mantiene los cambios al volver a consultar.

### Subtarea 5.2 — Implementar el archivado
1. `src/cursos/cursos.php`:
   - `archivar_curso(PDO $pdo, int $cursoId, int $profesorId): void`: ejecuta `UPDATE cursos SET archivado = 1 WHERE id = :id AND profesor_id = :profesor_id` (nunca `DELETE`).
2. `public/profesor/curso_archivar.php` + `views/profesor/curso_archivar.php`:
   - En `GET`, muestra pantalla de confirmación explícita con el nombre/código del curso, advertencia de que el archivado conserva el historial pero bloquea nuevas inscripciones y sesiones, botón `Confirmar archivado` (`POST`) y enlace `Cancelar` hacia `curso_detalle.php?id=...` (conservando el curso activo).
   - En `POST`, verifica propiedad, ejecuta `archivar_curso()`, registra en log y redirige a `curso_detalle.php?id=...` con flash de confirmación.

### Subtarea 5.3 — Restricciones del archivado
1. `src/cursos/cursos.php`:
   - `curso_esta_activo(array $curso): bool` (`(int) $curso['archivado'] === 0`).
2. `public/profesor/sesion_nueva.php`:
   - Punto de control del servidor para abrir/validar nueva sesión de clase sobre un curso (`curso_id` por `GET`/`POST`, protegido con `PROFESOR` + propietario).
   - Si `!curso_esta_activo($curso)`, responde HTTP `409` (y mensaje claro `"Este curso está archivado y no admite nuevas sesiones."`), deteniendo la operación aunque se envíe solicitud directa.
   - Si el curso está activo, permite continuar la operación mostrando pantalla/confirmación de que el curso activo está habilitado para sesiones (preparado para Módulo 3).
3. En `views/profesor/curso_detalle.php`: si el curso está archivado, identifica claramente el estado `Archivado`, oculta/deshabilita la acción de nueva sesión y muestra el aviso informativo manteniendo visibles todos los datos e inscritos.

### Subtarea 6.1 — Almacenamiento de inscripciones
1. `database/schema.sql`:
   ```sql
   CREATE TABLE IF NOT EXISTS inscripciones (
       id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
       curso_id INT UNSIGNED NOT NULL,
       estudiante_id INT UNSIGNED NOT NULL,
       inscrito_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
       CONSTRAINT uq_inscripciones_curso_estudiante UNIQUE (curso_id, estudiante_id),
       CONSTRAINT fk_inscripciones_curso FOREIGN KEY (curso_id)
           REFERENCES cursos(id) ON DELETE RESTRICT ON UPDATE CASCADE,
       CONSTRAINT fk_inscripciones_estudiante FOREIGN KEY (estudiante_id)
           REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE,
       INDEX idx_inscripciones_estudiante (estudiante_id)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
   ```
2. `src/cursos/inscripciones.php`: funciones base y verificación explícita en servidor de que `$estudianteId` pertenece a un usuario con `rol === 'ESTUDIANTE'` antes de insertar.
3. `public/health.php`: añadir chequeo de tabla `inscripciones`.

### Subtarea 6.2 — Inscripción mediante código
1. `src/cursos/inscripciones.php`:
   - `inscribir_estudiante_por_codigo(PDO $pdo, int $estudianteId, string $codigo): array`:
     - Normaliza `$codigo = strtoupper(trim($codigo))`.
     - Verifica que `$codigo !== ''`.
     - Verifica que `$estudianteId` exista con `rol === 'ESTUDIANTE'`.
     - Busca curso por `codigo_inscripcion = :codigo` (consulta preparada). Si no existe → `'El código de inscripción no es válido.'`.
     - Si `(int) $curso['archivado'] === 1` → `'No es posible inscribirse porque el curso está archivado.'`.
     - Comprueba duplicado `(curso_id, estudiante_id)`. Si ya existe → `'Ya estás inscrito en este curso.'`.
     - Inserta en `inscripciones` manejando también `SQLSTATE 23000`.
     - Retorna `['ok' => true, 'curso' => $curso, 'mensaje' => ...]` o `['ok' => false, 'error' => ...]`.
2. `public/estudiante/inscribirse.php` (POST protegido con `ESTUDIANTE`) y formulario en `views/estudiante/historial.php`:
   - Toma `$usuario['id']` exclusivamente de la sesión (ignorando cualquier `estudiante_id` manipulado).
   - Redirige a `estudiante/historial.php` con mensaje flash claro (éxito o error).

### Subtarea 6.3 — Mostrar y comprobar inscritos y verificación completa
1. `src/cursos/inscripciones.php`:
   - `listar_inscritos_curso(PDO $pdo, int $cursoId): array`: `SELECT u.id, u.nombre, u.correo, i.inscrito_en FROM inscripciones i INNER JOIN usuarios u ON u.id = i.estudiante_id WHERE i.curso_id = :curso_id ORDER BY i.inscrito_en ASC`.
   - `listar_cursos_estudiante(PDO $pdo, int $estudianteId): array`: `SELECT c.id, c.nombre, c.descripcion, c.codigo_inscripcion, c.archivado, u.nombre AS profesor_nombre, i.inscrito_en FROM inscripciones i INNER JOIN cursos c ON c.id = i.curso_id INNER JOIN usuarios u ON u.id = c.profesor_id WHERE i.estudiante_id = :estudiante_id ORDER BY i.inscrito_en DESC`.
2. Actualizar `public/profesor/curso_detalle.php` + `views/profesor/curso_detalle.php` para mostrar la tabla de inscritos (`Nombre`, `Correo`, `Fecha de inscripción`) o aviso `"Aún no hay estudiantes inscritos en este curso."`.
3. Actualizar `public/estudiante/historial.php` + `views/estudiante/historial.php` para mostrar el formulario de inscripción por código y la tabla de cursos en los que el estudiante está inscrito (incluyendo estado Activo/Archivado y nombre del profesor).
4. Crear `tests/verificar_modulo2.php` cubriendo los flujos de Tareas 4, 5 y 6.

### Subtarea 7.1 — Preparar el almacenamiento de sesiones de clase (`SISTEMADEG-32`)
1. `database/schema.sql`: añadir `sesiones_clase` (`id`, `curso_id`, `fecha`, `estado ENUM('ABIERTA','CERRADA') DEFAULT 'ABIERTA'`, `creado_en`, `cerrada_en`, `fk_sesiones_curso -> cursos(id)`).
2. `public/health.php`: añadir chequeo de tabla `sesiones_clase`.
3. `src/cursos/sesiones.php`: funciones base `validar_fecha_sesion()`, `mapear_sesion()`, `obtener_sesion_por_id()`, `obtener_sesion_de_profesor()`, `listar_sesiones_curso()`, `crear_sesion_clase()`, `cerrar_sesion_clase()`.

### Subtarea 7.2 — Crear y listar sesiones de clase (`SISTEMADEG-33`)
1. `public/profesor/sesion_nueva.php` y `views/profesor/sesion_nueva.php`: si el curso está archivado responde HTTP `409`; si está activo muestra formulario con `fecha` (`type="date"`) y valida en servidor con `crear_sesion_clase()`, redirigiendo a `profesor/sesion_detalle.php?id=...`.
2. `public/profesor/sesion_detalle.php` y `views/profesor/sesion_detalle.php`: protege con `PROFESOR` + propietario y muestra `Fecha`, `Estado`, `Creada en` y `Cerrada en`.
3. `public/profesor/curso_detalle.php` y `views/profesor/curso_detalle.php`: agrega la tabla **Sesiones de clase** con fecha, estado y enlace `Ver detalle`.

### Subtarea 7.3 — Implementar y comprobar el cierre de sesiones (`SISTEMADEG-34`)
1. `public/profesor/sesion_cerrar.php` y `views/profesor/sesion_cerrar.php`: protege con `PROFESOR` + propietario; en `GET` solicita confirmación (`Confirmar cierre` vs `Cancelar`); en `POST` invoca `cerrar_sesion_clase()` de forma idempotente (conservando `cerrada_en` y datos) y redirige a `profesor/sesion_detalle.php?id=...`.
2. `views/profesor/sesion_detalle.php`: muestra botón `Cerrar sesión` solo cuando la sesión está `ABIERTA` y aviso informativo cuando está `CERRADA`.
3. `tests/verificar_tarea7.php`: prueba CLI integral de creación `ABIERTA`, fecha inválida, curso archivado, listado/detalle, cierre `CERRADA`, idempotencia y control de permisos.
