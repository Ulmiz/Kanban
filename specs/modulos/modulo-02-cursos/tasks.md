# Backlog y Checklist de Tareas — Módulo 2: Gestión de Cursos

Requisitos relacionados: `CUR-01`, `CUR-02`, `CUR-03`, `CUR-04`. Periodo previsto: `2026-11-29` a `2026-12-01`. Marcar `[x]` únicamente cuando cada criterio haya sido verificado en PHP/MySQL y con su evidencia en video `.mp4` y capturas `.png`.

---

## Resumen de Tareas y Subtareas

| Tarea / Subtarea | Requisitos | Dependencias | Inicio | Fin | Estado |
| --- | --- | --- | --- | --- | --- |
| **Tarea 4. Permitir que el profesor cree y consulte sus cursos** | `CUR-01`, `CUR-03` | Módulo 1 | 2026-11-29 | 2026-11-29 | `[ ]` |
| Subtarea 4.1. Preparar el almacenamiento de cursos | `CUR-01` | `1.1` | 2026-11-29 | 2026-11-29 | `[x]` |
| Subtarea 4.2. Crear el formulario y guardar los cursos | `CUR-01` | `4.1`, `3.2` | 2026-11-29 | 2026-11-29 | `[x]` |
| Subtarea 4.3. Mostrar los cursos propios y su detalle | `CUR-03` | `4.2`, `3.3` | 2026-11-29 | 2026-11-29 | `[ ]` |
| **Tarea 5. Permitir que el profesor actualice y archive sus cursos conservando su información** | `CUR-02` | Tarea 4 | 2026-11-30 | 2026-12-01 | `[x]` |
| Subtarea 5.1. Implementar la edición del curso | `CUR-02` | `4.3` | 2026-11-30 | 2026-11-30 | `[x]` |
| Subtarea 5.2. Implementar el archivado | `CUR-02` | `4.3` | 2026-11-30 | 2026-11-30 | `[x]` |
| Subtarea 5.3. Restricciones del archivado | `CUR-02` | `5.2` | 2026-11-30 | 2026-12-01 | `[x]` |
| **Tarea 6. Permitir que los estudiantes se inscriban por código y que el profesor consulte a sus inscritos** | `CUR-04`, `CUR-03` | Tarea 5 | 2026-12-01 | 2026-12-01 | `[x]` |
| Subtarea 6.1. Preparar el almacenamiento de inscripciones | `CUR-04` | `4.1` | 2026-12-01 | 2026-12-01 | `[x]` |
| Subtarea 6.2. Implementar la inscripción mediante código | `CUR-04` | `6.1`, `5.3` | 2026-12-01 | 2026-12-01 | `[x]` |
| Subtarea 6.3. Mostrar y comprobar los inscritos del curso | `CUR-03`, `CUR-04` | `6.2`, `4.3` | 2026-12-01 | 2026-12-01 | `[x]` |
| **Tarea 7. Permitir que el profesor abra y cierre sesiones de clase de sus cursos** | `SISTEMADEG-31` | Tarea 6 | 2026-12-01 | 2026-12-01 | `[x]` |
| Subtarea 7.1. Preparar el almacenamiento de sesiones de clase | `SISTEMADEG-32` | `4.1` | 2026-12-01 | 2026-12-01 | `[x]` |
| Subtarea 7.2. Crear y listar sesiones de clase | `SISTEMADEG-33` | `7.1`, `5.3` | 2026-12-01 | 2026-12-01 | `[x]` |
| Subtarea 7.3. Implementar y comprobar el cierre de sesiones | `SISTEMADEG-34` | `7.2` | 2026-12-01 | 2026-12-01 | `[x]` |

---

## Checklist Detallado por Criterios de Aceptación

### Tarea 4 — Permitir que el profesor cree y consulte sus cursos
- [ ] El curso se guarda a nombre del profesor autenticado, con código único y estado activo.
- [ ] El profesor puede consultar sus cursos y su detalle; un estudiante u otro profesor no puede administrarlos.

#### Subtarea 4.1 — Preparar el almacenamiento de cursos
- [x] La tabla incluye identificador, nombre, descripción, código de inscripción único, profesor y estado archivado.
- [x] Cada curso se vincula con un profesor existente y se crea activo.

#### Subtarea 4.2 — Crear el formulario y guardar los cursos
- [x] El formulario contiene nombre, descripción y botón para guardar. PHP rechaza nombres vacíos o formados solo por espacios.
- [x] El servidor genera el código único y toma el profesor de la sesión; al guardar muestra confirmación.
- [x] Se comprueban el registro válido, el nombre vacío y el intento de creación desde una cuenta de estudiante.

#### Subtarea 4.3 — Mostrar los cursos propios y su detalle
- [ ] El listado muestra nombre, código y estado, permite abrir el detalle y avisa cuando no existen cursos.
- [ ] Cambiar el identificador en la solicitud no permite consultar un curso ajeno. Se comprueba con dos profesores.

