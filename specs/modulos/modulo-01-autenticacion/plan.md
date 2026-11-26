# Plan Técnico — Módulo 1: Autenticación (`modulo-01-autenticacion`)

Este plan traduce cada subtarea de `spec.md` a archivos, funciones y contratos exactos en PHP 8 puro + PDO + MySQL.

---

## Mapa Subtarea → Archivos y Contratos

| Subtarea | ID | Archivos a crear / modificar | Contratos principales |
| --- | --- | --- | --- |
| **1.1** | `SISTEMADEG-2` | `database/schema.sql`, `src/db/conexion.php` | Tabla `usuarios`, función `obtener_conexion(): PDO` |
| **1.2** | `SISTEMADEG-3` | `public/registro.php` (GET), `views/auth/registro.php` | Formulario HTML5 con `nombre`, `correo`, `password` y botón `Registrarse` |
| **1.3** | `SISTEMADEG-4` | `src/auth/validaciones.php` | `validar_registro(array $input, PDO $pdo): array` |
| **1.4** | `SISTEMADEG-5` | `src/auth/usuarios.php`, `public/registro.php` (POST) | `crear_usuario(PDO $pdo, string $nombre, string $correo, string $password, string $rol): int` |
| **1.5** | `SISTEMADEG-6` | `scripts/crear_profesor.php` | Script CLI que valida, hashea y guarda con rol `'PROFESOR'` |
| **1.6** | `SISTEMADEG-7` | `tests/verificar_tarea1.php`, `verification.md` | Verificación automatizada + evidencia SQL/HTTP |
| **2.1** | `SISTEMADEG-9` | `public/login.php` (GET), `views/auth/login.php` | Formulario con `correo`, `password`, botón `Iniciar sesión` y enlace a `registro.php` |
| **2.2** | `SISTEMADEG-10` | `src/auth/autenticacion.php` | `autenticar_usuario(PDO $pdo, string $correo, string $password): ?array` |
| **2.3** | `SISTEMADEG-11` | `src/auth/sesion.php`, `public/login.php` (POST) | `iniciar_sesion_segura()`, `establecer_sesion_usuario()`, `usuario_actual()` |
| **2.4** | `SISTEMADEG-12` | `public/login.php`, `public/index.php`, `public/profesor/cursos.php`, `public/estudiante/historial.php`, `views/profesor/cursos.php`, `views/estudiante/historial.php` | Redirección por rol verificado y pantallas básicas identificables |
| **2.5** | `SISTEMADEG-13` | `public/logout.php`, `views/layouts/header.php` | `cerrar_sesion_completa()`, opción `Cerrar sesión` en ambos roles |
| **3.1** | `SISTEMADEG-15` | `src/auth/guards.php`, `public/profesor/cursos.php`, `public/estudiante/historial.php` | `requerir_autenticacion(): array` |
| **3.2** | `SISTEMADEG-16` | `src/auth/guards.php`, `public/profesor/cursos.php`, `public/estudiante/historial.php` | `requerir_rol(string $rolRequerido): array` → HTTP 403 |
| **3.3** | `SISTEMADEG-17` | `public/profesor/cursos.php`, `public/estudiante/historial.php`, `src/auth/usuarios.php` | Consulta por `usuario_actual()['id']`, ignorando parámetros manipulados |
| **3.4** | `SISTEMADEG-18` | `tests/verificar_tarea3.php`, `verification.md` | Matriz completa visitante / profesor / 2 estudiantes |

---

## Diseño Detallado por Subtarea

