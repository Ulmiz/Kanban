# Plan y Registro de Verificación — Módulo 2: Gestión de Cursos

Casos de prueba para verificar las **Tareas 4, 5 y 6** (Subtareas `4.1` a `6.3`).

---

## Parte A — Verificación de Tarea 4 (`CUR-01`, `CUR-03`)

| Caso | Subtarea | Escenario | Resultado esperado | Resultado obtenido | Estado | Fecha |
| --- | --- | --- | --- | --- | --- | --- |
| `TC-4.1` | `4.1` | Estructura de tabla `cursos` en MySQL | Columnas `id`, `profesor_id` (FK a `usuarios`), `nombre`, `descripcion`, `codigo_inscripcion` (`UNIQUE`), `archivado` (default `0`). | Aprobado en MySQL, `health.php` y phpMyAdmin: `uq_cursos_codigo UNIQUE`, `fk_cursos_profesor`, `archivado DEFAULT 0`. | `[x]` | 2026-12-01 |
| `TC-4.2` | `4.2` | Creación válida de curso por Profesor | Genera código único, asigna `profesor_id` de sesión, estado activo y muestra confirmación. | Aprobado en HTTP y Chrome: creó `Programación Web` con código único `4VYFF7ZW`, `profesor_id=45` y `archivado=0`. | `[x]` | 2026-12-01 |
| `TC-4.3` | `4.2` | Creación con nombre vacío o solo espacios | PHP rechaza el guardado con mensaje claro en español y no inserta en BD. | Aprobado en HTTP y Chrome: rechazó `"   "` con `"El nombre del curso es obligatorio."` sin insertar en BD. | `[x]` | 2026-12-01 |
| `TC-4.4` | `4.2` | Intento de creación desde cuenta Estudiante | Responde HTTP `403 — Acceso denegado` sin insertar en BD. | Aprobado en HTTP y Chrome: respondió HTTP `403` con `"403 — Acceso denegado"` sin insertar en BD. | `[x]` | 2026-12-01 |
| `TC-4.5` | `4.3` | Listado sin cursos y listado con cursos propios | Avisa si está vacío; con cursos muestra nombre, código, estado y enlace a detalle. | *Pendiente* | `[ ]` | — |
| `TC-4.6` | `4.3` | Profesor B manipula `?id=<curso_profesor_A>` | Responde HTTP `403 — Acceso denegado` sin mostrar datos del curso ajeno. | *Pendiente* | `[ ]` | — |

---

## Parte B — Verificación de Tarea 5 (`CUR-02`)

| Caso | Subtarea | Escenario | Resultado esperado | Resultado obtenido | Estado | Fecha |
| --- | --- | --- | --- | --- | --- | --- |
| `TC-5.1` | `5.1` | Edición válida de curso propio | Carga datos actuales, valida nombre no vacío, guarda cambios y persisten al volver a consultar. | APROBADA | `[x]` | `verify_5_1.php`, `subtarea-5.1-edicion-exitosa.png`, `evidencia-subtarea-5.1.md` |
| `TC-5.2` | `5.1` | Edición con nombre vacío/espacios | Rechaza el guardado manteniendo los valores previos en BD. | APROBADA | `[x]` | `verify_5_1.php`, `subtarea-5.1-nombre-vacio.png`, `evidencia-subtarea-5.1.md` |
| `TC-5.3` | `5.1` | Profesor B intenta editar curso de Profesor A | Responde HTTP `403 — Acceso denegado` y no modifica el curso. | APROBADA | `[x]` | `verify_5_1.php`, `subtarea-5.1-profesor-b-403.png`, `evidencia-subtarea-5.1.md` |
| `TC-5.4` | `5.2` | Flujo de confirmación de archivado (Cancelar vs Confirmar) | Cancelar mantiene `archivado = 0`; confirmar cambia a `archivado = 1` sin borrar curso ni inscripciones. | APROBADA | `[x]` | `verify_5_2.php`, `subtarea-5.2-confirmacion.png`, `subtarea-5.2-cancelar-activo.png`, `subtarea-5.2-archivado-ok.png`, `evidencia-subtarea-5.2.md` |
| `TC-5.5` | `5.2` | Profesor B intenta archivar curso de Profesor A | Responde HTTP `403 — Acceso denegado` sin archivar el curso. | APROBADA | `[x]` | `verify_5_2.php`, `subtarea-5.2-profesor-b-403.png`, `evidencia-subtarea-5.2.md` |
| `TC-5.6` | `5.3` | Consulta y bloqueo de sesiones en curso archivado | Listado/detalle identifica `Archivado` y permite consultar; solicitud directa para nueva sesión es rechazada. | APROBADA | `[x]` | `verify_5_3.php`, `subtarea-5.3-listado-estados.png`, `subtarea-5.3-detalle-archivado.png`, `subtarea-5.3-sesion-bloqueada-409.png`, `evidencia-subtarea-5.3.md` |
| `TC-5.7` | `5.3` | Operación de nueva sesión en curso activo | Permitida sin bloqueo en curso con `archivado = 0`. | APROBADA | `[x]` | `verify_5_3.php`, `subtarea-5.3-sesion-activo-200.png`, `evidencia-subtarea-5.3.md` |

