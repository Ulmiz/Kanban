# Especificación SDD — Módulo 5: Reportes, Filtros/CSV e Historial del Estudiante (`modulo-05-reportes`)

Fuente funcional: guía `SISTEMADEG` (**Tareas 13, 14 y 15** · claves `SISTEMADEG-55` a `SISTEMADEG-66`).

---

## 1. Propósito y dependencias

El Módulo 5 añade capacidades de consulta analítica de asistencia y participación sobre los datos almacenados en `cursos`, `inscripciones`, `sesiones_clase`, `asistencias` y `participaciones`:

- **Tarea 13 (`SISTEMADEG-55`) — Dashboard de reportes del profesor**: indicadores generales del curso, tabla individual ordenable por columna y gráfico de asistencia por sesión cerrada.
- **Tarea 14 (`SISTEMADEG-59`) — Filtrado por fechas y exportación CSV**: filtro por rango de fechas (`fecha_inicio`, `fecha_fin`) conectado a indicadores, tabla y gráfico, además de descarga CSV compatible con Excel.
- **Tarea 15 (`SISTEMADEG-63`) — Historial y estadísticas del estudiante**: vista de solo lectura por curso inscrito reutilizando los mismos cálculos de asistencia y participación.

---

## 2. Reglas globales y definiciones de cálculo

1. Todo reporte corresponde estrictamente al **curso seleccionado**; nunca se mezclan datos de otros cursos.
2. El gráfico, el conteo de sesiones y el cálculo de asistencias/faltas consideran únicamente **sesiones cerradas** (`estado = 'CERRADA'`).
3. Si no existen registros o sesiones cerradas, la pantalla muestra ceros y un mensaje informativo sin errores.
4. Solo usuarios autenticados acceden; el profesor únicamente consulta sus propios cursos y el estudiante únicamente consulta sus propios datos en cursos donde esté inscrito, en modo **solo lectura**.
5. No es posible acceder a datos de otro usuario o curso manipulando parámetros de URL o formularios (`id`, `curso_id`, `estudiante_id`, `usuario_id`, `rol`): toda restricción se valida en el servidor (`403 — Acceso denegado`).
6. Fórmulas aplicadas (reutilizadas entre Tareas 13, 14 y 15):
   - **Asistencias del estudiante**: cantidad de sesiones cerradas del curso (en el rango) donde tiene `estado = 'PRESENTE'`.
   - **Faltas**: $\text{sesiones cerradas} - \text{asistencias}$ (mínimo `0`).
   - **Porcentaje de asistencia del estudiante**: $\text{sesiones cerradas} > 0 \Rightarrow \text{round}((\text{asistencias} / \text{sesiones cerradas}) \times 100, 2)$; si no hay sesiones cerradas, `0 %`.
   - **Promedio de asistencia del curso**: promedio aritmético de los porcentajes individuales de los estudiantes inscritos (`0 %` si no hay estudiantes o no hay sesiones cerradas).
   - **Puntos de participación**: total de registros vigentes en `participaciones` asociados a sesiones del curso (en el rango de `sesiones_clase.fecha` cuando hay filtro).

---

## 3. Criterios de aceptación (15 casos obligatorios)

| # | Escenario | Resultado esperado |
| --- | --- | --- |
| 1 | Curso sin registros | Indicadores en cero o mensaje informativo, sin errores. |
| 2 | Curso con asistencias y participaciones | Promedio de asistencia, total de participaciones y sesiones cerradas exactos. |
| 3 | Ordenar la tabla por cada columna | Reordena por `Estudiante`, `% de asistencia`, `Faltas` o `Participaciones` sin alterar los datos. |
| 4 | Curso sin sesiones cerradas | El gráfico muestra mensaje informativo sin errores. |
| 5 | Rango de fechas válido | Indicadores, tabla y gráfico se actualizan filtrando `sesiones_clase.fecha`. |
| 6 | Fecha inicial posterior a la final | El filtro se rechaza en servidor (`422`) con mensaje claro. |
| 7 | Rango sin registros | Muestra mensaje informativo y ceros en el periodo. |
| 8 | Limpiar el filtro | Recupera los indicadores, tabla y gráfico generales del curso. |
| 9 | Exportar CSV con y sin filtro | Genera `.csv` UTF-8 con BOM y columnas `Estudiante`, `Porcentaje de asistencia (%)`, `Faltas`, `Puntos de participación`, coincidente con la tabla consultada y compatible con Excel. |
| 10 | Estudiante consulta su historial | Ve solo sus cursos inscritos, fechas de sesiones cerradas, estado de asistencia y puntos. |
| 11 | Estudiante cambia identificador en URL (`estudiante_id` / `curso_id` ajeno) | Acceso rechazado con `403 — Acceso denegado` sin exponer datos de otros. |
| 12 | Estudiante intenta editar o eliminar un registro | No existen controles de edición/borrado y el servidor rechaza con `403`. |
| 13 | Profesor consulta un curso que no es suyo | Acceso rechazado con `403 — Acceso denegado`. |
| 14 | Usuario sin autenticar | Redirigido a `login.php` sin exponer datos protegidos. |
| 15 | Estudiante sin registros | Muestra mensaje informativo y ceros, sin errores. |