### Subtarea 1.1 (`SISTEMADEG-2`) — Base de datos y conexión PDO
1. `database/schema.sql`:
   - `CREATE DATABASE IF NOT EXISTS sgap_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
   - `USE sgap_db;`
   - Tabla `usuarios`:
     ```sql
     CREATE TABLE IF NOT EXISTS usuarios (
         id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
         nombre VARCHAR(120) NOT NULL,
         correo VARCHAR(190) NOT NULL,
         password_hash VARCHAR(255) NOT NULL,
         rol ENUM('PROFESOR', 'ESTUDIANTE') NOT NULL,
         creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
         CONSTRAINT uq_usuarios_correo UNIQUE (correo)
     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
     ```
2. `src/db/conexion.php`:
   - Carga `src/helpers/config.php` y `src/helpers/logger.php`.
   - Define `obtener_conexion(): PDO` (instancia cacheada con variable estática dentro de la petición).
   - DSN: `mysql:host={$host};port={$port};dbname={$name};charset={$charset}`.
   - Opciones PDO: `ERRMODE_EXCEPTION`, `DEFAULT_FETCH_MODE => FETCH_ASSOC`, `EMULATE_PREPARES => false`.
   - En caso de `PDOException`, registra con `log_event('ERROR', ...)` (sin contraseña) y relanza o muestra mensaje controlado según contexto.

### Subtarea 1.2 (`SISTEMADEG-3`) — Formulario de registro de estudiantes
1. `views/auth/registro.php`:
   - Utiliza `views/layouts/header.php` y `views/layouts/footer.php`.
   - Título: `Registro de estudiante`.
   - Formulario `method="post"` hacia `app_url('registro.php')` con campos:
     - `nombre` (`type="text"`, `name="nombre"`, `required`, conserva valor con `e(...)` en reenvío fallido).
     - `correo` (`type="email"`, `name="correo"`, `required`, conserva valor con `e(...)`).
     - `password` (`type="password"`, `name="password"`, `required`, nunca se rellena).
   - Botón submit con texto exacto: `Registrarse`.
   - Enlace a `app_url('login.php')` (`¿Ya tienes cuenta? Inicia sesión`).
   - Muestra lista de errores si `$errores` no está vacío o mensaje de confirmación si `$exito` está presente.

### Subtarea 1.3 (`SISTEMADEG-4`) — Validación de registro
1. `src/auth/validaciones.php`:
   - `validar_registro(array $input, PDO $pdo): array`
   - Normaliza: `$nombre = trim((string) ($input['nombre'] ?? ''));`, `$correo = strtolower(trim((string) ($input['correo'] ?? '')));`, `$password = (string) ($input['password'] ?? '');`.
   - Reglas en español:
     - `$nombre === ''` → `'El nombre es obligatorio.'`
     - `mb_strlen($nombre) > 120` → `'El nombre no puede superar los 120 caracteres.'`
     - `$correo === ''` → `'El correo electrónico es obligatorio.'`
     - `!filter_var($correo, FILTER_VALIDATE_EMAIL)` → `'Ingresa un correo electrónico válido.'`
     - `trim($password) === ''` → `'La contraseña es obligatoria.'`
     - `mb_strlen($password) < 6` → `'La contraseña debe tener al menos 6 caracteres.'`
   - Si no hay errores de formato en `$correo`, consulta `SELECT id FROM usuarios WHERE correo = :correo LIMIT 1` con consulta preparada; si existe, agrega `'Ya existe una cuenta registrada con ese correo electrónico.'`.
   - Retorna `['errores' => $errores, 'datos' => ['nombre' => $nombre, 'correo' => $correo, 'password' => $password]]`.

### Subtarea 1.4 (`SISTEMADEG-5`) — Guardado de cuenta de estudiante
1. `src/auth/usuarios.php`:
   - `crear_usuario(PDO $pdo, string $nombre, string $correo, string $password, string $rol): int`
   - Valida internamente que `$rol` pertenezca a `['PROFESOR', 'ESTUDIANTE']` (lanzando `InvalidArgumentException` si no).
   - Calcula `$hash = password_hash($password, PASSWORD_DEFAULT);`.
   - Inserta con consulta preparada `INSERT INTO usuarios (nombre, correo, password_hash, rol) VALUES (:nombre, :correo, :password_hash, :rol)`.
   - Retorna `(int) $pdo->lastInsertId()`.
   - Incluye también helper `buscar_usuario_por_id(PDO $pdo, int $id): ?array` (para Subtarea 3.3, devolviendo `id, nombre, correo, rol, creado_en` sin `password_hash`).
2. `public/registro.php`:
   - Si ya hay sesión iniciada, puede redirigir al inicio según rol o permitir mostrar aviso.
   - En `POST`, llama a `validar_registro($_POST, $pdo)`.
   - Si `empty($resultado['errores'])`, invoca `crear_usuario($pdo, $datos['nombre'], $datos['correo'], $datos['password'], 'ESTUDIANTE')` — **siempre `'ESTUDIANTE'` fijo en servidor**, ignorando `$_POST['rol']`.
   - Registra `log_event('INFO', 'Estudiante registrado', ['usuario_id' => $id, 'correo' => $datos['correo']])`.
   - Muestra confirmación clara en español (`'Cuenta de estudiante registrada correctamente. Ya puedes iniciar sesión.'`).

### Subtarea 1.5 (`SISTEMADEG-6`) — Script CLI de habilitación de profesores
1. `scripts/crear_profesor.php`:
   - Verifica `PHP_SAPI === 'cli'`; si se ejecuta por web, responde `403` y sale inmediatamente.
   - Acepta argumentos CLI (`--nombre="..." --correo="..." --password="..."`) o modo interactivo en consola (`readline()` / `STDIN`) si faltan argumentos.
   - Reutiliza `obtener_conexion()`, `validar_registro()` y `crear_usuario(..., 'PROFESOR')`.
   - Imprime confirmación en español con `ID`, `nombre`, `correo` y rol `PROFESOR`, o lista claramente los errores de validación / duplicado y sale con código `1`.
   - Registra el alta en `storage/logs/app.log` con `log_event('INFO', ...)`.

### Subtarea 2.1 (`SISTEMADEG-9`) — Formulario de inicio de sesión
1. `public/login.php` (GET) y `views/auth/login.php`:
   - Campos `correo` (`type="email"`) y `password` (`type="password"`).
   - Botón exacto: `Iniciar sesión`.
   - Enlace a `app_url('registro.php')` (`¿Eres estudiante nuevo? Regístrate aquí`).
   - Muestra error en español y mensaje flash (por ejemplo tras cerrar sesión).

### Subtarea 2.2 (`SISTEMADEG-10`) — Validación de credenciales
1. `src/auth/autenticacion.php`:
   - `autenticar_usuario(PDO $pdo, string $correo, string $password): ?array`
   - Normaliza `$correo = strtolower(trim($correo))`.
   - Consulta preparada: `SELECT id, nombre, correo, password_hash, rol FROM usuarios WHERE correo = :correo LIMIT 1`.
   - Verifica con `password_verify($password, $fila['password_hash'])`.
   - Si coincide, retorna `['id' => (int) $fila['id'], 'nombre' => $fila['nombre'], 'correo' => $fila['correo'], 'rol' => $fila['rol']]`. Si no existe o no coincide, retorna `null`.
2. `public/login.php` (POST):
   - Si `correo` o `password` están vacíos (`trim`), muestra mensaje claro en español (`'Ingresa tu correo y contraseña.'`) sin consultar BD.
   - Si `autenticar_usuario()` devuelve `null`, registra `log_event('WARN', 'Intento de login fallido', ['correo' => $correo])` y muestra exactamente `'Credenciales incorrectas'`.

### Subtarea 2.3 (`SISTEMADEG-11`) — Sesión HTTP-only
1. `src/auth/sesion.php`:
   - `iniciar_sesion_segura(): void`: si `session_status() === PHP_SESSION_NONE`, configura `session.use_only_cookies = '1'`, `session.use_strict_mode = '1'`, `session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $esHttps])` y llama `session_start()`.
   - `establecer_sesion_usuario(array $usuario): void`: llama `iniciar_sesion_segura()`, `session_regenerate_id(true)`, y guarda en `$_SESSION`:
     - `usuario_id` (`(int) $usuario['id']`)
     - `usuario_nombre` (`(string) $usuario['nombre']`)
     - `usuario_correo` (`(string) $usuario['correo']`)
     - `usuario_rol` (`(string) $usuario['rol']`)
   - `usuario_actual(): ?array`: devuelve datos desde `$_SESSION` si existen `usuario_id` y `usuario_rol` válidos; de lo contrario `null`.
   - `esta_autenticado(): bool`.
   - `cerrar_sesion_completa(): void`.

### Subtarea 2.4 (`SISTEMADEG-12`) — Redirección según rol y pantallas base
1. Función auxiliar `redirigir_segun_rol(string $rol): never` (en `src/auth/sesion.php` o `public/login.php`):
   - `'PROFESOR'` → `redirigir('profesor/cursos.php')`
   - `'ESTUDIANTE'` → `redirigir('estudiante/historial.php')`
2. Actualizar `public/index.php` para que si el usuario ya tiene sesión válida redirija a su pantalla correspondiente, y si no, redirija a `login.php`.
3. Crear `public/profesor/cursos.php` + `views/profesor/cursos.php` (título `Panel de cursos — Profesor`, muestra nombre/correo del usuario desde BD/sesión y marcador del módulo 2).
4. Crear `public/estudiante/historial.php` + `views/estudiante/historial.php` (título `Mi historial — Estudiante`, muestra nombre/correo del usuario desde BD/sesión y marcador de asistencias/participaciones).

### Subtarea 2.5 (`SISTEMADEG-13`) — Cierre de sesión
1. `public/logout.php`:
   - Llama `iniciar_sesion_segura()`.
   - Registra `log_event('INFO', 'Cierre de sesión', ...)` si había usuario.
   - Ejecuta `cerrar_sesion_completa()`: vacía `$_SESSION = []`, borra la cookie de sesión con `setcookie(session_name(), '', time() - 42000, ...)` usando los mismos parámetros de cookie (`httponly => true`, `samesite => 'Lax'`), y llama `session_destroy()`.
   - Inicia nueva sesión breve solo si se desea flash o redirige a `login.php?cerrado=1` (más limpio porque evita recrear sesión inmediatamente tras destruirla).
2. `views/layouts/header.php` ya incluye el formulario POST con el botón `Cerrar sesión` hacia `app_url('logout.php')` cuando hay usuario autenticado.

### Subtareas 3.1, 3.2 y 3.3 (`SISTEMADEG-15`, `SISTEMADEG-16`, `SISTEMADEG-17`) — Control de acceso e identidad
1. `src/auth/guards.php`:
   - `requerir_autenticacion(): array`:
     - Llama `iniciar_sesion_segura()`.
     - Obtiene `$usuario = usuario_actual()`.
     - Si es `null`, registra `log_event('INFO', 'Acceso sin sesión redirigido a login', ['ruta' => $_SERVER['REQUEST_URI'] ?? ''])` y llama `redirigir('login.php')` (que termina con `exit`).
     - Retorna `$usuario`.
   - `requerir_rol(string $rolRequerido): array`:
     - Ejecuta `$usuario = requerir_autenticacion()`.
     - Compara `$usuario['rol'] !== $rolRequerido`.
     - Si no coincide, registra `log_event('WARN', 'Acceso denegado 403', ['usuario_id' => $usuario['id'], 'rol_actual' => $usuario['rol'], 'rol_requerido' => $rolRequerido])` y llama `mostrar_error_403()` (HTTP 403 + texto `403 — Acceso denegado` + `exit`).
     - Retorna `$usuario`.
2. `public/profesor/cursos.php`: ejecuta `$usuario = requerir_rol('PROFESOR');` antes de cualquier salida y consulta al usuario con `buscar_usuario_por_id($pdo, $usuario['id'])`.
3. `public/estudiante/historial.php`: ejecuta `$usuario = requerir_rol('ESTUDIANTE');` antes de cualquier salida y consulta al usuario exclusivamente con `buscar_usuario_por_id($pdo, $usuario['id'])`, ignorando cualquier `$_GET['id']`, `$_GET['usuario_id']`, `$_POST['usuario_id']` o `$_REQUEST['rol']`.

### Subtarea 3.4 (`SISTEMADEG-18`) — Verificación integral del módulo
1. `tests/verificar_tarea3.php`: script reproducible que valida redirecciones sin sesión, 403 de estudiante hacia profesor (y viceversa), aislamiento de identidad entre dos estudiantes distintos e inmutabilidad en BD.
2. Documentación completa de resultados reales en `specs/modulos/modulo-01-autenticacion/verification.md`.
