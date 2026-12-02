# Especificación SDD — Módulo 2: Gestión de Cursos (`modulo-02-cursos`)

- **Proyecto:** Sistema de Gestión de Asistencias y Participación en Clases (`SGAP`)
- **Requisitos relacionados:** `CUR-01`, `CUR-02`, `CUR-03`, `CUR-04`
- **Periodo previsto:** 29 de noviembre al 1 de diciembre de 2026 (límite de cuatro tarjetas en proceso, una tarea principal por día).
- **Tareas cubiertas:** **Tarea 4** (`4.1`–`4.3`), **Tarea 5** (`5.1`–`5.3`), **Tarea 6** (`6.1`–`6.3`) y **Tarea 7** (`7.1`–`7.3`, `SISTEMADEG-31` a `SISTEMADEG-34`).

---

## 1. Propósito

Permitir que cada profesor cree, consulte, actualice y archive sus propios cursos (conservando siempre su historial) y que los estudiantes se inscriban en cursos activos mediante un código único de inscripción, garantizando el aislamiento por rol y por propiedad en el servidor.

## 2. Actores

| Actor | Capacidades principales | Restricciones |
| --- | --- | --- |
| **PROFESOR (propietario)** | Crear cursos, consultar su listado y detalle, editar nombre/descripción, archivar con confirmación y ver los estudiantes inscritos. | Solo administra cursos cuyo `profesor_id` coincide con su `$_SESSION['usuario_id']`. |
| **PROFESOR (ajeno)** | — | Recibe `403 — Acceso denegado` si intenta ver, editar, archivar o abrir sesiones de cursos de otro profesor. |
| **ESTUDIANTE** | Inscribirse a cursos activos mediante código y consultar la lista de cursos a los que se incorporó. | No puede crear/editar/archivar cursos ni inscribirse a cursos archivados o duplicar su inscripción. |

---

## 3. Requisitos Funcionales y Criterios de Aceptación

### Tarea 4 — Permitir que el profesor cree y consulte sus cursos
- **Inicio y fin:** 29/11/2026 | **Requisitos:** `CUR-01`, `CUR-03`
- **Requisito principal:** El profesor debe poder registrar un curso con nombre y descripción, obtener un código de inscripción y consultar únicamente los cursos que le pertenecen.
- **Criterios de aceptación de la tarea:**
  - El curso se guarda a nombre del profesor autenticado, con código único y estado activo.
  - El profesor puede consultar sus cursos y su detalle; un estudiante u otro profesor no puede administrarlos.

#### Subtarea 4.1 — Preparar el almacenamiento de cursos
- La tabla `cursos` incluye identificador (`id`), nombre (`nombre`), descripción (`descripcion`), código de inscripción único (`codigo_inscripcion`), profesor (`profesor_id`) y estado archivado (`archivado`).
- Cada curso se vincula con un profesor existente en `usuarios` (`FOREIGN KEY`) y se crea activo (`archivado = 0`).

#### Subtarea 4.2 — Crear el formulario y guardar los cursos
- El formulario contiene `nombre`, `descripción` y botón para guardar.
- PHP rechaza nombres vacíos o formados solo por espacios (`trim()`).
- El servidor genera el código único (`codigo_inscripcion`) y toma el profesor exclusivamente de la sesión (`$_SESSION['usuario_id']`); al guardar muestra confirmación en español.
- Se comprueban el registro válido, el nombre vacío y el intento de creación desde una cuenta de estudiante (`403 — Acceso denegado`).

#### Subtarea 4.3 — Mostrar los cursos propios y su detalle
- El listado muestra `nombre`, `código` y `estado` (`Activo` / `Archivado`), permite abrir el detalle y avisa cuando no existen cursos.
- Cambiar el identificador (`?id=...`) en la solicitud no permite consultar un curso ajeno (`403 — Acceso denegado`). Se comprueba con dos profesores.

---

### Tarea 5 — Permitir que el profesor actualice y archive sus cursos conservando su información
- **Inicio y fin:** 30/11/2026 | **Requisito:** `CUR-02`
- **Requisito principal:** El profesor debe poder corregir los datos de sus cursos y archivarlos sin borrar la información que ya tienen.
- **Criterios de aceptación de la tarea:**
  - Solo el propietario puede modificar o archivar el curso.
  - La edición conserva los cambios y el archivado mantiene el historial y las inscripciones existentes.
  - Un curso archivado se puede consultar, pero no admite nuevas inscripciones ni nuevas sesiones.

#### Subtarea 5.1 — Implementar la edición del curso
- El formulario carga los datos actuales (`nombre` y `descripción`) y PHP valida que el nombre no esté vacío ni contenga solo espacios.
- Al guardar, los cambios permanecen al volver a consultar y se muestra una confirmación en español.
- El servidor verifica al propietario (`403 — Acceso denegado` si es ajeno). Se prueban una edición válida y el intento de editar un curso ajeno.

#### Subtarea 5.2 — Implementar el archivado
- El sistema pide confirmación explícita antes de archivar; confirmar cambia el estado (`archivado = 1`) y cancelar lo conserva activo sin cambios.
- Archivar no elimina el curso, las inscripciones ni los registros previos.
- El servidor comprueba que el curso pertenece al profesor de la sesión (`403 — Acceso denegado` si es ajeno).

