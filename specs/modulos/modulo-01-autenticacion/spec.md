# Especificación SDD — Módulo 1: Autenticación (`modulo-01-autenticacion`)

- **Proyecto**: Sistema de Gestión de Asistencias y Participación en Clases (`SGAP`)
- **Identificador del Proyecto**: `SISTEMADEG`
- **Tareas cubiertas**: `SISTEMADEG-1` (Tarea 1), `SISTEMADEG-8` (Tarea 2), `SISTEMADEG-14` (Tarea 3) y sus 15 subtareas (`SISTEMADEG-2` a `SISTEMADEG-7`, `SISTEMADEG-9` a `SISTEMADEG-13`, `SISTEMADEG-15` a `SISTEMADEG-18`).

---

## 1. Propósito

Permitir el registro público de estudiantes, la habilitación controlada de cuentas de profesor por consola, el inicio y cierre de sesión seguros con conservación de identidad y el control de acceso por rol en las páginas protegidas del sistema.

## 2. Actores

| Actor | Descripción | Capacidad de alta | Destino tras iniciar sesión |
| --- | --- | --- | --- |
| **Visitante** | Persona sin sesión iniciada. | Puede registrarse como `ESTUDIANTE` o iniciar sesión. | — |
| **ESTUDIANTE** | Alumno registrado en la plataforma. | Registro público (`public/registro.php`). | Historial del estudiante (`public/estudiante/historial.php`). |
| **PROFESOR** | Docente autorizado. | Exclusivamente mediante script CLI controlado (`scripts/crear_profesor.php`). | Panel de cursos (`public/profesor/cursos.php`). |

## 3. Alcance y fuera de alcance

- **En alcance**: base de datos `usuarios`, conexión PDO, formulario y lógica de registro de estudiantes, script CLI para profesores, inicio/cierre de sesión con cookie HTTP-only, redirección por rol, pantallas básicas identificables de profesor y estudiante, guards de autenticación/rol (`403 — Acceso denegado`) y pruebas de verificación.
- **Fuera de alcance en este módulo**: creación/edición de cursos, códigos de inscripción, sesiones QR, asistencias, participaciones, reportes CSV y recuperación de contraseña por correo.

---

## 4. Requisitos Funcionales y Criterios de Aceptación

### Tarea 1 (`SISTEMADEG-1`) — Registrar estudiantes y habilitar profesores

Permitir el registro de estudiantes con nombre, correo y contraseña, y habilitar cuentas de profesor mediante un script controlado.

**Criterios de aceptación de Tarea 1:**
- Un estudiante puede registrarse con datos válidos y un correo disponible.
- Los datos quedan guardados con el rol `ESTUDIANTE`.
- Los campos obligatorios vacíos, el correo inválido o duplicado impiden el registro y muestran un mensaje claro.
- El registro público impide crear cuentas de profesor, incluso al modificar los datos enviados.
- El script permite crear una cuenta con rol `PROFESOR`.
- Las contraseñas quedan almacenadas mediante hash.

#### Subtarea 1.1 (`SISTEMADEG-2`) — Crear la tabla de usuarios y la conexión
- La tabla contiene identificador (`id`), nombre (`nombre`), correo (`correo`), contraseña protegida (`password_hash`) y rol (`rol`).
- El correo tiene una restricción `UNIQUE` que impide duplicados.
- El campo de rol admite únicamente `PROFESOR` y `ESTUDIANTE`.
- PHP puede conectarse a MySQL mediante PDO y consultar la tabla.

#### Subtarea 1.2 (`SISTEMADEG-3`) — Crear el formulario de registro
- El formulario muestra los campos `nombre`, `correo` y `contraseña` (`type="password"`).
- El usuario puede enviar los datos mediante el botón `Registrarse`.
- El formulario corresponde al registro público de estudiantes (sin selector de rol).
- Las etiquetas y los mensajes se presentan en español.
- Incluye enlace claro para volver a iniciar sesión cuando corresponda.

#### Subtarea 1.3 (`SISTEMADEG-4`) — Validar los datos del registro
- PHP rechaza campos obligatorios vacíos (`nombre`, `correo`, `password`), incluyendo nombres formados únicamente por espacios (`trim()`).
- El correo se normaliza (`trim()` y minúsculas `strtolower()`).
- Un correo con formato inválido (`filter_var(..., FILTER_VALIDATE_EMAIL)`) muestra un mensaje claro en español y evita el registro.
- Un correo ya registrado en `usuarios` muestra un mensaje claro en español y evita crear otra cuenta.
- Los datos válidos permiten continuar con el guardado.

