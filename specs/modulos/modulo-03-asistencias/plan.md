# Plan Técnico — Módulo 3: Asistencia mediante QR y manual (`modulo-03-asistencias`)

## 1. Arquitectura y Archivos

| Componente | Archivo | Responsabilidad |
| --- | --- | --- |
| Esquema SQL | `database/schema.sql` | Columnas `qr_token`, `qr_expira_en`, `uq_sesiones_qr_token` en `sesiones_clase`; tabla `asistencias` con FKs y `uq_asistencias_sesion_estudiante` |
| Diagnóstico | `public/health.php` | Verificación de tabla `asistencias` |
| Helpers HTTP/URL | `src/helpers/response.php` | `app_url_absoluta()`, `sanitizar_destino_interno()` |
| Guards y Login | `src/auth/guards.php`, `public/login.php` | Redirección con `destino_post_login` seguro cuando el estudiante escanea QR sin sesión |
| Codificador QR | `src/asistencias/qr_svg.php` | `generar_qr_svg()` en PHP 8 puro (ISO/IEC 18004, byte mode, ECC L, versiones 1–10) |
| Sesiones | `src/cursos/sesiones.php` | Campos QR, `sesion_tiene_qr_activo()`, cierre transaccional con `CIERRE_AUTO` de ausentes |
| Asistencias | `src/asistencias/asistencias.php` | `generar_o_renovar_qr_sesion()`, `obtener_sesion_por_qr_token()`, `registrar_asistencia_por_qr()`, `listar_asistencia_sesion()`, `guardar_asistencia_manual()` |
| Controladores/Vistas | `public/profesor/sesion_qr.php`, `views/profesor/sesion_qr.php`, `public/estudiante/asistencia_qr.php`, `views/estudiante/asistencia_qr.php`, `public/profesor/sesion_asistencia.php`, `views/profesor/sesion_asistencia.php`, `views/profesor/sesion_detalle.php` | Pantallas completas en español con escape `e()` y `log_event()` |
| Pruebas CLI | `tests/verificar_modulo3.php` | Verificación integral de Tareas 8, 9 y 10 sin dejar residuos en BD |

## 2. Reglas de Seguridad y Contratos clave

- **Tokens QR:** `bin2hex(random_bytes(24))` (48 caracteres hex, 192 bits). Vigencia evaluada en MySQL con `qr_expira_en > NOW()`.
- **Orden de validación QR (`registrar_asistencia_por_qr`):**
  1. Token no vacío y existente (`404`).
  2. Usuario con rol `ESTUDIANTE` (`403`).
  3. Sesión `ABIERTA` (`409`).
  4. `qr_vigente === true` (`410`).
  5. Estudiante inscrito (`403`).
  6. Si ya existe fila en `asistencias` (`QR`, `MANUAL` o `CIERRE_AUTO`), no modifica nada y retorna `ya_registrada => true`. Si no existe, inserta `(PRESENTE, QR)`.
- **Cierre de sesión (`cerrar_sesion_clase`):**
  - Mantiene `qr_token` para poder distinguir y devolver el mensaje específico *"El código QR pertenece a una sesión cerrada..."* cuando alguien escanea un QR antiguo, mientras `estado = 'CERRADA'` invalida el QR.
  - Inserta `AUSENTE` (`CIERRE_AUTO`) únicamente para los inscritos del curso que aún no tengan fila en `asistencias` para esa sesión.
