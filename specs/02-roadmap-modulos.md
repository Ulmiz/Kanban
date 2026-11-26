# Hoja de Ruta de Módulos — SGAP (`02-roadmap-modulos.md`)

Alineado con el documento de requerimientos, el backlog del proyecto (`SISTEMADEG`) y la junta de aclaración con el cliente (**María Rebeca Rosalía Xool May** y equipo **Jahdiel Adrián Tzec Navarrete / Eduardo David García Medina**, 25 de noviembre de 2026).

| # | Módulo | Estado SDD | Alcance principal |
| --- | --- | --- | --- |
| **1** | **Autenticación** | **Completo (listo para construir)** | Tareas `1`, `2` y `3` (`SISTEMADEG-1` a `SISTEMADEG-18`): registro de estudiantes, script CLI para profesores, inicio/cierre de sesión, redirección por rol y control de acceso `403`. |
| **2** | **Gestión de cursos** | Borrador (`spec.md`) | Crear cursos (nombre y descripción), código de inscripción único, ver inscritos, editar y archivar cursos, unión del estudiante por código, abrir y cerrar sesiones de clase. |
| **3** | **Registro de asistencia** | Borrador (`spec.md`) | Código QR con vigencia de 15 minutos y renovación manual; validación de sesión activa + inscripción + vigencia; lista manual presente/ausente y corrección; cierre automático de ausentes al cerrar sesión. |
| **4** | **Participación** | Borrador (`spec.md`) | Botón rápido `+1` por estudiante durante una sesión abierta y opción para deshacer el último punto agregado por error. |
| **5** | **Reportes y dashboard** | Borrador (`spec.md`) | Dashboard por curso (promedio de asistencia, total de participaciones, sesiones cerradas), tabla individual por estudiante, gráfico por sesión, filtro por fechas, exportación CSV e historial/estadísticas propias del estudiante. |

## Flujo de avance recomendado

1. Completar al 100% el **Módulo 1** siguiendo `specs/modulos/modulo-01-autenticacion/tasks.md` (Subtareas `1.1` → `1.6`, `2.1` → `2.5`, `3.1` → `3.4`).
2. Cuando se agreguen las tareas del **Módulo 2** desde el Excel/Kanban, generar su `plan.md`, `tasks.md` y `verification.md` en `specs/modulos/modulo-02-cursos/` usando el prompt correspondiente de `specs/prompts-gemini.md`.
3. Repetir secuencialmente con los Módulos 3, 4 y 5.
