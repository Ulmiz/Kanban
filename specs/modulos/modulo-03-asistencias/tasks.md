# Backlog y Checklist de Tareas — Módulo 3: Asistencia mediante QR y manual

Fuente: tablero `SISTEMADEG` (Tareas **8**, **9** y **10**, Subtareas `8.1` a `10.3`). Marcar `[x]` únicamente después de verificar en PHP/MySQL, pruebas CLI y navegador Chrome (`.mp4` + `.png`).

---

## Resumen de Tareas y Subtareas

| Tarea / Subtarea | Clave | Estado |
| --- | --- | --- |
| **Tarea 8. Generación de códigos QR** | `SISTEMADEG-35` | `[x]` |
| Subtarea 8.1. Preparar almacenamiento y generación del token | `SISTEMADEG-36` | `[x]` |
| Subtarea 8.2. Generar y mostrar el código QR de la sesión | `SISTEMADEG-37` | `[x]` |
| Subtarea 8.3. Implementar y comprobar la renovación y vigencia del QR | `SISTEMADEG-38` | `[x]` |
| **Tarea 9. Registro de asistencia mediante QR** | `SISTEMADEG-39` | `[x]` |
| Subtarea 9.1. Preparar almacenamiento de asistencias | `SISTEMADEG-40` | `[x]` |
| Subtarea 9.2. Implementar registro desde el enlace del QR | `SISTEMADEG-41` | `[x]` |
| Subtarea 9.3. Comprobar rechazos y evitar registros duplicados | `SISTEMADEG-42` | `[x]` |
| **Tarea 10. Registro manual de asistencia** | `SISTEMADEG-43` | `[x]` |
| Subtarea 10.1. Mostrar lista de asistencia de la sesión | `SISTEMADEG-44` | `[x]` |
| Subtarea 10.2. Implementar guardado y corrección manual | `SISTEMADEG-45` | `[x]` |
| Subtarea 10.3. Verificar flujo completo de asistencia | `SISTEMADEG-46` | `[x]` |

---

## Checklist Detallado

### Tarea 8 (`SISTEMADEG-35`) — Generación de códigos QR
- [x] `8.1`: `sesiones_clase` guarda `qr_token` único (≥ 128 bits, no basado en ID de sesión) y `qr_expira_en`; servidor valida profesor propietario y sesión `ABIERTA`.
- [x] `8.2`: El profesor genera y visualiza el QR SVG escaneable desde la sesión, identificando curso, sesión y vencimiento.
- [x] `8.3`: Renovar genera nuevo token, reinicia 15 minutos e invalida el token anterior; QR vencido o de sesión cerrada es rechazado.

### Tarea 9 (`SISTEMADEG-39`) — Registro de asistencia mediante QR
- [x] `9.1`: Tabla `asistencias` con FKs a `sesiones_clase` y `usuarios`, `estado`, `origen`, timestamp y `UNIQUE(sesion_id, estudiante_id)`.
- [x] `9.2`: Identidad tomada de `$_SESSION`; redirección tras login conserva destino QR; valida token, vigencia, sesión abierta e inscripción y registra `PRESENTE` (`QR`).
- [x] `9.3`: Rechaza token inexistente, renovado, vencido, de sesión cerrada y estudiante no inscrito sin guardar filas; segundo escaneo no duplica; respeta prioridad `MANUAL`.

### Tarea 10 (`SISTEMADEG-43`) — Registro manual de asistencia
- [x] `10.1`: Lista de asistencia identifica curso/sesión, muestra todos los inscritos con estado/origen actuales (incluidos QR tras recargar) o avisa si no hay inscritos.
- [x] `10.2`: Guarda/actualiza `PRESENTE`/`AUSENTE` con origen `MANUAL`, prevalece sobre QR posterior y rechaza profesor ajeno o estudiante no inscrito (`403`).
- [x] `10.3`: Cierre de sesión invalida QR y marca `AUSENTE` (`CIERRE_AUTO`) a estudiantes sin registro conservando los previos; verificación integral `tests/verificar_modulo3.php` aprobada.
