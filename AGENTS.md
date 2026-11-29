
# Guía para Agentes de Desarrollo (SGAP)

Este archivo complementa a `GEMINI.md` para cualquier agente o asistente de programación que colabore en el proyecto **SGAP**.

## Flujo de trabajo obligatorio (SDD)

1. Lee `GEMINI.md` completo.
2. Consulta `specs/00-constitution.md` y `specs/01-architecture.md` antes de crear o editar archivos.
3. Trabaja exclusivamente sobre el módulo y subtarea indicada leyendo:
   - `specs/modulos/<modulo>/spec.md`
   - `specs/modulos/<modulo>/plan.md`
   - `specs/modulos/<modulo>/tasks.md`
   - `specs/modulos/<modulo>/verification.md`
4. Reutiliza los helpers ya existentes en `src/helpers/` (`config.php`, `logger.php`, `response.php`) y las vistas base en `views/layouts/` (`header.php`, `footer.php`).
5. No agregues frameworks, Composer, npm ni pasos de build. Mantén el proyecto simple, legible y listo para ejecutarse con XAMPP o `php -S`.
6. Al finalizar una subtarea verificada, genera siempre la evidencia visual en video (`.mp4`) y capturas (`.png`) conforme a `.agents/rules/evidencia-video.md`, marca los checkboxes en `tasks.md` y registra los resultados en `verification.md`.