#### Subtarea 1.4 (`SISTEMADEG-5`) — Guardar la cuenta del estudiante
- Los datos válidos crean una sola cuenta en la tabla `usuarios`.
- La contraseña se guarda mediante `password_hash($password, PASSWORD_DEFAULT)`.
- El servidor asigna automáticamente el rol `ESTUDIANTE`.
- Modificar o añadir un parámetro `rol` (por ejemplo `rol=PROFESOR`) en la solicitud mantiene el registro como `ESTUDIANTE`.
- Al guardarse correctamente, se muestra una confirmación clara en español (conservando valores seguros si hay error y limpiando la contraseña).

#### Subtarea 1.5 (`SISTEMADEG-6`) — Crear el script de habilitación de profesores
- Se ejecuta exclusivamente desde consola (`php scripts/crear_profesor.php`) y permite proporcionar nombre, correo y contraseña (por argumentos CLI o de forma interactiva). Si se intenta invocar vía web, se bloquea con error `403`.
- Valida los campos obligatorios, formato de correo y rechaza correos duplicados reutilizando la lógica compartida de validación.
- Guarda la contraseña mediante `password_hash()`.
- Asigna el rol `PROFESOR`.
- Confirma la creación en consola o informa claramente el motivo del rechazo con código de salida distinto de `0`.

#### Subtarea 1.6 (`SISTEMADEG-7`) — Verificar el registro y la habilitación de cuentas
- Se comprueba un registro válido de estudiante y un alta válida de profesor.
- Se prueban campos vacíos (incluyendo espacios en nombre), correo inválido y correo duplicado.
- Se comprueba que modificar la solicitud pública (enviar `rol=PROFESOR`) impide obtener el rol profesor.
- Se verifica directamente en MySQL que las contraseñas quedaron protegidas como hash (no texto plano).
- Los fallos detectados se corrigen y se vuelven a comprobar.

---

### Tarea 2 (`SISTEMADEG-8`) — Permitir que profesores y estudiantes inicien y cierren sesión

Los usuarios con una cuenta podrán ingresar con correo y contraseña, navegar con su sesión activa y cerrarla cuando terminen.

**Criterios de aceptación de Tarea 2:**
- Las credenciales válidas permiten iniciar sesión.
- Las credenciales incorrectas muestran exactamente `Credenciales incorrectas` y mantienen al usuario fuera.
- El profesor llega al panel de cursos y el estudiante a su historial.
- La sesión permite conservar la identidad al navegar.
- Después de cerrar sesión, un nuevo acceso a una página protegida exige autenticarse.

#### Subtarea 2.1 (`SISTEMADEG-9`) — Crear el formulario de inicio de sesión
- Muestra los campos `correo` y `contraseña` y el botón `Iniciar sesión`.
- Incluye un enlace al registro de estudiantes (`registro.php`).
- Envía las credenciales por `POST` al procesamiento del acceso.
- Presenta los errores en español y mantiene ocultos los caracteres de la contraseña (`type="password"`).

#### Subtarea 2.2 (`SISTEMADEG-10`) — Validar las credenciales
- Consulta la cuenta mediante una consulta preparada PDO por `correo` (normalizado en minúsculas).
- Comprueba la contraseña mediante `password_verify()`.
- Solo permite continuar cuando correo y contraseña coinciden con una cuenta existente.
- Un correo inexistente y una contraseña incorrecta muestran el mismo mensaje genérico: `Credenciales incorrectas`.
- Los campos vacíos impiden continuar y muestran un mensaje claro en español.

#### Subtarea 2.3 (`SISTEMADEG-11`) — Crear y conservar la sesión
- La autenticación válida inicia la sesión PHP y renueva su identificador mediante `session_regenerate_id(true)`.
- Guarda en `$_SESSION` el identificador del usuario (`usuario_id`), su nombre (`usuario_nombre`), su correo (`usuario_correo`) y el rol obtenido de la base de datos (`usuario_rol`).
- Las páginas protegidas reconocen al usuario durante la navegación.
- Un intento de acceso fallido mantiene al visitante sin autenticar (sin datos de usuario en `$_SESSION`).
- La sesión utiliza una cookie `HTTP-only` (`httponly => true`, `use_only_cookies => 1`, `samesite => 'Lax'`).

