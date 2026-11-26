# SGAP — Sistema de Gestión de Asistencias y Participación en Clases

Aplicación web sencilla para que los profesores registren asistencia (mediante código QR o lista manual) y participaciones en clase, con reportes automáticos y consulta de historial para estudiantes.

El proyecto está organizado con **Specification-Driven Development (SDD)** y construido sobre un stack mínimo de cero fricción (**PHP 8 puro + PDO + MySQL/MariaDB + HTML5/CSS3**): sin frameworks pesados, sin Composer, sin Node.js y sin pasos de compilación.

---

## Módulos del sistema

1. **Módulo 1 — Autenticación (`SISTEMADEG-1` a `SISTEMADEG-18`)**: Registro de estudiantes, habilitación controlada de profesores por consola, inicio/cierre de sesión y control de acceso por rol. *(Especificación SDD completa y lista para construir).*
2. **Módulo 2 — Gestión de cursos**: Creación de cursos con código de inscripción, listado de inscritos, edición/archivado y sesiones de clase. *(Borrador SDD).*
3. **Módulo 3 — Registro de asistencia**: Código QR con vigencia de 15 minutos y lista manual; cierre automático de ausentes. *(Borrador SDD).*
4. **Módulo 4 — Participación**: Registro rápido (`+1`) en sesión abierta y opción de deshacer. *(Borrador SDD).*
5. **Módulo 5 — Reportes y dashboard**: Métricas por curso, tabla individual, gráfico por sesión, filtro por fechas, exportación CSV e historial del estudiante. *(Borrador SDD).*

---

## Requisitos mínimos para desarrolladores

Solo necesitas **una** de estas opciones (nada de npm, Composer ni Docker obligatorio):

- **XAMPP** (Windows/macOS/Linux) con Apache, PHP 8.x y MySQL/MariaDB, **o**
- **Laragon** con PHP 8.x y MySQL/MariaDB, **o**
- **PHP 8.x CLI + MySQL/MariaDB** instalados localmente.

---

## Instalación en 5 pasos

1. **Clonar o copiar el repositorio**
   - Si usas XAMPP, puedes colocar la carpeta dentro de `htdocs/` (por ejemplo `C:\xampp\htdocs\Kanban`) o apuntar un VirtualHost a `public/`.
2. **Crear tu configuración local**
   - Copia `config/config.example.php` a `config/config.local.php`.
   - Ajusta `host`, `port`, `name` (`sgap_db`), `user` y `pass` de tu MySQL local.
3. **Levantar el servidor**
   - En XAMPP: inicia **Apache** y **MySQL** desde el panel de control y abre `http://localhost/Kanban/public/` (ajusta el nombre de carpeta si es distinto).
   - O con el servidor integrado de PHP desde la raíz del proyecto:
     ```bash
     php -S localhost:8000 -t public
     ```
     y abre `http://localhost:8000/`.
4. **Verificar el entorno**
   - Abre `public/health.php` en tu navegador (por ejemplo `http://localhost:8000/health.php`).
   - Confirmará versión de PHP, extensión `pdo_mysql`, configuración local y permisos de escritura en `storage/logs/`.
5. **Construir con SDD y Gemini**
   - Abre `specs/prompts-gemini.md`, copia el prompt de la subtarea que toca (empezando por la `1.1`) y pídele a tu agente que la implemente y verifique.

---

## Mapa de carpetas

| Carpeta / Archivo | Propósito |
| --- | --- |
| `GEMINI.md` / `AGENTS.md` | Reglas y protocolo SDD que siguen los agentes de IA automáticamente. |
| `specs/` | Constitución, arquitectura, roadmap, prompts y especificaciones SDD por módulo. |
| `config/` | Plantilla de configuración (`config.example.php`) y credenciales locales (`config.local.php`). |
| `database/` | Scripts SQL de creación de base de datos y tablas (`schema.sql`). |
| `public/` | Única carpeta expuesta vía web: puntos de entrada `.php`, `health.php` y `assets/css/`. |
| `src/` | Lógica del sistema en PHP puro (`helpers/`, `db/`, `auth/`). |
| `views/` | Plantillas HTML5/PHP limpias (`layouts/`, `auth/`, `profesor/`, `estudiante/`). |
| `scripts/` | Utilidades de consola (como habilitar cuentas de profesor). |
| `storage/logs/` | Archivo `app.log` con eventos y errores legibles para observar el sistema. |
| `tests/` | Scripts simples de verificación automatizada y pruebas de criterios de aceptación. |

---

## Cómo observar y depurar problemas

- **Estado rápido del sistema**: visita `public/health.php` para revisar PHP, `pdo_mysql`, logs y conexión a MySQL/tabla `usuarios`.
- **Logs en tiempo real**: revisa `storage/logs/app.log`. Todas las operaciones importantes y errores de base de datos o acceso se registran ahí con fecha, nivel (`INFO`, `WARN`, `ERROR`) y contexto JSON.
- **Errores en desarrollo**: mientras `app.debug` sea `true` en `config/config.local.php`, `health.php` muestra el detalle técnico de errores de conexión.

---

## Cómo trabajar con SDD (Specification-Driven Development)

1. Toda funcionalidad nace primero en `specs/modulos/<modulo>/spec.md`, `plan.md` y `tasks.md`.
2. Ningún desarrollador ni agente implementa código sin leer la constitución (`specs/00-constitution.md`), arquitectura (`specs/01-architecture.md`) y el plan del módulo.
3. Se avanza **subtarea por subtarea** en el orden definido en `tasks.md`, verificando cada criterio de aceptación en `verification.md` y marcando `[x]` al completar.
