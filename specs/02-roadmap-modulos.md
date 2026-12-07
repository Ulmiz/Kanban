# Hoja de Ruta de Módulos — SGAP (`02-roadmap-modulos.md`)

Alineado con el documento de requerimientos, el backlog del proyecto (`SISTEMADEG`) y la junta de aclaración con el cliente (**María Rebeca Rosalía Xool May** y equipo **Jahdiel Adrián Tzec Navarrete / Eduardo David García Medina**, 25 de noviembre de 2026).

| # | Módulo | Estado SDD | Alcance principal |
| --- | --- | --- | --- |
| **1** | **Autenticación** | **Completado (`SISTEMADEG-1` a `SISTEMADEG-18`)** | Tareas `1`, `2` y `3`: registro de estudiantes, script CLI para profesores, inicio/cierre de sesión, redirección por rol y control de acceso `403`. |
| **2** | **Gestión de cursos** | **Completado (`CUR-01` a `CUR-04`, `SISTEMADEG-31` a `SISTEMADEG-34`)** | Tareas `4`, `5`, `6` y `7` (`CUR-01` a `CUR-04`, `SISTEMADEG-31`): crear cursos con código único, listar propios y detalle, editar y archivar conservando datos, restricciones del archivado, inscripción por código + vista de inscritos y apertura/cierre de sesiones de clase (`sesiones_clase`). |
| **3** | **Registro de asistencia** | **Completado (`SISTEMADEG-35` a `SISTEMADEG-46`)** | Tareas `8`, `9` y `10`: código QR SVG con vigencia de 15 minutos y renovación manual; validación en servidor de sesión activa, inscripción y vigencia con retorno post-login; lista manual presente/ausente con prioridad manual y cierre automático de ausentes. |
| **4** | **Participación** | **Completado (`SISTEMADEG-47` a `SISTEMADEG-54`)** | Tareas `11` y `12` (`RF-09`): tabla `participaciones`, botón rápido `+1` por estudiante durante una sesión abierta, contadores aislados por sesión, `Deshacer último +1` y validación estricta en servidor. |
| **5** | **Reportes y dashboard** | **Completado (`SISTEMADEG-55` a `SISTEMADEG-66`)** | Tareas `13`, `14` y `15`: dashboard por curso (promedio de asistencia, total de participaciones, sesiones cerradas), tabla individual ordenable, gráfico SVG por sesión cerrada, filtro por fechas, exportación CSV e historial/estadísticas de solo lectura del estudiante. |

## Flujo de avance recomendado

1. Completar al 100% el **Módulo 2** siguiendo `specs/modulos/modulo-02-cursos/tasks.md` (Subtareas `4.1` → `6.3`).
2. Repetir secuencialmente con los Módulos 3, 4 y 5 conforme se incorporen sus tarjetas del tablero.
