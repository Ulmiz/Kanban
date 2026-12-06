# Backlog y Checklist de Tareas — Módulo 4: Participación (`RF-09`)

Fuente: tablero `SISTEMADEG` — **Tareas 11 y 12** (`SISTEMADEG-47` a `SISTEMADEG-54`). Marcar `[x]` únicamente después de verificar en PHP/MySQL, `tests/verificar_modulo4.php` y evidencia individual en Chrome (`.mp4` + `.png`).

---

## Resumen de Tareas y Subtareas

| Tarea / Subtarea | Clave | Estado |
| --- | --- | --- |
| **Tarea 11. Permitir que el profesor registre y consulte la participación de sus estudiantes** | `SISTEMADEG-47` | `[x]` |
| Subtarea 11.1. Preparar el almacenamiento de participaciones | `SISTEMADEG-48` | `[x]` |
| Subtarea 11.2. Implementar el registro de una participación | `SISTEMADEG-49` | `[x]` |
| Subtarea 11.3. Mostrar y comprobar los contadores de participación | `SISTEMADEG-50` | `[x]` |
| **Tarea 12. Permitir que el profesor corrija la última participación registrada de un estudiante** | `SISTEMADEG-51` | `[x]` |
| Subtarea 12.1. Implementar la corrección del último registro | `SISTEMADEG-52` | `[x]` |
| Subtarea 12.2. Comprobar los permisos y las restricciones de corrección | `SISTEMADEG-53` | `[x]` |
| Subtarea 12.3. Verificar el flujo completo de participación | `SISTEMADEG-54` | `[x]` |

---

## Checklist Detallado

### Tarea 11 (`SISTEMADEG-47`) — Registrar y consultar participación
- [x] `11.1`: Tabla `participaciones` con FKs a `sesiones_clase`, `usuarios` (estudiante) y `usuarios` (profesor), permitiendo múltiples registros por estudiante y sesión.
- [x] `11.2`: Lista de sesión incluye acción `+1` y guarda una participación verificando profesor propietario, inscripción y sesión abierta.
- [x] `11.3`: Muestra contador por estudiante (`0` si no tiene), persiste al recargar y aísla sesiones.

### Tarea 12 (`SISTEMADEG-51`) — Corregir la última participación
- [x] `12.1`: Incluye acción `Deshacer último +1` que elimina solo el registro más reciente (`ORDER BY creado_en DESC, id DESC LIMIT 1`) y mantiene `0` si no hay registros.
- [x] `12.2`: Rechaza en servidor estudiante/profesor ajeno (`403`), sesión cerrada (`409` incluso `POST` directo) y estudiante no inscrito (`403`) sin alterar datos.
- [x] `12.3`: Recorrido completo (`0 -> 1 -> 2 -> 1`, recarga, otros estudiantes/sesiones, contador `0`, bloqueo post-cierre) verificado con `tests/verificar_modulo4.php` y Chrome.
