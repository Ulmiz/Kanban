---
trigger: always_on
description: Exige grabar siempre un video (.mp4) y capturas (.png) de las pruebas en navegador para cada subtarea o cambio implementado.
---

# Regla obligatoria: Evidencia en video (`.mp4`) y capturas (`.png`)

A partir de ahora, **toda subtarea o funcionalidad implementada** debe entregarse acompañada de **grabación en video (`.mp4`)** y **capturas de pantalla (`.png`)** reales de su verificación:

1. **Ejecución en navegador real (`browser` subagent)**:
   - Levanta un servidor PHP temporal sobre `public/` cuando la subtarea tenga flujo web y ejecuta todos los criterios de aceptación en Chrome mediante el subagente `browser`, tomando una captura clara por cada criterio/escenario.
   - Si una subtarea es únicamente de consola (`CLI`) o base de datos (`SQL`), verifica igualmente el efecto en Chrome (por ejemplo en `phpMyAdmin` sobre `sgap_db` o en `public/health.php`) mediante el subagente `browser` para que siempre exista la grabación `.mp4` correspondiente.
2. **Resguardo y entrega de evidencia**:
   - Copia las capturas `.png` y el archivo de video `.mp4` más reciente generado por el subagente `browser` al directorio de artefactos de la conversación activa (nombrándolos `subtarea-<X.Y>-*.png` y `subtarea-<X.Y>-prueba-navegador.mp4`).
   - Crea un artefacto Markdown (`evidencia-subtarea-<X.Y>.md`) con las capturas embebidas y el enlace directo al archivo `.mp4`.
   - En tu respuesta final, incluye siempre los enlaces clicables al artefacto, al video `.mp4` y a las capturas `.png`.
3. **Limpieza obligatoria**:
   - Detén cualquier servidor temporal que hayas iniciado y elimina de MySQL los usuarios o registros temporales usados exclusivamente para la grabación, verificando que la base quede limpia.