#### Subtarea 5.3 — Restricciones del archivado
- El listado y el detalle identifican el curso como **Archivado** y permiten consultar sus datos.
- El servidor rechaza nuevas inscripciones y nuevas sesiones del curso archivado, incluso mediante una solicitud directa (`POST` directo con `curso_id` o código).
- La restricción no bloquea estas operaciones en cursos activos.

---

### Tarea 6 — Permitir que los estudiantes se inscriban por código y que el profesor consulte a sus inscritos
- **Inicio y fin:** 01/12/2026 | **Requisitos:** `CUR-04`, `CUR-03`
- **Requisito principal:** El estudiante debe poder incorporarse a un curso activo con su código de inscripción. El profesor debe poder consultar a los estudiantes inscritos en sus cursos.
- **Criterios de aceptación de la tarea:**
  - Un código válido de un curso activo crea una inscripción para el estudiante autenticado y muestra confirmación.
  - Un código inválido, un curso archivado o una inscripción repetida producen un mensaje claro sin guardar registros incorrectos.
  - El profesor consulta a los inscritos de sus cursos y el estudiante identifica los cursos a los que se incorporó.

#### Subtarea 6.1 — Preparar el almacenamiento de inscripciones
- Cada inscripción en la tabla `inscripciones` vincula un curso (`curso_id`) y un estudiante (`estudiante_id`) existentes mediante llaves foráneas.
- La base de datos impide duplicar el par `(curso_id, estudiante_id)` mediante restricción `UNIQUE`.
- Se comprueba en el servidor (y en la prueba de verificación) que la cuenta vinculada tenga rol `ESTUDIANTE`.

#### Subtarea 6.2 — Implementar la inscripción mediante código
- La pantalla del estudiante incluye un campo para ingresar el código de inscripción; el servidor verifica que corresponda a un curso existente y activo (`archivado = 0`).
- El estudiante se obtiene exclusivamente de la sesión (`$_SESSION['usuario_id']`), ignorando cualquier `estudiante_id` enviado en el formulario.
- El código válido crea la inscripción y confirma el resultado. Los intentos inválidos, repetidos o de curso archivado muestran un error claro en español sin alterar las inscripciones existentes.

#### Subtarea 6.3 — Mostrar y comprobar los inscritos del curso
- El profesor ve `nombre` y `correo` de los inscritos de sus cursos en el detalle del curso; si no hay inscritos, se muestra un aviso claro.
- Una inscripción nueva aparece en el listado del profesor y el estudiante puede identificar el curso al que se incorporó en su pantalla.
- Se prueban código inválido, inscripción repetida, curso archivado y acceso a un curso de otro profesor.

---

### Tarea 7 (`SISTEMADEG-31`) — Permitir que el profesor abra y cierre sesiones de clase de sus cursos
- **Inicio y fin:** 01/12/2026 | **Módulo:** Módulo de Gestión de Cursos | **Requisito relacionado:** apertura y cierre de sesiones de clase para asistencia y participación.
- **Descripción:** El profesor podrá crear sesiones de clase con fecha, consultar su estado y cerrarlas al terminar. Estas sesiones serán utilizadas por asistencia y participación.
- **Criterios de aceptación de la tarea:**
  - El profesor puede crear una sesión en un curso activo propio.
  - La sesión guarda su fecha y comienza con estado **ABIERTA**.
  - El profesor puede consultar las sesiones de su curso.
  - Puede cerrar una sesión abierta mediante confirmación.
  - El cierre cambia su estado a **CERRADA** y conserva su información.
  - El servidor rechaza operaciones de profesores ajenos y estudiantes (`403 — Acceso denegado`).

#### Subtarea 7.1 (`SISTEMADEG-32`) — Preparar el almacenamiento de sesiones de clase
- Cada sesión tiene identificador (`id`), curso (`curso_id`), fecha (`fecha`) y estado (`estado`).
- El estado admite **ABIERTA** y **CERRADA**.
- La sesión se relaciona con un curso existente (`FOREIGN KEY` a `cursos(id)`).
- La creación guarda inicialmente el estado **ABIERTA**.

#### Subtarea 7.2 (`SISTEMADEG-33`) — Crear y listar sesiones de clase
- El profesor puede indicar una fecha válida y crear la sesión.
- El servidor verifica propiedad y estado activo del curso.
- El listado muestra fecha y estado de cada sesión del curso seleccionado.
- Cada sesión permite abrir su detalle.
- Se prueban fecha inválida, curso archivado y acceso de un usuario sin permisos.

#### Subtarea 7.3 (`SISTEMADEG-34`) — Implementar y comprobar el cierre de sesiones
- Cerrar una sesión solicita confirmación.
- Confirmar cambia una sesión abierta a **CERRADA**.
- Cancelar mantiene la sesión abierta.
- Repetir el cierre conserva el estado y la información.
- El servidor verifica que la sesión pertenezca a un curso del profesor autenticado.
- Se comprueba el recorrido de creación, consulta y cierre.
