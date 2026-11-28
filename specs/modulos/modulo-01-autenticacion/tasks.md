# Backlog y Checklist de Tareas — Módulo 1: Autenticación

Fuente de verdad del backlog (`SISTEMADEG-1` a `SISTEMADEG-18`). Marcar `[x]` únicamente cuando cada criterio de aceptación haya sido probado y registrado en `verification.md`.

---

## Resumen de Tareas y Subtareas

| ID | Tarea / Subtarea | Dependencias | Inicio | Vence | Estado |
| --- | --- | --- | --- | --- | --- |
| `SISTEMADEG-1` | **Tarea 1. Registrar estudiantes y habilitar profesores** | — | 2026-11-25 | 2026-11-26 | `[x]` |
| `SISTEMADEG-2` | Subtarea 1.1. Crear la tabla de usuarios y la conexión | — | 2026-11-25 | 2026-11-25 | `[x]` |
| `SISTEMADEG-3` | Subtarea 1.2. Crear el formulario de registro | `1.1` | 2026-11-25 | 2026-11-25 | `[x]` |
| `SISTEMADEG-4` | Subtarea 1.3. Validar los datos del registro | `1.1`, `1.2` | 2026-11-25 | 2026-11-26 | `[x]` |
| `SISTEMADEG-5` | Subtarea 1.4. Guardar la cuenta del estudiante | `1.3` | 2026-11-26 | 2026-11-26 | `[x]` |
| `SISTEMADEG-6` | Subtarea 1.5. Crear el script de habilitación de profesores | `1.1`, `1.3`, `1.4` | 2026-11-26 | 2026-11-26 | `[x]` |
| `SISTEMADEG-7` | Subtarea 1.6. Verificar el registro y la habilitación de cuentas | `1.4`, `1.5` | 2026-11-26 | 2026-11-26 | `[x]` |
| `SISTEMADEG-8` | **Tarea 2. Permitir que profesores y estudiantes inicien y cierren sesión** | `Tarea 1` | 2026-11-26 | 2026-11-27 | `[ ]` |
| `SISTEMADEG-9` | Subtarea 2.1. Crear el formulario de inicio de sesión | `1.2` | 2026-11-26 | 2026-11-26 | `[ ]` |
| `SISTEMADEG-10` | Subtarea 2.2. Validar las credenciales | `1.1`, `2.1` | 2026-11-26 | 2026-11-26 | `[ ]` |
| `SISTEMADEG-11` | Subtarea 2.3. Crear y conservar la sesión | `2.2` | 2026-11-26 | 2026-11-27 | `[ ]` |
| `SISTEMADEG-12` | Subtarea 2.4. Redirigir al usuario según su rol | `2.3` | 2026-11-27 | 2026-11-27 | `[ ]` |
| `SISTEMADEG-13` | Subtarea 2.5. Implementar y comprobar el cierre de sesión | `2.4` | 2026-11-27 | 2026-11-27 | `[ ]` |
| `SISTEMADEG-14` | **Tarea 3. Garantizar el acceso a las funciones correspondientes a cada rol** | `Tarea 2` | 2026-11-26 | 2026-11-27 | `[ ]` |
| `SISTEMADEG-15` | Subtarea 3.1. Comprobar la autenticación en páginas protegidas | `2.4`, `2.5` | 2026-11-26 | 2026-11-27 | `[ ]` |
| `SISTEMADEG-16` | Subtarea 3.2. Comprobar los permisos por rol | `3.1` | 2026-11-26 | 2026-11-27 | `[ ]` |
| `SISTEMADEG-17` | Subtarea 3.3. Vincular el acceso con la identidad de la sesión | `3.2` | 2026-11-27 | 2026-11-27 | `[ ]` |
| `SISTEMADEG-18` | Subtarea 3.4. Verificar los accesos del módulo completo | `3.3` | 2026-11-27 | 2026-11-27 | `[ ]` |

---

## Checklist Detallado por Criterios de Aceptación

### `SISTEMADEG-1` — Tarea 1. Registrar estudiantes y habilitar profesores

#### `SISTEMADEG-2` — Subtarea 1.1. Crear la tabla de usuarios y la conexión
- [x] La tabla `usuarios` contiene identificador, nombre, correo, contraseña protegida y rol.
- [x] El correo tiene una restricción `UNIQUE` que impide duplicados.
- [x] El campo de rol admite `PROFESOR` y `ESTUDIANTE`.
- [x] PHP puede conectarse a MySQL y consultar la tabla (`public/health.php` en verde).

#### `SISTEMADEG-3` — Subtarea 1.2. Crear el formulario de registro
- [x] El formulario muestra los campos nombre, correo y contraseña.
- [x] El usuario puede enviar los datos mediante el botón “Registrarse”.
- [x] El formulario corresponde al registro de estudiantes.
- [x] Las etiquetas y los mensajes se presentan en español.

#### `SISTEMADEG-4` — Subtarea 1.3. Validar los datos del registro
- [x] PHP rechaza campos obligatorios vacíos, incluyendo nombres formados únicamente por espacios.
- [x] Un correo con formato inválido muestra un mensaje y evita el registro.
- [x] Un correo ya registrado muestra un mensaje y evita crear otra cuenta.
- [x] Los datos válidos permiten continuar con el guardado.

#### `SISTEMADEG-5` — Subtarea 1.4. Guardar la cuenta del estudiante
- [x] Los datos válidos crean una sola cuenta.
- [x] La contraseña se guarda mediante `password_hash()`.
- [x] El servidor asigna automáticamente el rol `ESTUDIANTE`.
- [x] Modificar o añadir un rol en la solicitud mantiene el registro como estudiante.
- [x] Al guardarse correctamente, se muestra una confirmación.

