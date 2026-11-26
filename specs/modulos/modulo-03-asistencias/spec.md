# Borrador SDD — Módulo 3: Registro de Asistencias (`modulo-03-asistencias`)

> **Estado**: Borrador de requisitos validado en la junta de aclaración con el cliente. Pendiente de recibir tareas/subtareas del Excel para generar `plan.md`, `tasks.md` y `verification.md`.

## Alcance funcional esperado

1. **Asistencia mediante Código QR**:
   - Desde una sesión de clase abierta, el profesor genera un código QR único.
   - El código QR tiene una **vigencia de 15 minutos por defecto**, con opción para que el profesor pueda **renovarlo** si es necesario.
   - Al escanear el QR, el estudiante (autenticado) es validado en servidor verificando:
     1. Sesión iniciada con rol `ESTUDIANTE`.
     2. Inscripción activa en el curso de la sesión.
     3. Sesión de clase en estado `ABIERTA` y código QR vigente (no expirado).
   - Si todo es válido, su asistencia queda registrada automáticamente como `PRESENTE`.
2. **Lista manual y correcciones**:
   - El profesor puede ver la lista de estudiantes inscritos en la sesión y marcar manualmente `PRESENTE` o `AUSENTE`.
   - El profesor puede corregir registros previos hechos por QR o manualmente.
3. **Cierre de sesión**:
   - Al cerrar una sesión de clase, todos los estudiantes inscritos que no tengan registro previo en esa sesión quedan marcados automáticamente como `AUSENTE`.
