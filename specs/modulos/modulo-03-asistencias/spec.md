# Especificación SDD — Módulo 3: Asistencia mediante QR y manual (`modulo-03-asistencias`)

- **Proyecto:** Sistema de Gestión de Asistencias y Participación en Clases (`SGAP`)
- **Fuente:** Tablero `SISTEMADEG` — Tareas **8** (`SISTEMADEG-35`), **9** (`SISTEMADEG-39`) y **10** (`SISTEMADEG-43`)
- **Dependencias:** Módulos 1 (Autenticación y roles) y 2 (Cursos, inscripciones y sesiones de clase `sesiones_clase`).

---

## 1. Propósito

Permitir que cada profesor genere y renueve un código QR vigente por 15 minutos para una sesión de clase abierta, que los estudiantes inscritos registren su asistencia escaneando el enlace QR, y que el profesor consulte y corrija manualmente la asistencia manteniendo prioridad manual y cerrando sesiones con marcado automático de ausencias para quienes no tengan registro previo.

---

## 2. Reglas transversales (invariantes)

1. **Roles y propiedad:** Solo el profesor propietario del curso genera/renueva códigos QR y consulta o modifica asistencias (`403 — Acceso denegado` en otro caso). Solo estudiantes inscritos en el curso pueden registrar asistencia por QR.
2. **Token del QR:** Aleatorio, único, de al menos 128 bits (`bin2hex(random_bytes(24))` = 192 bits) y distinto del identificador de la sesión, almacenado junto con `qr_expira_en`.
3. **Vigencia:** 15 minutos desde la generación o renovación del código QR.
4. **Un solo QR activo por sesión:** Generar o renovar un QR invalida el token anterior.
5. **Cierre de sesión:** Al cerrar una sesión, el QR deja de funcionar y los estudiantes inscritos sin registro previo pasan a estado `AUSENTE` (`CIERRE_AUTO`), conservando los registros existentes (`QR` o `MANUAL`).
6. **Unicidad:** Restricción única en BD sobre `(sesion_id, estudiante_id)`.
7. **Origen del registro:** Cada fila de asistencia guarda su origen (`QR`, `MANUAL`, `CIERRE_AUTO`), estado (`PRESENTE`, `AUSENTE`) y marcas de tiempo (`registrado_en`, `actualizado_en`).
8. **Prioridad manual:** Una corrección manual del profesor (`MANUAL`) siempre prevalece; un escaneo QR posterior no la sobrescribe.
9. **Rechazos limpios:** Toda solicitud rechazada muestra un mensaje claro en español y jamás genera ni modifica registros de asistencia.
10. **Persistencia:** Todos los cambios permanecen guardados en MySQL tras recargar la página.

---

## 3. Tareas y Criterios de Aceptación

### Tarea 8 (`SISTEMADEG-35`) — Generación de códigos QR
- **Descripción:** El profesor podrá generar y mostrar un código QR asociado a una sesión de clase abierta para que los estudiantes puedan registrar su asistencia.
- **Subtarea 8.1 (`SISTEMADEG-36`) — Preparar almacenamiento y generación del token:**
  - `sesiones_clase` almacena `qr_token` (único) y `qr_expira_en`.
  - Token aleatorio, único, ≥ 128 bits y no basado en el `id` de la sesión.
  - Servidor verifica identidad, propiedad del curso y estado `ABIERTA` de la sesión.
- **Subtarea 8.2 (`SISTEMADEG-37`) — Generar y mostrar el código QR de la sesión:**
  - El profesor genera el QR desde su sesión abierta.
  - El QR codifica el enlace completo hacia el registro de asistencia (`estudiante/asistencia_qr.php?token=...`) y es escaneable en formato SVG estándar.
  - La pantalla identifica curso, sesión y hora de vencimiento (`qr_expira_en`).
- **Subtarea 8.3 (`SISTEMADEG-38`) — Implementar y comprobar renovación y vigencia:**
  - Renovar el QR genera un nuevo token y reinicia la vigencia a 15 minutos, invalidando el token anterior.
  - Se rechazan códigos QR vencidos o pertenecientes a una sesión cerrada.

### Tarea 9 (`SISTEMADEG-39`) — Registro de asistencia mediante QR
- **Descripción:** El estudiante inscrito podrá registrar su asistencia escaneando el código QR generado por el profesor.
- **Subtarea 9.1 (`SISTEMADEG-40`) — Preparar almacenamiento de asistencias:**
  - Tabla `asistencias` con `sesion_id` (`FK -> sesiones_clase(id)`), `estudiante_id` (`FK -> usuarios(id)`), `estado ENUM('PRESENTE','AUSENTE')`, `origen ENUM('QR','MANUAL','CIERRE_AUTO')`, `registrado_en`, `actualizado_en` y `UNIQUE(sesion_id, estudiante_id)`.
- **Subtarea 9.2 (`SISTEMADEG-41`) — Implementar registro desde el enlace del QR:**
  - El servidor toma al estudiante exclusivamente de `$_SESSION` (si no está autenticado, guarda `destino_post_login` y tras iniciar sesión en `login.php` regresa al enlace QR original sin volver a escanear).
  - Valida en orden: token existente, rol `ESTUDIANTE`, sesión `ABIERTA`, token vigente, inscripción en el curso.
  - Registra `PRESENTE` con origen `QR` y muestra confirmación.
- **Subtarea 9.3 (`SISTEMADEG-42`) — Comprobar rechazos y evitar duplicados:**
  - Rechaza sin insertar: token inexistente, token renovado/invalidado, token vencido, QR de sesión cerrada, estudiante no inscrito.
  - Segundo escaneo informa `"Tu asistencia ya está registrada en esta sesión."` manteniendo un único registro.
  - Un escaneo posterior no sobrescribe una corrección manual (`MANUAL`).

### Tarea 10 (`SISTEMADEG-43`) — Registro manual de asistencia
- **Descripción:** El profesor podrá consultar la asistencia de los estudiantes inscritos y registrar o corregir manualmente su estado.
- **Subtarea 10.1 (`SISTEMADEG-44`) — Mostrar lista de asistencia de la sesión:**
  - Identifica curso y sesión; lista a todos los estudiantes inscritos con su estado (`PRESENTE`, `AUSENTE`, `Sin registro`) y origen (`QR`, `MANUAL`, `CIERRE_AUTO`).
  - Al recargar incorpora asistencias registradas por QR; si no hay inscritos muestra un aviso claro.
- **Subtarea 10.2 (`SISTEMADEG-45`) — Implementar guardado y corrección manual:**
  - Permite marcar cada estudiante como `PRESENTE` o `AUSENTE` y guardar cambios (`INSERT ... ON DUPLICATE KEY UPDATE ... origen = 'MANUAL'`).
  - Rechaza modificaciones de otro profesor o hacia estudiantes no inscritos en el curso (`403`).
  - Conserva la corrección manual frente a escaneos QR posteriores.
- **Subtarea 10.3 (`SISTEMADEG-46`) — Verificar flujo completo de asistencia:**
  - Prueba integral cubriendo QR, registro QR, lista manual, corrección manual, cierre de sesión (invalida QR + marca `AUSENTE` `CIERRE_AUTO` a los sin registro conservando los previos), permisos y ausencia de duplicados.
