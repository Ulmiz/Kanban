# Borrador SDD — Módulo 2: Gestión de Cursos (`modulo-02-cursos`)

> **Estado**: Borrador de requisitos validado en la junta de aclaración con el cliente. Pendiente de recibir tareas/subtareas del Excel para generar `plan.md`, `tasks.md` y `verification.md`.

## Alcance funcional esperado

1. **Administración por el Profesor**:
   - Crear cursos indicando **nombre** y **descripción**.
   - Generación automática de un **código de inscripción** único para compartir con los estudiantes.
   - Consultar sus propios cursos y revisar la lista de estudiantes inscritos en cada uno.
   - Editar la información del curso y **archivar** cursos cuando ya no estén activos.
   - Crear **sesiones de clase** dentro de cada curso y cerrarlas al finalizar la clase.
2. **Inscripción por el Estudiante**:
   - Ingresar un código de inscripción para unirse al curso correspondiente.
   - Evitar inscripciones duplicadas al mismo curso o a cursos archivados.
3. **Reglas de acceso**:
   - Solo un `PROFESOR` propietario del curso puede editarlo, archivarlo, ver su lista completa o abrir/cerrar sus sesiones.
   - Solo un `ESTUDIANTE` puede inscribirse mediante código.