---

## Parte C — Verificación de Tarea 6 (`CUR-04`, `CUR-03`)

| Caso | Subtarea | Escenario | Resultado esperado | Resultado obtenido | Estado | Fecha |
| --- | --- | --- | --- | --- | --- | --- |
| `TC-6.1` | `6.1` | Estructura de tabla `inscripciones` en MySQL | FKs a `cursos` y `usuarios`, restricción `UNIQUE(curso_id, estudiante_id)`, validación de rol `ESTUDIANTE`. | APROBADA | `[x]` | `verify_6_1.php`, `subtarea-6.1-health.png`, `subtarea-6.1-estructura-inscripciones.png`, `evidencia-subtarea-6.1.md` |
| `TC-6.2` | `6.2` | Inscripción válida de Estudiante por código en curso activo | Crea 1 inscripción usando el `estudiante_id` de sesión y muestra confirmación. | APROBADA | `[x]` | `verify_6_2.php`, `subtarea-6.2-inscripcion-exitosa.png`, `evidencia-subtarea-6.2.md` |
| `TC-6.3` | `6.2` | Solicitud manipulada enviando `estudiante_id` ajeno | Ignora el ID enviado e inscribe exclusivamente al estudiante de la sesión (o rechaza si ya está inscrito). | APROBADA | `[x]` | `verify_6_2.php` (`CHECK_3_SESION_IGNORA_EST_AJENO`), `evidencia-subtarea-6.2.md` |
| `TC-6.4` | `6.2` | Código inválido o inexistente | Muestra mensaje de error claro sin insertar en BD. | APROBADA | `[x]` | `verify_6_2.php`, `subtarea-6.2-codigo-invalido.png`, `evidencia-subtarea-6.2.md` |
| `TC-6.5` | `6.2` | Inscripción repetida al mismo curso | Rechaza duplicado con mensaje claro manteniendo 1 sola fila. | APROBADA | `[x]` | `verify_6_2.php`, `subtarea-6.2-inscripcion-repetida.png`, `evidencia-subtarea-6.2.md` |
| `TC-6.6` | `6.2` / `5.3` | Intento de inscripción por código en curso archivado | Rechaza la inscripción con mensaje claro sin alterar inscripciones previas. | APROBADA | `[x]` | `verify_6_2.php`, `subtarea-6.2-curso-archivado.png`, `evidencia-subtarea-6.2.md` |
| `TC-6.7` | `6.3` | Listado de inscritos en detalle del curso (vacío vs con alumnos) | Sin inscritos muestra aviso; tras inscripción muestra nombre y correo y el estudiante ve el curso en su historial. | APROBADA | `[x]` | `tests/verificar_modulo2.php`, `subtarea-6.3-sin-inscritos.png`, `subtarea-6.3-estudiante-inscrito.png`, `subtarea-6.3-profesor-ve-inscritos.png`, `evidencia-subtarea-6.3.md` |
| `TC-6.8` | `6.3` | Profesor ajeno intenta ver inscritos de otro curso | Responde HTTP `403 — Acceso denegado`. | APROBADA | `[x]` | `subtarea-6.3-profesor-b-403.png`, `evidencia-subtarea-6.3.md` |

