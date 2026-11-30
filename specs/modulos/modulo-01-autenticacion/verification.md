# Plan y Registro de Verificación — Módulo 1: Autenticación

Este archivo concentra los casos de prueba requeridos para aprobar **Subtarea 1.6 (`SISTEMADEG-7`)** y **Subtarea 3.4 (`SISTEMADEG-18`)**.

---

## Parte A — Verificación de Tarea 1 (Subtarea 1.6 / `SISTEMADEG-7`)

### Casos de prueba obligatorios

| Caso | Escenario | Resultado esperado | Resultado obtenido | Estado | Fecha |
| --- | --- | --- | --- | --- | --- |
| `TC-1.1` | Registro válido de estudiante vía `POST /registro.php` | Crea 1 fila en `usuarios` con `rol = 'ESTUDIANTE'` y muestra confirmación en español. | Aprobado en `tests/verificar_tarea1.php`: mostró confirmación y creó 1 fila con `rol = ESTUDIANTE`. | `[x]` | 2026-11-26 |
| `TC-1.2` | Registro con campos obligatorios vacíos | Rechaza el alta, muestra mensajes claros en español y no inserta en BD. | Aprobado: mostró los 3 mensajes de campo obligatorio sin insertar filas. | `[x]` | 2026-11-26 |
| `TC-1.3` | Registro con nombre formado solo por espacios (`"   "`) | Rechaza el alta y no inserta en BD. | Aprobado: rechazó con `"El nombre es obligatorio."` sin insertar en BD. | `[x]` | 2026-11-26 |
| `TC-1.4` | Registro con correo inválido (`"correo-malo"`) | Muestra mensaje de correo inválido y no inserta en BD. | Aprobado: mostró `"Ingresa un correo electrónico válido."` sin insertar. | `[x]` | 2026-11-26 |
| `TC-1.5` | Registro con correo ya existente | Muestra mensaje de correo duplicado y no crea cuenta adicional. | Aprobado: mostró `"Ya existe una cuenta registrada con ese correo electrónico."` manteniendo 1 sola fila. | `[x]` | 2026-11-26 |
| `TC-1.6` | Registro público manipulando `rol=PROFESOR` en el `POST` | Crea la cuenta únicamente con `rol = 'ESTUDIANTE'`. | Aprobado: guardó `tc1.tamper@sgap.test` con `rol = ESTUDIANTE`. | `[x]` | 2026-11-26 |
| `TC-1.7` | Alta válida de profesor con `php scripts/crear_profesor.php` | Crea 1 fila con `rol = 'PROFESOR'` y confirma en consola. | Aprobado: confirmó en consola (`Rol: PROFESOR`, `exit=0`) y guardó 1 fila `PROFESOR`. | `[x]` | 2026-11-26 |
| `TC-1.8` | Alta de profesor en consola con datos vacíos o correo duplicado | Rechaza la operación con motivo claro y código de salida distinto de `0`. | Aprobado: ambos rechazados con `exit=1`, mensajes claros en `STDERR` y BD sin cambios. | `[x]` | 2026-11-26 |
| `TC-1.9` | Inspección directa en MySQL de `password_hash` | Todas las contraseñas comienzan con prefijo hash (`$2y$` / `$argon2...`), nunca texto plano. | Aprobado en MySQL y phpMyAdmin: los 3 hashes inician con `$2y$12$` y pasan `password_verify()`. | `[x]` | 2026-11-26 |

### Comandos guía para Subtarea 1.6

```bash
# Prueba de manipulación de rol en registro público (ajustar URL base)
curl -i -X POST http://localhost:8000/registro.php \
  -d "nombre=Ana%20Prueba" \
  -d "correo=ana.prueba@sgap.local" \
  -d "password=ClaveSegura123" \
  -d "rol=PROFESOR"

# Alta válida de profesor por CLI
php scripts/crear_profesor.php --nombre="Prof. Carlos" --correo="carlos@sgap.local" --password="ClaveProfe123"
```

```sql
-- Verificar en MySQL roles y hashes guardados
SELECT id, nombre, correo, LEFT(password_hash, 12) AS prefijo_hash, rol, creado_en
FROM usuarios
ORDER BY id DESC;
```

---

## Parte B — Verificación de Tarea 2 y Tarea 3 (Subtarea 3.4 / `SISTEMADEG-18`)

### Casos de prueba obligatorios

