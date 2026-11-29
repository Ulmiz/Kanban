# Instrucciones para Gemini — Protocolo SDD (SGAP)

Este proyecto sigue **Specification-Driven Development (SDD)** sobre un stack minimalista: **PHP 8 puro + PDO + MySQL/MariaDB + HTML5/CSS3**, sin frameworks, sin Composer y sin Node.js.

## Protocolo obligatorio antes de escribir código

Cuando el usuario te pida implementar una tarea o subtarea, sigue siempre estos 5 pasos en orden:

1. **Leer las reglas globales del proyecto**:
   - `specs/00-constitution.md`
   - `specs/01-architecture.md`
2. **Leer las especificaciones del módulo activo**:
   - `specs/modulos/<modulo>/spec.md` (requisitos y criterios de aceptación exactos)
   - `specs/modulos/<modulo>/plan.md` (archivos exactos, firmas de funciones y contratos)
   - `specs/modulos/<modulo>/tasks.md` (orden de subtareas y estado actual)
3. **Implementar únicamente el alcance solicitado**:
   - Respeta exactamente los nombres de archivos, funciones, tablas y columnas definidos en `plan.md`.
   - No inventes dependencias externas ni cambies la arquitectura sin actualizar primero las especificaciones.
4. **Verificar cada criterio de aceptación**:
   - Comprueba la sintaxis PHP (`php -l`), la base de datos y las pruebas indicadas en `specs/modulos/<modulo>/verification.md`.
   - Si una subtarea es de verificación (`1.6`, `3.4`), ejecuta todas las pruebas y registra los resultados reales obtenidos.
   - **Evidencia obligatoria en video (`.mp4`) y capturas (`.png`)**: siguiendo `.agents/rules/evidencia-video.md`, prueba siempre la subtarea en Chrome mediante el subagente `browser` para generar su grabación `.mp4` y capturas `.png` (incluso en tareas CLI/BD verificando el resultado en `phpMyAdmin` o `public/health.php`), guárdalas en los artefactos de la conversación y entrégalas junto con un artefacto `evidencia-subtarea-<X.Y>.md`, limpiando servidores y datos temporales al terminar.
5. **Actualizar el estado SDD**:
   - Marca `[x]` únicamente en los criterios y subtareas realmente verificados dentro de `specs/modulos/<modulo>/tasks.md`.
   - Documenta la evidencia de pruebas en `specs/modulos/<modulo>/verification.md`.

## Reglas técnicas no negociables

- **Cero dependencias externas**: PHP 8+ estándar, extensión `pdo_mysql`, HTML5 y CSS3.
- **SQL seguro**: siempre PDO con consultas preparadas y `PDO::ATTR_EMULATE_PREPARES => false`. Prohibido concatenar variables en SQL.
- **Contraseñas**: siempre `password_hash($password, PASSWORD_DEFAULT)` y `password_verify($password, $hash)`.
- **Sesiones seguras**: cookies `httponly => true`, `samesite => 'Lax'`, y `session_regenerate_id(true)` al autenticar.
- **Autorización en servidor**: la identidad y el rol se leen exclusivamente de `$_SESSION` (poblando desde MySQL al iniciar sesión). Ignora y desconfía de cualquier `rol`, `id` o `usuario_id` enviado por el navegador (`GET`/`POST`).
- **Prevención XSS**: toda salida dinámica en vistas HTML debe pasar por `e(...)` (`src/helpers/response.php`).
- **Rutas portables**: usa siempre `app_url('...')` y `redirigir('...')` para que funcione igual en XAMPP (`/Kanban/public/...`) y en `php -S localhost:8000 -t public`.
- **Idioma**: toda etiqueta, botón, error, confirmación y texto visible para el usuario debe estar en **español** y coincidir literalmente con los textos exigidos en `spec.md` (`Registrarse`, `Iniciar sesión`, `Cerrar sesión`, `Credenciales incorrectas`, `403 — Acceso denegado`).
- **Observabilidad**: registra eventos relevantes (altas, logins exitosos/fallidos, denegaciones 403, errores de BD) usando `log_event()` (`src/helpers/logger.php`), sin registrar contraseñas en texto plano.
