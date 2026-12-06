# Plan Técnico — Módulo 4: Participación (`modulo-04-participacion`)

## 1. Archivos y Contratos

| Componente | Archivo | Contrato |
| --- | --- | --- |
| Esquema SQL | `database/schema.sql` | Tabla `participaciones` (`id`, `sesion_id`, `estudiante_id`, `registrado_por`, `creado_en`) con FKs a `sesiones_clase` y `usuarios` |
| Diagnóstico | `public/health.php` | Añade `'participaciones'` al chequeo de tablas |
| Lógica | `src/participaciones/participaciones.php` | `contar_participaciones_estudiante()`, `listar_participaciones_sesion()`, `registrar_participacion()`, `deshacer_ultima_participacion()` |
| Controlador | `public/profesor/sesion_participacion.php` | Protegido `PROFESOR` + propietario; maneja `POST` (`accion=sumar` / `deshacer`) con PRG y errores `403`/`409`/`422` |
| Vistas | `views/profesor/sesion_participacion.php`, `views/profesor/sesion_detalle.php` | Lista de inscritos con contador, botones `+1` y `Deshacer último +1` en sesiones abiertas y enlace desde detalle de sesión |
| Pruebas CLI | `tests/verificar_modulo4.php` | Cubre los 10 casos de prueba de la guía y pruebas HTTP directas sin residuos en BD |

## 2. Orden de validaciones en servidor

Tanto `registrar_participacion()` como `deshacer_ultima_participacion()` validan en este orden estricto antes de modificar datos:
1. La sesión existe (`404`) y pertenece al curso del profesor autenticado (`403`).
2. La sesión se encuentra en estado `'ABIERTA'` (`409`).
3. El estudiante existe con rol `'ESTUDIANTE'` y está inscrito en el curso (`403`).
4. Para `deshacer_ultima_participacion()`, dentro de una transacción busca el registro más reciente por `ORDER BY creado_en DESC, id DESC LIMIT 1 FOR UPDATE`; si no existe, no elimina nada y mantiene contador `0`.
