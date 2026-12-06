# Especificación SDD — Módulo 4: Participación (`modulo-04-participacion`)

- **Proyecto:** Sistema de Gestión de Asistencias y Participación en Clases (`SGAP`)
- **Requisito funcional ERS:** `RF-09` (Registro de participación)
- **Fuente:** Tablero `SISTEMADEG` — **Tarea 11** (`SISTEMADEG-47` a `50`) y **Tarea 12** (`SISTEMADEG-51` a `54`)
- **Dependencias:** Módulos 1 (Autenticación y roles), 2 (Cursos, inscripciones y sesiones) y 3 (Asistencias).

---

## 1. Propósito

Permitir que el profesor propietario de un curso registre intervenciones (`+1`) de estudiantes inscritos durante una sesión de clase `ABIERTA`, consulte el contador por estudiante en esa sesión sin mezclar sesiones ni alumnos, y corrija errores deshaciendo únicamente el registro más reciente (`Deshacer último +1`).

---

## 2. Reglas de negocio globales (invariantes)

1. Solo el **profesor propietario** del curso puede registrar o deshacer participaciones de ese curso.
2. Un estudiante u otro profesor no puede registrar ni deshacer participaciones del curso (`403 — Acceso denegado`).
3. Cada participación pertenece a un **estudiante inscrito** y a una **sesión abierta** (`ABIERTA`).
4. Una **sesión cerrada** (`CERRADA`) no permite registrar ni deshacer participaciones (`409`), incluso mediante solicitud `POST` directa.
5. Un estudiante puede tener múltiples participaciones en la misma sesión: cada registro representa una intervención.
6. Cada participación almacena: `id`, `sesion_id`, `estudiante_id`, `registrado_por` y `creado_en` (fecha y hora).
7. El contador de un estudiante es la cantidad de registros guardados en esa sesión; si no tiene registros muestra `0` y nunca baja de `0`.
8. Los contadores de otras sesiones y de otros estudiantes nunca se mezclan ni se alteran.
9. Toda solicitud rechazada muestra un mensaje claro en español y no modifica ningún registro.
10. Persistencia: al recargar la pantalla, el contador coincide exactamente con lo guardado en MySQL.

---

## 3. Tareas y Criterios de Aceptación

### Tarea 11 (`SISTEMADEG-47`) — Permitir que el profesor registre y consulte la participación de sus estudiantes
- **Subtarea 11.1 (`SISTEMADEG-48`) — Preparar almacenamiento de participaciones:**
  - Tabla `participaciones` con `id`, `sesion_id` (`FK -> sesiones_clase(id)`), `estudiante_id` (`FK -> usuarios(id)`), `registrado_por` (`FK -> usuarios(id)`) y `creado_en`.
  - Admite múltiples intervenciones por estudiante y sesión.
- **Subtarea 11.2 (`SISTEMADEG-49`) — Implementar registro de una participación:**
  - Lista de estudiantes de la sesión incluye botón **`+1`**.
  - Cada acción confirmada inserta una fila en `participaciones`.
  - Servidor valida: profesor propietario, sesión abierta e inscripción del estudiante.
- **Subtarea 11.3 (`SISTEMADEG-50`) — Mostrar y comprobar contadores de participación:**
  - Muestra el contador por estudiante en la sesión actual (`0` si no tiene).
  - Al sumar `+1` o recargar, coincide exactamente con la cantidad en BD sin mezclar sesiones.

### Tarea 12 (`SISTEMADEG-51`) — Permitir que el profesor corrija la última participación registrada de un estudiante
- **Subtarea 12.1 (`SISTEMADEG-52`) — Implementar corrección del último registro:**
  - Incluye botón **`Deshacer último +1`** por estudiante.
  - Identifica y elimina únicamente el registro más reciente (`ORDER BY creado_en DESC, id DESC LIMIT 1`) de ese estudiante en esa sesión.
  - Si tiene `0` participaciones, no elimina nada y mantiene el contador en `0`.
- **Subtarea 12.2 (`SISTEMADEG-53`) — Comprobar permisos y restricciones de corrección:**
  - Bloquea a estudiantes y profesores ajenos (`403`).
  - Rechaza registros y deshacer en sesiones cerradas (`409`), incluso en `POST` directo.
  - Rechaza operaciones sobre estudiantes no inscritos en el curso (`403`) conservando intactos los registros existentes.
- **Subtarea 12.3 (`SISTEMADEG-54`) — Verificar flujo completo de participación:**
  - Recorrido completo: `0 -> +1 -> +1 (2) -> Deshacer (1) -> recarga (1) -> aislamiento otros estudiantes/sesiones -> contador 0 -> rechazo tras cerrar sesión`.