| Caso | Actor | Escenario / Solicitud | Resultado esperado | Resultado obtenido | Estado | Fecha |
| --- | --- | --- | --- | --- | --- | --- |
| `TC-3.1` | Visitante | Visita directa `GET /profesor/cursos.php` | Redirección a `login.php` sin mostrar contenido protegido. | Aprobado en `tests/verificar_tarea3.php` y Chrome: HTTP `302` a `login.php` con cuerpo vacío (`0` bytes). | `[x]` | 2026-11-29 |
| `TC-3.2` | Visitante | Visita directa `GET /estudiante/historial.php` | Redirección a `login.php` sin mostrar contenido protegido. | Aprobado: HTTP `302` a `login.php` con cuerpo vacío (`0` bytes). | `[x]` | 2026-11-29 |
| `TC-3.3` | Visitante | Login con correo inexistente y luego con contraseña errónea | Ambos muestran exactamente `"Credenciales incorrectas"` y no crean sesión. | Aprobado: ambos devolvieron `"Credenciales incorrectas"` sin sesión activa. | `[x]` | 2026-11-29 |
| `TC-3.4` | Profesor | Login válido + inspección de cookie de sesión | Redirige a `profesor/cursos.php`, muestra su nombre/rol, cookie `HttpOnly`. | Aprobado: redirigió a `profesor/cursos.php`, cookie `HttpOnly; SameSite=Lax`, panel `200`. | `[x]` | 2026-11-29 |
| `TC-3.5` | Estudiante A | Login válido | Redirige a `estudiante/historial.php` y reconoce a Estudiante A. | Aprobado: redirigió a `estudiante/historial.php` reconociendo a `Ana Estudiante A TC3`. | `[x]` | 2026-11-29 |
| `TC-3.6` | Estudiante A | Visita directa `GET /profesor/cursos.php` | HTTP `403` y contenido `"403 — Acceso denegado"`; sin acceso a funciones de profesor. | Aprobado: HTTP `403`, texto `"403 — Acceso denegado"`, sin `Panel de cursos`. | `[x]` | 2026-11-29 |
| `TC-3.7` | Profesor | Visita directa `GET /estudiante/historial.php` | HTTP `403` y contenido `"403 — Acceso denegado"`. | Aprobado: HTTP `403`, texto `"403 — Acceso denegado"`, sin `Mi historial`. | `[x]` | 2026-11-29 |
| `TC-3.8` | Estudiante A | Solicitud manipulada (`?id=<ID_B>&usuario_id=<ID_B>&rol=PROFESOR`) en `estudiante/historial.php` y `profesor/cursos.php` | Sigue viendo solo datos de Estudiante A en su historial; `profesor/cursos.php` sigue respondiendo `403`. | Aprobado (`GET` y `POST` en Chrome y suite): mantuvo solo `#ID_A` y `profesor/cursos.php` respondió `403`. | `[x]` | 2026-11-29 |
| `TC-3.9` | Estudiante B | Login con segunda cuenta de estudiante | Ve exclusivamente su propia identidad (Estudiante B), nunca la de Estudiante A. | Aprobado: vio solo `#ID_B` (`Luis Estudiante B TC3`) aun manipulando `?id=<ID_A>`. | `[x]` | 2026-11-29 |
| `TC-3.10` | Profesor | Ejecutar `"Cerrar sesión"` y luego abrir `profesor/cursos.php` | Sesión y cookie eliminadas; vuelve a `login.php` y el nuevo acceso exige autenticarse. | Aprobado: cookie expirada (`Max-Age=0`) y reacceso redirigido `302` a `login.php`. | `[x]` | 2026-11-29 |
| `TC-3.11` | Estudiante | Ejecutar `"Cerrar sesión"` y luego abrir `estudiante/historial.php` | Sesión y cookie eliminadas; vuelve a `login.php` y el nuevo acceso exige autenticarse. | Aprobado: cookie expirada (`Max-Age=0`) y reacceso redirigido `302` a `login.php`. | `[x]` | 2026-11-29 |
| `TC-3.12` | Todos | Integridad de BD tras operaciones rechazadas | El conteo y filas de `usuarios` permanecen intactos tras accesos 403 o intentos manipulados. | Aprobado en MySQL y phpMyAdmin: snapshot 100% idéntico antes y después (`3` filas intactas). | `[x]` | 2026-11-29 |

### Comandos guía para Subtarea 3.4

```bash
# 1) Visitante sin cookie hacia ruta protegida (debe devolver 302 hacia login.php)
curl -i http://localhost:8000/profesor/cursos.php

# 2) Login como estudiante guardando cookies y probando ruta de profesor (debe devolver 403)
curl -i -c /tmp/cookies_est.txt -X POST http://localhost:8000/login.php \
  -d "correo=ana.prueba@sgap.local" -d "password=ClaveSegura123"

curl -i -b /tmp/cookies_est.txt "http://localhost:8000/profesor/cursos.php?rol=PROFESOR"
```