---

## Parte D — Verificación de Tarea 7 (`SISTEMADEG-31` a `SISTEMADEG-34`)

| Caso | Subtarea | Escenario | Resultado esperado | Resultado obtenido | Estado | Fecha |
| --- | --- | --- | --- | --- | --- | --- |
| `TC-7.1` | `7.1` | Estructura de tabla `sesiones_clase` en MySQL | Columnas `id`, `curso_id` (FK a `cursos`), `fecha`, `estado` (`ENUM('ABIERTA','CERRADA') DEFAULT 'ABIERTA'`). | APROBADA | `[x]` | `verify_7_1.php`, `subtarea-7.1-health.png`, `subtarea-7.1-estructura-sesiones.png`, `evidencia-subtarea-7.1.md` |
| `TC-7.2` | `7.2` | Creación válida de sesión con fecha | Guarda sesión en curso activo con fecha e estado inicial `ABIERTA`; redirige al detalle. | APROBADA | `[x]` | `verify_7_2.php`, `subtarea-7.2-sesion-creada-detalle.png`, `evidencia-subtarea-7.2.md` |
| `TC-7.3` | `7.2` | Fecha inválida o vacía | Rechaza sin insertar y muestra error claro en español. | APROBADA | `[x]` | `verify_7_2.php`, `subtarea-7.2-fecha-invalida.png`, `evidencia-subtarea-7.2.md` |
| `TC-7.4` | `7.2` | Intento de crear sesión en curso archivado | Responde HTTP `409` sin insertar sesión. | APROBADA | `[x]` | `verify_7_2.php`, `subtarea-7.2-curso-archivado-409.png`, `evidencia-subtarea-7.2.md` |
| `TC-7.5` | `7.2` | Listado en curso y bloqueo a usuario sin permisos (`403`) | Detalle del curso lista fecha/estado con enlace a detalle; profesor ajeno y estudiante reciben `403`. | APROBADA | `[x]` | `verify_7_2.php`, `subtarea-7.2-listado-sesiones.png`, `subtarea-7.2-sin-permisos-403.png`, `evidencia-subtarea-7.2.md` |
| `TC-7.6` | `7.3` | Confirmación de cierre (`Cancelar` vs `Confirmar cierre`) | `Cancelar` conserva `ABIERTA`; `Confirmar cierre` cambia a `CERRADA` conservando fecha e información. | APROBADA | `[x]` | `verify_7_3.php`, `subtarea-7.3-confirmacion-cierre.png`, `subtarea-7.3-cancelar-abierta.png`, `subtarea-7.3-cerrada-ok.png`, `evidencia-subtarea-7.3.md` |
| `TC-7.7` | `7.3` | Idempotencia al repetir cierre | Repetir cierre conserva `CERRADA`, fecha y `cerrada_en` sin alterar información. | APROBADA | `[x]` | `verify_7_3.php`, `subtarea-7.3-repetir-cierre.png`, `evidencia-subtarea-7.3.md` |
| `TC-7.8` | `7.3` | Profesor ajeno o estudiante intenta cerrar sesión | Responde HTTP `403 — Acceso denegado` sin modificar la sesión. | APROBADA | `[x]` | `verify_7_3.php`, `subtarea-7.3-profesor-b-403.png`, `evidencia-subtarea-7.3.md` |
| `TC-7.9` | `7.3` | Recorrido completo CLI `tests/verificar_tarea7.php` | Todas las aserciones de creación, consulta y cierre aprueban sin residuos en BD. | APROBADA | `[x]` | `tests/verificar_tarea7.php` (`9/9 PASS`) |