---

### Tarea 5 — Permitir que el profesor actualice y archive sus cursos conservando su información
- [x] Solo el propietario puede modificar o archivar el curso.
- [x] La edición conserva los cambios y el archivado mantiene el historial y las inscripciones existentes.
- [x] Un curso archivado se puede consultar, pero no admite nuevas inscripciones ni nuevas sesiones.

#### Subtarea 5.1 — Implementar la edición del curso
- [x] El formulario carga los datos actuales y PHP valida que el nombre no esté vacío ni contenga solo espacios.
- [x] Al guardar, los cambios permanecen al volver a consultar y se muestra una confirmación.
- [x] El servidor verifica al propietario. Se prueban una edición válida y el intento de editar un curso ajeno.

#### Subtarea 5.2 — Implementar el archivado
- [x] El sistema pide confirmación antes de archivar; confirmar cambia el estado y cancelar lo conserva.
- [x] Archivar no elimina el curso, las inscripciones ni los registros previos.
- [x] El servidor comprueba que el curso pertenece al profesor de la sesión.

#### Subtarea 5.3 — Restricciones del archivado
- [x] El listado o detalle identifica el curso como archivado y permite consultar sus datos.
- [x] El servidor rechaza nuevas inscripciones y nuevas sesiones del curso archivado, incluso mediante una solicitud directa.
- [x] La restricción no bloquea estas operaciones en cursos activos.

---

### Tarea 6 — Permitir que los estudiantes se inscriban por código y que el profesor consulte a sus inscritos
- [x] Un código válido de un curso activo crea una inscripción para el estudiante autenticado y muestra confirmación.
- [x] Un código inválido, un curso archivado o una inscripción repetida producen un mensaje claro sin guardar registros incorrectos.
- [x] El profesor consulta a los inscritos de sus cursos y el estudiante identifica los cursos a los que se incorporó.

#### Subtarea 6.1 — Preparar el almacenamiento de inscripciones
- [x] Cada inscripción vincula un curso y un estudiante existentes.
- [x] La base de datos impide duplicar el par curso y estudiante.
- [x] Se comprueba que la cuenta vinculada tenga rol de estudiante.

#### Subtarea 6.2 — Implementar la inscripción mediante código
- [x] La pantalla incluye un campo para el código; el servidor verifica que corresponda a un curso existente y activo.
- [x] El estudiante se obtiene de la sesión, sin aceptar la identidad de otra persona enviada en el formulario.
- [x] El código válido crea la inscripción y confirma el resultado. Los intentos inválidos o repetidos muestran un error claro sin alterar las inscripciones existentes.

#### Subtarea 6.3 — Mostrar y comprobar los inscritos del curso
- [x] El profesor ve nombre y correo de los inscritos de sus cursos; si no hay inscritos, se muestra un aviso.
- [x] Una inscripción nueva aparece en el listado y el estudiante puede identificar el curso al que se incorporó.
- [x] Se prueban código inválido, inscripción repetida, curso archivado y acceso a un curso de otro profesor.

---

### Tarea 7 (`SISTEMADEG-31`) — Permitir que el profesor abra y cierre sesiones de clase de sus cursos
- [x] El profesor puede crear una sesión en un curso activo propio.
- [x] La sesión guarda su fecha y comienza con estado **ABIERTA**.
- [x] El profesor puede consultar las sesiones de su curso.
- [x] Puede cerrar una sesión abierta mediante confirmación.
- [x] El cierre cambia su estado a **CERRADA** y conserva su información.
- [x] El servidor rechaza operaciones de profesores ajenos y estudiantes.

#### Subtarea 7.1 (`SISTEMADEG-32`) — Preparar el almacenamiento de sesiones de clase
- [x] Cada sesión tiene identificador, curso, fecha y estado.
- [x] El estado admite **ABIERTA** y **CERRADA**.
- [x] La sesión se relaciona con un curso existente.
- [x] La creación guarda inicialmente el estado **ABIERTA**.

#### Subtarea 7.2 (`SISTEMADEG-33`) — Crear y listar sesiones de clase
- [x] El profesor puede indicar una fecha válida y crear la sesión.
- [x] El servidor verifica propiedad y estado activo del curso.
- [x] El listado muestra fecha y estado de cada sesión del curso seleccionado.
- [x] Cada sesión permite abrir su detalle.
- [x] Se prueban fecha inválida, curso archivado y acceso de un usuario sin permisos.

#### Subtarea 7.3 (`SISTEMADEG-34`) — Implementar y comprobar el cierre de sesiones
- [x] Cerrar una sesión solicita confirmación.
- [x] Confirmar cambia una sesión abierta a **CERRADA**.
- [x] Cancelar mantiene la sesión abierta.
- [x] Repetir el cierre conserva el estado y la información.
- [x] El servidor verifica que la sesión pertenezca a un curso del profesor autenticado.
- [x] Se comprueba el recorrido de creación, consulta y cierre.
