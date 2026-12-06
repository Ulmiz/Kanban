# Plan y Registro de Verificación — Módulo 4: Participación (`RF-09`)

| Caso | Subtarea | Escenario | Resultado esperado | Estado | Evidencia |
| --- | --- | --- | --- | --- | --- |
| `TC-11.1` | `11.1` | Estructura de `participaciones` en MySQL | FKs a `sesiones_clase` y `usuarios`, índice compuesto y `health.php` OK. | `[x]` | `tests/verificar_modulo4.php` (`13/13 PASS`), `evidencia-subtarea-11.1.md`, `subtarea-11.1-prueba-navegador.mp4` |
| `TC-11.2` | `11.2` | Registro `+1` válido y bloqueo a estudiante | Suma `+1` en sesión abierta propia; estudiante bloqueado con HTTP `403`. | `[x]` | `tests/verificar_modulo4.php` (`13/13 PASS`), `evidencia-subtarea-11.2.md`, `subtarea-11.2-prueba-navegador.mp4` |
| `TC-11.3` | `11.3` | Contadores por estudiante, recarga y aislamiento entre sesiones | Contador `0 -> 1 -> 2` persiste al recargar; otras sesiones permanecen en `0`. | `[x]` | `tests/verificar_modulo4.php` (`13/13 PASS`), `evidencia-subtarea-11.3.md`, `subtarea-11.3-prueba-navegador.mp4` |
| `TC-12.1` | `12.1` | Deshacer último `+1` (con `2` y con `0`) | Baja de `2` a `1` eliminando solo la más reciente; con `0` mantiene `0` sin borrar nada. | `[x]` | `tests/verificar_modulo4.php` (`13/13 PASS`), `evidencia-subtarea-12.1.md`, `subtarea-12.1-prueba-navegador.mp4` |
| `TC-12.2` | `12.2` | Permisos `403`, sesión cerrada `409` y alumno no inscrito | Rechaza en servidor sin modificar registros previos. | `[x]` | `tests/verificar_modulo4.php` (`13/13 PASS`), `evidencia-subtarea-12.2.md`, `subtarea-12.2-prueba-navegador.mp4` |
| `TC-12.3` | `12.3` | Flujo completo de punta a punta (10 casos CLI + HTTP + Chrome) | Todos los casos de `tests/verificar_modulo4.php` y flujo en Chrome aprueban sin residuos. | `[x]` | `tests/verificar_modulo4.php` (`13/13 PASS`), `evidencia-subtarea-12.3.md`, `subtarea-12.3-prueba-navegador.mp4` |
