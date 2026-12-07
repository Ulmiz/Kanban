# Backlog y Checklist de Tareas — Módulo 5: Reportes, Filtros/CSV e Historial del Estudiante

Fuente: guía `SISTEMADEG` — **Tareas 13, 14 y 15** (`SISTEMADEG-55` a `SISTEMADEG-66`). Marcar `[x]` únicamente después de verificar en PHP/MySQL, `tests/verificar_modulo5.php` y evidencia individual en Chrome (`.mp4` + `.png`).

---

## Resumen de Tareas y Subtareas

| Tarea / Subtarea | Clave | Estado |
| --- | --- | --- |
| **Tarea 13. Dashboard de reportes del profesor** | `SISTEMADEG-55` | `[x]` |
| Subtarea 13.1. Calcular indicadores generales del curso | `SISTEMADEG-56` | `[x]` |
| Subtarea 13.2. Implementar tabla de estadísticas por estudiante | `SISTEMADEG-57` | `[x]` |
| Subtarea 13.3. Implementar gráfico de asistencia por sesión | `SISTEMADEG-58` | `[x]` |
| **Tarea 14. Filtrado por fechas y exportación CSV** | `SISTEMADEG-59` | `[x]` |
| Subtarea 14.1. Implementar filtro por rango de fechas | `SISTEMADEG-60` | `[x]` |
| Subtarea 14.2. Implementar exportación de reportes en CSV | `SISTEMADEG-61` | `[x]` |
| Subtarea 14.3. Verificar funcionamiento de filtros y exportación | `SISTEMADEG-62` | `[x]` |
| **Tarea 15. Historial y estadísticas del estudiante** | `SISTEMADEG-63` | `[x]` |
| Subtarea 15.1. Implementar vista del historial del estudiante | `SISTEMADEG-64` | `[x]` |
| Subtarea 15.2. Mostrar estadísticas individuales por curso | `SISTEMADEG-65` | `[x]` |
| Subtarea 15.3. Verificar privacidad, permisos y funcionamiento del módulo | `SISTEMADEG-66` | `[x]` |

---

## Checklist Detallado

### Tarea 13 (`SISTEMADEG-55`) — Dashboard de reportes del profesor
- [x] `13.1`: Calcula promedio de asistencia del curso, total de puntos de participación y cantidad de sesiones cerradas del curso seleccionado (ceros sin errores si no hay registros).
- [x] `13.2`: Muestra tabla con todos los estudiantes inscritos del curso (nombre, porcentaje de asistencia, faltas y puntos de participación) ordenable por cada columna.
- [x] `13.3`: Muestra gráfico SVG de asistencia por sesión cerrada identificada por fecha o mensaje informativo si no hay sesiones cerradas.

### Tarea 14 (`SISTEMADEG-59`) — Filtrado por fechas y exportación CSV
- [x] `14.1`: Campos de fecha inicial y fecha final que actualizan indicadores, tabla y gráfico, rechazan `fecha_inicio > fecha_fin` (`422`), permiten limpiar el filtro y avisan si no hay registros en el periodo.
- [x] `14.2`: Botón `Exportar CSV` que descarga archivo `.csv` UTF-8 con BOM, respetando curso, filtro y orden, con datos idénticos a la tabla.
- [x] `14.3`: Verificación integral de rangos válidos, inválidos, vacíos, limpieza de filtro y descarga CSV verificada en pruebas automatizadas y Chrome.

### Tarea 15 (`SISTEMADEG-63`) — Historial y estadísticas del estudiante
- [x] `15.1`: Muestra cursos inscritos, selector de curso, fechas de sesiones cerradas y estado de asistencia en modo solo lectura (sin opciones para editar o borrar).
- [x] `15.2`: Calcula porcentaje de asistencia, asistencias, faltas y puntos de participación acumulados reutilizando el motor de Tarea 13 y se actualiza al cambiar de curso sin errores si no hay registros.
- [x] `15.3`: Verifica privacidad y permisos en servidor (solo autenticados, bloqueo a otro estudiante `403`, bloqueo a curso ajeno `403`, bloqueo a edición/borrado `403`) y los 15 casos en `tests/verificar_modulo5.php` + Chrome.
