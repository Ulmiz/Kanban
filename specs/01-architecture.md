# Arquitectura del Proyecto SGAP (`01-architecture.md`)

## 1. Diagrama general

```text
+-----------------------+       HTTP (GET / POST)       +------------------------------+
|  Navegador / Cliente  | ----------------------------> |  public/*.php                |
|  (Estudiante/Profesor)| <---------------------------- |  (Controladores de entrada)  |
+-----------------------+       HTML5 + CSS3            +--------------+---------------+
                                                                       |
                                        +------------------------------+------------------------------+
                                        |                              |                              |
                                        v                              v                              v
                           +------------+-----------+     +------------+-----------+     +------------+-----------+
                           | src/auth/guards.php    |     | src/auth/*.php         |     | views/**/*.php         |
                           | (Sesión + Rol + 403)   |     | (Validación, Login,    |     | (HTML5 escapado con    |
                           +------------+-----------+     |  Usuarios, Sesión)     |     |  e() + layout común)   |
                                                          +------------+-----------+     +------------------------+
                                                                       |
                                                                       v
+-----------------------+       CLI (php scripts/...)     +------------+-----------+     +------------------------+
|  Administrador / CLI  | ------------------------------> | src/db/conexion.php    | --> | MySQL / MariaDB        |
+-----------------------+                                 | (PDO preparado)        |     | Base: sgap_db          |
                                                          +------------+-----------+     +------------------------+
                                                                       |
                                                                       v
                                                          +------------+-----------+
                                                          | storage/logs/app.log   |
                                                          | (Observabilidad)       |
                                                          +------------------------+
```

---

## 2. Estructura de carpetas y archivos

```text
Kanban/
├── GEMINI.md                     # Protocolo SDD para Gemini
├── AGENTS.md                     # Protocolo para otros agentes
├── README.md                     # Guía de instalación y uso en 5 pasos
├── .gitignore
├── config/
│   ├── config.example.php        # Plantilla versionada (sin secretos reales)
│   └── config.local.php          # Configuración local ignorada por git
├── database/
│   └── schema.sql                # DDL idempotente de tablas (Módulo 1+)
├── public/                       # DocumentRoot o carpeta expuesta en Apache
│   ├── index.php                 # Punto de entrada raíz
│   ├── health.php                # Diagnóstico rápido del entorno
│   ├── registro.php              # (Subtarea 1.2 / 1.4) Registro público de estudiantes
│   ├── login.php                 # (Subtarea 2.1 - 2.4) Inicio de sesión y redirección
│   ├── logout.php                # (Subtarea 2.5) Cierre de sesión
│   ├── assets/
│   │   └── css/
│   │       └── styles.css        # Hoja de estilos única minimalista
│   ├── profesor/
│   │   └── cursos.php            # (Subtarea 2.4 / 3.x) Panel básico de profesor
│   └── estudiante/
│       └── historial.php         # (Subtarea 2.4 / 3.x) Historial básico de estudiante
├── scripts/
│   └── crear_profesor.php        # (Subtarea 1.5) Script CLI para habilitar profesores
├── src/
│   ├── helpers/
│   │   ├── config.php            # Carga de config.local.php / config.example.php
│   │   ├── logger.php            # Escritura estructurada en storage/logs/app.log
│   │   └── response.php          # e(), app_url(), redirigir(), mostrar_error_403(), flash
│   ├── db/
│   │   └── conexion.php          # (Subtarea 1.1) obtener_conexion(): PDO
│   └── auth/
│       ├── validaciones.php      # (Subtarea 1.3) Validación de registro
│       ├── usuarios.php          # (Subtarea 1.4) Creación de cuentas con password_hash()
│       ├── autenticacion.php     # (Subtarea 2.2) Verificación de credenciales
│       ├── sesion.php            # (Subtarea 2.3 / 2.5) Ciclo de vida de sesión HTTP-only
│       └── guards.php            # (Subtarea 3.1 / 3.2) requerir_autenticacion / requerir_rol
├── views/
│   ├── layouts/
│   │   ├── header.php            # Cabecera HTML5 + barra superior con "Cerrar sesión"
│   │   └── footer.php            # Pie HTML5
│   ├── auth/
│   │   ├── registro.php          # Vista del formulario de registro
│   │   └── login.php             # Vista del formulario de login
│   ├── profesor/
│   │   └── cursos.php            # Vista inicial del panel de cursos
│   └── estudiante/
│       └── historial.php         # Vista inicial del historial del estudiante
├── storage/
│   └── logs/
│       └── app.log               # Log de aplicación (ignorado por git)
├── tests/
│   ├── verificar_tarea1.php      # (Subtarea 1.6) Pruebas CLI/HTTP Tarea 1
│   └── verificar_tarea3.php      # (Subtarea 3.4) Pruebas de control de acceso Tarea 3
└── specs/
    ├── 00-constitution.md
    ├── 01-architecture.md
    ├── 02-roadmap-modulos.md
    ├── prompts-gemini.md
    └── modulos/
        ├── modulo-01-autenticacion/
        │   ├── spec.md
        │   ├── plan.md
        │   ├── tasks.md
        │   └── verification.md
        ├── modulo-02-cursos/spec.md
        ├── modulo-03-asistencias/spec.md
        ├── modulo-04-participacion/spec.md
        └── modulo-05-reportes/spec.md
```

