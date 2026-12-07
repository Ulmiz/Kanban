# Plan Técnico — Módulo 5: Reportes, Filtros/CSV e Historial (`modulo-05-reportes`)

## 1. Archivos y Contratos

| Componente | Archivo | Contrato |
| --- | --- | --- |
| Lógica de cálculo y CSV | `src/reportes/reportes.php` | `validar_rango_fechas()`, `obtener_sesiones_cerradas_curso()`, `obtener_estadisticas_estudiantes_curso()`, `ordenar_tabla_estudiantes()`, `obtener_asistencia_por_sesion()`, `obtener_historial_sesiones_estudiante()`, `generar_csv_reporte_estudiantes()`, `formatear_porcentaje()` |
| Gráfico SVG | `src/reportes/grafico_svg.php` | `generar_grafico_asistencia_svg()` — genera SVG inline puro HTML5/SVG sin librerías externas |
| Controladores Profesor | `public/profesor/reportes.php`, `public/profesor/reportes_csv.php` | Protegidos `PROFESOR` + `obtener_curso_de_profesor()`; validación de fechas `422`, ordenamiento por columna, render del dashboard y exportación CSV (`UTF-8 BOM` + `,`) |
| Controlador Estudiante | `public/estudiante/historial.php` | Protegido `ESTUDIANTE`; valida `curso_id` inscrito, bloquea `estudiante_id` ajeno o intentos de mutación (`403`), reutiliza `obtener_estadisticas_estudiantes_curso()` |
| Vistas y estilos | `views/profesor/reportes.php`, `views/profesor/curso_detalle.php`, `views/profesor/cursos.php`, `views/estudiante/historial.php`, `public/assets/css/styles.css` | KPIs, tabla ordenable, gráfico SVG, barra de filtro/CSV y vista de solo lectura del estudiante |
| Pruebas CLI/HTTP | `tests/verificar_modulo5.php` | Cubre los 15 casos de prueba de la guía en lógica PDO y peticiones HTTP directas sin dejar residuos en `sgap_db` |

## 2. Validaciones en servidor y decisiones técnicas

1. **Propiedad y permisos**:
   - `profesor/reportes.php` y `profesor/reportes_csv.php` validan `PROFESOR` (`cargar_identidad_autenticada`) y propiedad del curso (`obtener_curso_de_profesor`), respondiendo `403 — Acceso denegado` o `404` según corresponda.
   - `estudiante/historial.php` toma `estudiante_id` exclusivamente de `$_SESSION` (`cargar_identidad_autenticada`), rechaza `estudiante_id` diferente (`403`), `curso_id` no inscrito (`403`) e intentos de mutación (`POST` con `accion`/`estado`/`editar`/`eliminar` o métodos `DELETE`/`PUT`/`PATCH` con `403`).
2. **Filtro por fechas**:
   - Se aplica sobre `sesiones_clase.fecha` (formato estricto `YYYY-MM-DD`). Si se envía `fecha_inicio > fecha_fin` o formato inválido, responde HTTP `422` y muestra mensaje de error claro sin exportar CSV ni romper la vista.
3. **Consultas PDO seguras**:
   - Con `PDO::ATTR_EMULATE_PREPARES => false`, cada marcador `:nombre` aparece una sola vez por sentencia preparada; no se concatenan columnas ordenables ni entradas de usuario en SQL (whitelist en PHP sobre `$columna` y `$direccion`).
4. **CSV compatible con Excel**:
   - Encabezados `Content-Type: text/csv; charset=UTF-8`, `Content-Disposition: attachment; filename="reporte-curso-<id>[...].csv"`, prefijo BOM UTF-8 (`\xEF\xBB\xBF`), columnas exactas `Estudiante`, `Porcentaje de asistencia (%)`, `Faltas`, `Puntos de participación`.
