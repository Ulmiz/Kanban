# Guion de Reunión — Revisión y Validación de la Tarea 1 (`SISTEMADEG-1`)

**Proyecto:** Sistema de Gestión de Asistencias y Participación en Clases (`SGAP`)  
**Motivo de la reunión:** Presentación de avances y validación con el cliente de la **Tarea 1: Registrar estudiantes y habilitar profesores** (Subtareas `1.1` a `1.6`).  
**Duración estimada:** 6 a 8 minutos.  
**Participantes:**
- **Desarrollador:** Jahdiel Adrián Tzec Navarrete
- **Cliente:** María Rebeca Rosalía Xool May

---

## Preparación antes de iniciar la llamada

Ten listas estas 4 ventanas para compartir pantalla sin contratiempos:
1. Navegador en `public/health.php` (diagnóstico verde del entorno).
2. Navegador en `public/registro.php` (formulario de registro de estudiantes).
3. Navegador en `phpMyAdmin` (`sgap_db` → tabla `usuarios`).
4. Terminal ubicada en la raíz del proyecto para ejecutar `php scripts/crear_profesor.php` y `php tests/verificar_tarea1.php`.

---

## Guion de conversación

### Bloque 1 — Saludo y contexto de la entrega (`Subtarea 1.1`)

**Desarrollador (Jahdiel):**  
Buenas tardes, Rebeca. Muchas gracias por conectarse a esta reunión de seguimiento. Como acordamos en la junta anterior, empezamos construyendo el primer bloque del módulo de acceso, que corresponde a la **Tarea 1: registro de estudiantes y habilitación controlada de profesores**. Voy a compartir pantalla para mostrarle paso a paso lo que ya está funcionando y verificar que cumpla exactamente con lo que usted espera. ¿Me confirma si ya ve mi pantalla?

**Cliente (María Rebeca):**  
Buenas tardes, Jahdiel. Sí, ya se ve bien la pantalla. Qué bueno que ya tenemos este primer avance, vamos revisándolo.

**Desarrollador (Jahdiel):**  
*[Muestra `public/health.php` en el navegador.]*  
Primero le muestro el diagnóstico rápido del sistema. Ya quedó lista la base de datos `sgap_db` en MySQL con la tabla `usuarios`, conectada de forma segura desde PHP mediante PDO. Esta tabla almacena el identificador, nombre, correo, contraseña protegida y el rol, que solo admite `PROFESOR` o `ESTUDIANTE`. Además, el correo tiene una restricción única para evitar cuentas repetidas.

**Cliente (María Rebeca):**  
Perfecto, me parece muy bien que desde la base de datos quede restringido para que no se repitan los correos ni se creen roles distintos a los dos que definimos.

---

### Bloque 2 — Registro público de estudiantes (`Subtareas 1.2 y 1.4`)

**Desarrollador (Jahdiel):**  
*[Cambia a `public/registro.php`.]*  
Aquí tenemos la pantalla de **Registro de estudiante**. Como puede ver, todo está en español y es muy directo: solicita únicamente **Nombre completo**, **Correo electrónico**, **Contraseña** y tiene el botón **Registrarse**. No mostramos ningún selector de rol porque esta pantalla es exclusivamente para estudiantes.  
*[Llena un ejemplo válido: Nombre = `Ana López`, Correo = `ana@ejemplo.com`, Contraseña = `ClaveSegura1`, y hace clic en **Registrarse**.]*  
Al enviar datos válidos, el servidor guarda una sola cuenta, asigna automáticamente el rol `ESTUDIANTE` y muestra la confirmación: *"Cuenta de estudiante registrada correctamente. Ya puedes iniciar sesión."*

**Cliente (María Rebeca):**  
Sí, está muy claro y sencillo. Para los alumnos es importante que no tengan pasos complicados ni opciones que no les correspondan; con nombre, correo y contraseña es justo lo que necesitamos.

---

### Bloque 3 — Validaciones en el servidor (`Subtarea 1.3`)

**Cliente (María Rebeca):**  
Oiga, Jahdiel, ¿y qué pasa si un estudiante intenta registrarse dejando campos en blanco, poniendo puros espacios en el nombre, escribiendo mal su correo o queriendo usar un correo que ya estaba registrado?

**Desarrollador (Jahdiel):**  
Qué buena pregunta, precisamente lo contemplamos en PHP del lado del servidor para que nadie se salte las reglas. Le muestro:  
*[Envía el formulario con el nombre `"   "` (espacios) y correo/contraseña vacíos.]*  
Como ve, rechaza los campos vacíos e incluso detecta nombres con puros espacios, mostrando mensajes claros en español (*"El nombre es obligatorio."*, *"El correo electrónico es obligatorio."*, *"La contraseña es obligatoria."*).  
*[Prueba luego con `correo-malo`.]*  
Si el correo no tiene un formato válido, lo detiene y muestra *"Ingresa un correo electrónico válido."*.  
*[Prueba luego con el correo ya registrado `ana@ejemplo.com`.]*  
Y si alguien intenta usar un correo ya registrado, el sistema lo bloquea mostrando *"Ya existe una cuenta registrada con ese correo electrónico."* y mantiene únicamente la cuenta original, sin duplicar registros en la base de datos.

**Cliente (María Rebeca):**  
Excelente, los mensajes están muy comprensibles para los estudiantes y así evitamos registros basura o cuentas duplicadas.