#### `SISTEMADEG-6` — Subtarea 1.5. Crear el script de habilitación de profesores
- [x] Se ejecuta desde consola y permite proporcionar nombre, correo y contraseña.
- [x] Valida los campos y rechaza correos duplicados.
- [x] Guarda la contraseña mediante hash.
- [x] Asigna el rol `PROFESOR`.
- [x] Confirma la creación o informa el motivo del rechazo.

#### `SISTEMADEG-7` — Subtarea 1.6. Verificar el registro y la habilitación de cuentas
- [x] Se comprueba un registro válido de estudiante y un alta válida de profesor.
- [x] Se prueban campos vacíos, correo inválido y correo duplicado.
- [x] Se comprueba que modificar la solicitud pública impide obtener el rol profesor.
- [x] Se verifica en MySQL que las contraseñas quedaron protegidas.
- [x] Los fallos detectados se corrigen y se vuelven a comprobar.

---

### `SISTEMADEG-8` — Tarea 2. Permitir que profesores y estudiantes inicien y cierren sesión

#### `SISTEMADEG-9` — Subtarea 2.1. Crear el formulario de inicio de sesión
- [ ] Muestra los campos correo y contraseña y el botón “Iniciar sesión”.
- [ ] Incluye un enlace al registro de estudiantes.
- [ ] Envía las credenciales al procesamiento del acceso.
- [ ] Presenta los errores en español y mantiene ocultos los caracteres de la contraseña.

#### `SISTEMADEG-10` — Subtarea 2.2. Validar las credenciales
- [ ] Consulta la cuenta mediante una consulta preparada.
- [ ] Comprueba la contraseña mediante `password_verify()`.
- [ ] Solo permite continuar cuando correo y contraseña coinciden con una cuenta.
- [ ] Un correo inexistente y una contraseña incorrecta muestran el mismo mensaje genérico (`Credenciales incorrectas`).
- [ ] Los campos vacíos impiden continuar.

#### `SISTEMADEG-11` — Subtarea 2.3. Crear y conservar la sesión
- [ ] La autenticación válida inicia la sesión PHP y renueva su identificador.
- [ ] Guarda el identificador del usuario y el rol obtenido de la base de datos.
- [ ] Las páginas protegidas reconocen al usuario durante la navegación.
- [ ] Un intento de acceso fallido mantiene al visitante sin autenticar.
- [ ] La sesión utiliza una cookie HTTP-only.

#### `SISTEMADEG-12` — Subtarea 2.4. Redirigir al usuario según su rol
- [ ] El profesor es dirigido al panel de cursos.
- [ ] El estudiante es dirigido a su historial.
- [ ] La redirección usa el rol verificado por el servidor.
- [ ] Cada destino muestra una pantalla básica identificable y reconoce al usuario.
- [ ] Se comprueba la redirección con una cuenta de cada rol.

#### `SISTEMADEG-13` — Subtarea 2.5. Implementar y comprobar el cierre de sesión
- [ ] Las pantallas de ambos roles ofrecen la opción “Cerrar sesión”.
- [ ] Al ejecutarla, se eliminan los datos de sesión y la cookie correspondiente.
- [ ] El usuario vuelve al inicio de sesión.
- [ ] Una nueva solicitud a una página protegida exige ingresar nuevamente.
- [ ] El cierre se prueba con profesor y estudiante.

---

### `SISTEMADEG-14` — Tarea 3. Garantizar el acceso a las funciones correspondientes a cada rol

#### `SISTEMADEG-15` — Subtarea 3.1. Comprobar la autenticación en páginas protegidas
- [ ] Existe una comprobación compartida de sesión iniciada.
- [ ] Las pantallas básicas de profesor y estudiante la ejecutan antes de mostrar contenido.
- [ ] Una visita sin sesión redirige al login y detiene el procesamiento protegido.
- [ ] Se comprueban visitas directas antes de ingresar y después de cerrar sesión.

#### `SISTEMADEG-16` — Subtarea 3.2. Comprobar los permisos por rol
- [ ] Existe una comprobación compartida del rol requerido.
- [ ] Las páginas y operaciones exclusivas del profesor exigen el rol `PROFESOR`.
- [ ] Las pantallas exclusivas del estudiante exigen el rol `ESTUDIANTE`.
- [ ] Un rol no autorizado recibe una respuesta `403` (`403 — Acceso denegado`) y se detiene la operación.
- [ ] Los permisos funcionan aunque el usuario escriba directamente la dirección.

#### `SISTEMADEG-17` — Subtarea 3.3. Vincular el acceso con la identidad de la sesión
- [ ] Las pantallas personales utilizan el identificador del usuario autenticado.
- [ ] El rol y la identidad usados para autorizar el acceso proceden de la sesión creada por el servidor.
- [ ] Cambiar un identificador o rol enviado desde el navegador impide asumir otra identidad.
- [ ] Se comprueba el comportamiento con dos cuentas distintas de estudiante.

#### `SISTEMADEG-18` — Subtarea 3.4. Verificar los accesos del módulo completo
- [ ] Se prueban los accesos como visitante, profesor y estudiante.
- [ ] Se prueban direcciones directas y solicitudes modificadas.
- [ ] Se comprueba que las operaciones rechazadas mantienen los datos sin cambios.
- [ ] Se registran los resultados esperados y obtenidos.
- [ ] Los fallos encontrados quedan corregidos y comprobados nuevamente.
