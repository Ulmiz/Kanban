# Catálogo de Prompts para Gemini (`prompts-gemini.md`)

Copia y pega cualquiera de estos prompts en Gemini dentro de este repositorio. Como el proyecto tiene `GEMINI.md` y la carpeta `specs/`, el agente sabrá exactamente qué archivos leer, qué construir y cómo verificarlo.

---

## 1. Prompts por Subtarea (recomendado paso a paso)

### Tarea 1 — Registro y habilitación de cuentas (`SISTEMADEG-1`)

- **Subtarea 1.1 (`SISTEMADEG-2`)**:
  > Sigue el protocolo de `GEMINI.md`. Implementa únicamente la **Subtarea 1.1** del Módulo 1 (`specs/modulos/modulo-01-autenticacion/`), verifica la conexión PDO con `public/health.php` y marca `tasks.md` si todo pasa.

- **Subtarea 1.2 (`SISTEMADEG-3`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 1.2** del Módulo 1 (`public/registro.php` GET y `views/auth/registro.php`), verifica los criterios de aceptación y actualiza `tasks.md`.

- **Subtarea 1.3 (`SISTEMADEG-4`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 1.3** (`src/auth/validaciones.php`) respetando los contratos de `plan.md`, verifica los casos de campos vacíos, espacios, correo inválido y duplicado, y actualiza `tasks.md`.

- **Subtarea 1.4 (`SISTEMADEG-5`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 1.4** (`src/auth/usuarios.php` y POST de `public/registro.php`), asegurando rol `ESTUDIANTE` forzado en servidor y `password_hash()`. Verifica y actualiza `tasks.md`.

- **Subtarea 1.5 (`SISTEMADEG-6`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 1.5** (`scripts/crear_profesor.php`), pruébalo desde consola creando un profesor y validando duplicados/campos vacíos, y actualiza `tasks.md`.

- **Subtarea 1.6 (`SISTEMADEG-7`)**:
  > Sigue `GEMINI.md`. Ejecuta la **Subtarea 1.6**: crea `tests/verificar_tarea1.php` y corre todas las pruebas de `verification.md` (TC-1.1 a TC-1.8) contra MySQL. Registra resultados reales en `verification.md`, corrige cualquier fallo y marca `tasks.md`.

---

### Tarea 2 — Inicio y cierre de sesión (`SISTEMADEG-8`)

- **Subtarea 2.1 (`SISTEMADEG-9`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 2.1** (`public/login.php` GET y `views/auth/login.php`) con enlace a registro y campos en español. Actualiza `tasks.md`.

- **Subtarea 2.2 (`SISTEMADEG-10`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 2.2** (`src/auth/autenticacion.php`) usando consulta preparada, `password_verify()` y el mensaje genérico `"Credenciales incorrectas"`. Actualiza `tasks.md`.

- **Subtarea 2.3 (`SISTEMADEG-11`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 2.3** (`src/auth/sesion.php` y su integración en `public/login.php`) con cookie HTTP-only y `session_regenerate_id(true)`. Actualiza `tasks.md`.

- **Subtarea 2.4 (`SISTEMADEG-12`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 2.4**: redirección por rol tras login, pantallas básicas `public/profesor/cursos.php` y `public/estudiante/historial.php` (con sus vistas) y actualización de `public/index.php`. Verifica con un profesor y un estudiante y actualiza `tasks.md`.

- **Subtarea 2.5 (`SISTEMADEG-13`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 2.5** (`public/logout.php` y botón/opción `"Cerrar sesión"` en ambos roles). Comprueba destrucción total de sesión y cookie con profesor y estudiante y actualiza `tasks.md`.

---

### Tarea 3 — Control de acceso por rol (`SISTEMADEG-14`)

- **Subtarea 3.1 (`SISTEMADEG-15`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 3.1** (`requerir_autenticacion()` en `src/auth/guards.php`) y aplícala al inicio de las pantallas protegidas de profesor y estudiante. Actualiza `tasks.md`.

- **Subtarea 3.2 (`SISTEMADEG-16`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 3.2** (`requerir_rol()` en `src/auth/guards.php`) respondiendo HTTP `403` con `"403 — Acceso denegado"`. Aplícala en las pantallas de ambos roles y actualiza `tasks.md`.

- **Subtarea 3.3 (`SISTEMADEG-17`)**:
  > Sigue `GEMINI.md`. Implementa únicamente la **Subtarea 3.3**: asegura que las pantallas personales usen exclusivamente el identificador y rol de `$_SESSION` ignorando parámetros manipulados en GET/POST. Verifica con dos estudiantes distintos y actualiza `tasks.md`.

- **Subtarea 3.4 (`SISTEMADEG-18`)**:
  > Sigue `GEMINI.md`. Ejecuta la **Subtarea 3.4**: crea `tests/verificar_tarea3.php`, ejecuta toda la matriz TC-3.1 a TC-3.12 de `verification.md` (visitante, profesor, 2 estudiantes, URLs directas, solicitudes modificadas, integridad de BD), documenta resultados reales y marca `tasks.md`.

---

## 2. Prompts por Tarea Completa o Módulo Completo

- **Construir una tarea completa**:
  > Sigue `GEMINI.md`. Implementa la **Tarea 1** completa del Módulo 1 (Subtareas 1.1 a 1.6 en orden), ejecutando todas las verificaciones reales contra PHP y MySQL y actualizando `tasks.md` y `verification.md` al terminar.

  *(Puedes sustituir `Tarea 1` por `Tarea 2` o `Tarea 3`.)*

- **Construir todo el Módulo 1 de principio a fin**:
  > Sigue `GEMINI.md`. Toma `specs/modulos/modulo-01-autenticacion/` e implementa el Módulo 1 completo respetando el orden de `tasks.md` (Tareas 1, 2 y 3). No des ninguna subtarea por terminada sin verificarla y documentar la evidencia en `verification.md`.

---

## 3. Prompt para crear nuevas specs desde otro Excel/CSV (Módulos 2–5)

> Lee `specs/00-constitution.md`, `specs/01-architecture.md` y `specs/modulos/modulo-02-cursos/spec.md`. Con base en las siguientes tareas y subtareas de mi Excel/Kanban, genera `spec.md` completo, `plan.md`, `tasks.md` y `verification.md` dentro de `specs/modulos/modulo-02-cursos/` manteniendo las mismas convenciones de trazabilidad `SISTEMADEG-*`, sin escribir código todavía:
> [Pega aquí las filas de tu Excel/CSV]