---

### Bloque 4 — Seguridad de roles y protección de contraseñas (`Subtareas 1.1 y 1.4`)

**Cliente (María Rebeca):**  
Y otra duda importante que comentamos desde el inicio: ¿qué pasa si algún alumno con conocimientos técnicos modifica los datos que envía el formulario para intentar registrarse como profesor, o si alguien revisa la base de datos y ve las contraseñas?

**Desarrollador (Jahdiel):**  
Justo por eso toda la seguridad se aplica en el servidor. Aunque alguien altere la petición del navegador e intente enviar un parámetro `rol=PROFESOR`, el servidor ignora por completo ese campo y fuerza siempre el rol `ESTUDIANTE`.  
*[Cambia a `phpMyAdmin` mostrando la tabla `usuarios` de `sgap_db`.]*  
Aquí puede comprobar en MySQL dos cosas: primero, que las cuentas creadas desde el formulario público siempre quedan con rol `ESTUDIANTE`; y segundo, que ninguna contraseña se guarda en texto plano. Todas pasan por `password_hash()` de PHP y quedan protegidas como un hash bcrypt (`$2y$12$...`), imposible de leer directamente.

**Cliente (María Rebeca):**  
Eso nos da mucha tranquilidad. Es fundamental que nadie pueda autoasignarse el rol de profesor desde la página pública y que las contraseñas queden cifradas.

---

### Bloque 5 — Habilitación controlada de profesores (`Subtarea 1.5`)

**Cliente (María Rebeca):**  
Entonces, si en el registro web solo entran estudiantes, ¿cómo vamos a dar de alta las cuentas de los profesores cuando empecemos a usar el sistema?

**Desarrollador (Jahdiel):**  
*[Cambia a la terminal.]*  
Para eso creamos un script controlado llamado `scripts/crear_profesor.php` que **solo funciona desde consola** (si alguien intenta abrirlo desde el navegador web, el sistema lo bloquea con un error 403).  
*[Ejecuta primero una prueba con datos inválidos o correo duplicado, y luego una alta válida de profesor.]*  
Desde la consola podemos indicar nombre, correo y contraseña —ya sea por parámetros o de forma interactiva—. El script aplica exactamente las mismas validaciones: si falta un dato o el correo ya existe, rechaza la creación e informa el motivo; si todo es correcto, protege la contraseña con hash, asigna el rol `PROFESOR` y confirma el alta en pantalla.  
*[Recarga `phpMyAdmin` mostrando la fila del profesor con `rol = PROFESOR` y su hash.]*  
Y aquí en la tabla ya aparece habilitado como `PROFESOR`.

**Cliente (María Rebeca):**  
Me parece muy bien ese control, porque así solo el administrador del sistema puede habilitar profesores desde el servidor y no queda expuesto en internet.

---

### Bloque 6 — Verificación integral y cierre hacia la Tarea 2 (`Subtarea 1.6`)

**Desarrollador (Jahdiel):**  
*[Ejecuta `php tests/verificar_tarea1.php` en la terminal.]*  
Por último, para no dejar ningún cabo suelto, armamos una batería automatizada (`tests/verificar_tarea1.php`) que prueba los 9 escenarios completos: registro válido de estudiante, campos vacíos, espacios en blanco, correo inválido, correo duplicado, intento de manipulación `rol=PROFESOR`, alta de profesor por consola, rechazos en consola y verificación de los hashes en MySQL. Como ve, pasan **9 de 9 pruebas** sin errores y dejan todo documentado.  
Con esto quedaría completa esta primera tarea. En la siguiente etapa pasaríamos a la **Tarea 2**, que es el inicio y cierre de sesión para que el profesor entre a su panel de cursos y el estudiante a su historial. ¿Considera que esta primera parte cumple con lo esperado para poder continuar?

**Cliente (María Rebeca):**  
Sí, totalmente. Cubre todos los puntos que habíamos acordado para el registro de estudiantes y el alta controlada de profesores, además se ve muy ordenado y seguro. Por mi parte está validado, podemos seguir con el inicio y cierre de sesión.

**Desarrollador (Jahdiel):**  
Muchas gracias por su tiempo y por la confirmación, Rebeca. En cuanto tengamos listo el inicio y cierre de sesión le compartimos el siguiente avance. ¡Que tenga excelente tarde!

**Cliente (María Rebeca):**  
Igualmente, quedo al pendiente. Hasta luego.

---

## Checklist rápido de alineación con la Tarea 1 (`SISTEMADEG-1`)

| Criterio de aceptación (Tarea 1) | Dónde lo valida el cliente en el guion |
| --- | --- |
| Un estudiante puede registrarse con datos válidos y un correo disponible | Bloque 2 (`public/registro.php`) |
| Los datos quedan guardados con el rol `ESTUDIANTE` | Bloques 2 y 4 (`phpMyAdmin`) |
| Campos vacíos, correo inválido o duplicado impiden el registro con mensaje claro | Bloque 3 (`src/auth/validaciones.php`) |
| El registro público impide crear cuentas de profesor incluso modificando datos | Bloque 4 (`rol=PROFESOR` ignorado en servidor) |
| El script permite crear una cuenta con rol `PROFESOR` | Bloque 5 (`scripts/crear_profesor.php`) |
| Las contraseñas quedan almacenadas mediante hash | Bloques 4 y 5 (`password_hash()` en MySQL) |