---

## 3. Convenciones de nombres y datos

- **Archivos y funciones PHP**: `snake_case` en español (ejemplo: `obtener_conexion()`, `validar_registro()`, `requerir_rol()`).
- **Tablas y columnas SQL**: `snake_case` en español (`usuarios`, `id`, `nombre`, `correo`, `password_hash`, `rol`, `creado_en`).
- **Roles del sistema** (valores exactos en BD y sesión):
  - `'PROFESOR'`
  - `'ESTUDIANTE'`

---

## 4. Modelo de datos

### 4.1 Tabla activa en Módulo 1 (`usuarios`)

| Columna | Tipo MySQL | Restricciones | Descripción |
| --- | --- | --- | --- |
| `id` | `INT UNSIGNED` | `AUTO_INCREMENT PRIMARY KEY` | Identificador único del usuario |
| `nombre` | `VARCHAR(120)` | `NOT NULL` | Nombre completo del usuario |
| `correo` | `VARCHAR(190)` | `NOT NULL UNIQUE` | Correo electrónico único (normalizado a minúsculas) |
| `password_hash` | `VARCHAR(255)` | `NOT NULL` | Hash generado con `password_hash()` |
| `rol` | `ENUM('PROFESOR','ESTUDIANTE')` | `NOT NULL` | Rol asignado por el servidor o script CLI |
| `creado_en` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Fecha y hora de creación |

### 4.2 Proyección de tablas para Módulos 2–5 (solo referencia futura)

Para evitar refactorizaciones destructivas al avanzar de módulo, las futuras tablas se enlazarán por clave foránea a `usuarios.id`:

- `cursos` (`id`, `profesor_id -> usuarios.id`, `nombre`, `descripcion`, `codigo_inscripcion UNIQUE`, `archivado`, `creado_en`)
- `inscripciones` (`id`, `curso_id -> cursos.id`, `estudiante_id -> usuarios.id`, `inscrito_en`, `UNIQUE(curso_id, estudiante_id)`)
- `sesiones_clase` (`id`, `curso_id -> cursos.id`, `titulo`, `estado ENUM('ABIERTA','CERRADA')`, `qr_token`, `qr_expira_en`, `abierta_en`, `cerrada_en`)
- `asistencias` (`id`, `sesion_id -> sesiones_clase.id`, `estudiante_id -> usuarios.id`, `estado ENUM('PRESENTE','AUSENTE')`, `origen ENUM('QR','MANUAL','CIERRE_AUTO')`, `registrado_en`, `UNIQUE(sesion_id, estudiante_id)`)
- `participaciones` (`id`, `sesion_id -> sesiones_clase.id`, `estudiante_id -> usuarios.id`, `registrado_por -> usuarios.id`, `creado_en`)

---

## 5. Convenciones transversales de runtime

1. **Rutas portables (`app_url`)**:
   - `app_base_url()` detecta automáticamente el prefijo web comparando `realpath(__DIR__ . '/../../public')` contra `$_SERVER['DOCUMENT_ROOT']` (con override opcional mediante `app.base_url` en `config.local.php`).
   - Esto garantiza que todos los enlaces (`login.php`, `registro.php`, `profesor/cursos.php`, `estudiante/historial.php`, `assets/css/styles.css`) funcionen tanto en `http://localhost/Kanban/public/` como en `http://localhost:8000/`.
2. **Mensajes flash**:
   - `set_flash('exito' | 'error' | 'info', $mensaje)` y `get_flash()` permiten mostrar confirmaciones tras redirección (Post-Redirect-Get).
3. **Manejo de acceso denegado**:
   - `mostrar_error_403()` envía código HTTP `403`, renderiza el layout estándar con el encabezado `403 — Acceso denegado` y termina la ejecución inmediatamente.
4. **Logs**:
   - `log_event($nivel, $mensaje, $contexto)` escribe una línea por evento en `storage/logs/app.log` con timestamp ISO local, nivel y JSON sin caracteres escapados innecesariamente.