#### Subtarea 2.4 (`SISTEMADEG-12`) — Redirigir al usuario según su rol
- El profesor es dirigido al panel de cursos (`profesor/cursos.php`).
- El estudiante es dirigido a su historial (`estudiante/historial.php`).
- La redirección usa el rol verificado por el servidor (obtenido de la BD y guardado en `$_SESSION`), nunca un campo enviado por el cliente.
- Cada destino muestra una pantalla básica identificable (panel de cursos para profesor; historial para estudiante) y reconoce al usuario autenticado (nombre y rol).
- Se comprueba la redirección con una cuenta de cada rol.

#### Subtarea 2.5 (`SISTEMADEG-13`) — Implementar y comprobar el cierre de sesión
- Las pantallas de ambos roles ofrecen la opción `Cerrar sesión`.
- Al ejecutarla (`logout.php`), se eliminan los datos de `$_SESSION`, se destruye la sesión y se expira la cookie de sesión correspondiente.
- El usuario vuelve al inicio de sesión (`login.php`).
- Una nueva solicitud a una página protegida exige ingresar nuevamente.
- El cierre se prueba con profesor y estudiante.

---

### Tarea 3 (`SISTEMADEG-14`) — Garantizar el acceso a las funciones correspondientes a cada rol

El sistema comprobará la identidad y los permisos del usuario antes de permitir el acceso a páginas u operaciones protegidas.

**Criterios de aceptación de Tarea 3:**
- Una persona sin sesión es enviada al login al solicitar una página protegida.
- Un estudiante recibe `403 — Acceso denegado` al solicitar una función exclusiva del profesor.
- Los controles se realizan desde PHP en las páginas y operaciones correspondientes.
- El usuario autenticado se identifica a partir de su sesión.
- Modificar una dirección o los datos enviados mantiene las restricciones de acceso.

#### Subtarea 3.1 (`SISTEMADEG-15`) — Comprobar la autenticación en páginas protegidas
- Existe una comprobación compartida de sesión iniciada (`requerir_autenticacion()`).
- Las pantallas básicas de profesor y estudiante la ejecutan antes de mostrar contenido.
- Una visita sin sesión redirige al login (`login.php`) y detiene el procesamiento protegido (`exit`).
- Se comprueban visitas directas antes de ingresar y después de cerrar sesión.

#### Subtarea 3.2 (`SISTEMADEG-16`) — Comprobar los permisos por rol
- Existe una comprobación compartida del rol requerido (`requerir_rol(...)`).
- Las páginas y operaciones exclusivas del profesor exigen el rol `PROFESOR`.
- Las pantallas exclusivas del estudiante exigen el rol `ESTUDIANTE`.
- Un rol no autorizado recibe una respuesta HTTP `403` con el texto `403 — Acceso denegado` y se detiene la operación (`exit`).
- Los permisos funcionan aunque el usuario escriba directamente la dirección en el navegador.

#### Subtarea 3.3 (`SISTEMADEG-17`) — Vincular el acceso con la identidad de la sesión
- Las pantallas personales utilizan exclusivamente el identificador del usuario autenticado guardado en `$_SESSION`.
- El rol y la identidad usados para autorizar el acceso proceden de la sesión creada por el servidor.
- Cambiar un identificador (`?id=`, `?usuario_id=`, `POST usuario_id`) o rol (`?rol=PROFESOR`, `POST rol=PROFESOR`) enviado desde el navegador impide asumir otra identidad.
- Se comprueba el comportamiento con dos cuentas distintas de estudiante.

#### Subtarea 3.4 (`SISTEMADEG-18`) — Verificar los accesos del módulo completo
- Se prueban los accesos como visitante, profesor y estudiante.
- Se prueban direcciones directas y solicitudes modificadas.
- Se comprueba que las operaciones rechazadas mantienen los datos sin cambios en MySQL.
- Se registran los resultados esperados y obtenidos en `verification.md`.
- Los fallos encontrados quedan corregidos y comprobados nuevamente.
