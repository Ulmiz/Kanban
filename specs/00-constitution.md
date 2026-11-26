# Constitución del Proyecto SGAP (`00-constitution.md`)

Este documento define los principios arquitectónicos, técnicos, de seguridad y de calidad que rigen todo el **Sistema de Gestión de Asistencias y Participación en Clases (SGAP)**. Ninguna implementación puede violar estas reglas.

---

## 1. Principios de Simplicidad y Mantenibilidad

1. **Cero fricción de instalación**: el sistema debe funcionar únicamente con **PHP 8.0+**, **MySQL 8 / MariaDB 10.4+** y un servidor web estándar (Apache de XAMPP/Laragon o `php -S`).
2. **Sin dependencias externas obligatorias**: prohibido exigir Composer, Node.js, npm, Vite, Webpack, Docker o frameworks PHP/JS para levantar el proyecto base.
3. **Código claro y directo**: funciones pequeñas, nombres descriptivos en español (`snake_case`), tipado estricto (`declare(strict_types=1);`) y comentarios breves solo cuando expliquen el *porqué* de una decisión.
4. **Separación de responsabilidades**:
   - `public/`: únicamente puntos de entrada HTTP y activos estáticos (`assets/`). Nunca contiene credenciales ni lógica compleja de negocio o SQL directo.
   - `src/`: lógica de negocio, conexión PDO, validaciones, manejo de sesión y guards.
   - `views/`: plantillas HTML5 con PHP mínimo para imprimir variables escapadas.
   - `scripts/`: scripts ejecutables únicamente por consola (CLI).
   - `database/`: scripts SQL reproducibles.

---

## 2. Reglas de Seguridad Obligatorias

1. **Acceso a datos con PDO preparado**:
   - `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`
   - `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`
   - `PDO::ATTR_EMULATE_PREPARES => false`
   - Prohibido interpolar o concatenar entradas de usuario dentro de consultas SQL.
2. **Protección de contraseñas**:
   - Almacenar exclusivamente con `password_hash($password, PASSWORD_DEFAULT)`.
   - Verificar exclusivamente con `password_verify($password, $hash)`.
   - Nunca guardar, imprimir ni registrar en logs contraseñas en texto plano.
3. **Gestión de sesiones**:
   - Configurar cookie de sesión con `httponly => true`, `samesite => 'Lax'` y `use_only_cookies => 1`.
   - Llamar a `session_regenerate_id(true)` inmediatamente después de una autenticación exitosa.
   - Al cerrar sesión: limpiar `$_SESSION`, expirar la cookie de sesión en el cliente y ejecutar `session_destroy()`.
4. **Autorización e identidad 100% en el servidor**:
   - Toda página o acción protegida verifica primero sesión activa (`requerir_autenticacion()`) y luego rol (`requerir_rol(...)`).
   - El `id` del usuario y su `rol` se obtienen de `$_SESSION` (asignados desde MySQL al iniciar sesión).
   - Cualquier parámetro de identidad o rol enviado por el cliente (`POST`, `GET`, cookies manipuladas) se ignora o rechaza en operaciones de negocio y registro público.
   - Si un usuario autenticado intenta acceder a una ruta exclusiva de otro rol, responder exactamente con código HTTP `403` y mensaje visible `403 — Acceso denegado`, deteniendo la ejecución (`exit`).
5. **Prevención XSS**:
   - Toda cadena proveniente de usuario o base de datos que se imprima en HTML debe pasar por `e($valor)`.
6. **Nota sobre pruebas de manipulación directa en el MVP (Módulo 1)**:
   - Para que las verificaciones de las Subtareas `1.6` y `3.4` puedan probar directamente que el servidor ignora la manipulación de campos como `rol=PROFESOR` o `usuario_id=99` vía `curl` o herramientas de desarrollador, los formularios del MVP no bloquean solicitudes con tokens CSRF en la primera iteración. El endurecimiento CSRF se documenta como mejora posterior una vez aprobadas las pruebas de aceptación del Módulo 1.

---

## 3. Observabilidad y Manejo de Errores

1. Toda falla técnica (error de conexión PDO, error inesperado, acceso denegado 403, fallo de script CLI) y evento relevante de autenticación (alta de estudiante, alta de profesor, login exitoso/fallido, cierre de sesión) debe registrarse mediante `log_event()` en `storage/logs/app.log`.
2. Las pantallas de usuario nunca deben exponer trazas de pila (`stack traces`), contraseñas, consultas SQL ni credenciales de base de datos.
3. El endpoint `public/health.php` debe permanecer disponible para diagnosticar rápidamente el estado de PHP, `pdo_mysql`, configuración, logs y conexión a MySQL.

---

## 4. Idioma y Experiencia de Usuario

1. Todo el texto visible (etiquetas, botones, títulos, errores, confirmaciones y mensajes CLI) debe estar en **español**.
2. Los textos exigidos explícitamente en los criterios de aceptación deben respetarse de forma literal:
   - Botón de registro: `Registrarse`
   - Botón de acceso: `Iniciar sesión`
   - Opción de salida: `Cerrar sesión`
   - Error de acceso inválido: `Credenciales incorrectas`
   - Respuesta sin permisos: `403 — Acceso denegado`

---

## 5. Trazabilidad SDD

1. Cada cambio en código debe corresponder a una tarea o subtarea documentada en `specs/modulos/<modulo>/tasks.md` y vinculada a su identificador (`SISTEMADEG-*`).
2. Ninguna tarea se da por terminada sin comprobar todos sus criterios de aceptación y dejar evidencia en `verification.md`.
