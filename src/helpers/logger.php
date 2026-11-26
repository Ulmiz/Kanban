<?php
declare(strict_types=1);

/**
 * Registra un evento legible en storage/logs/app.log sin interrumpir la ejecución si falla.
 *
 * @param string $nivel INFO | WARN | ERROR
 * @param string $mensaje Descripción breve del evento
 * @param array<string, mixed> $contexto Datos auxiliares (nunca incluir contraseñas)
 */
function log_event(string $nivel, string $mensaje, array $contexto = []): void
{
    $nivelNormalizado = strtoupper(trim($nivel));
    if (!in_array($nivelNormalizado, ['INFO', 'WARN', 'ERROR'], true)) {
        $nivelNormalizado = 'INFO';
    }

    $directorioLogs = __DIR__ . '/../../storage/logs';
    if (!is_dir($directorioLogs)) {
        @mkdir($directorioLogs, 0775, true);
    }

    $rutaLog = $directorioLogs . '/app.log';
    $fecha = date('Y-m-d H:i:s');
    $jsonContexto = '';

    if ($contexto !== []) {
        $codificado = json_encode($contexto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($codificado !== false) {
            $jsonContexto = ' ' . $codificado;
        }
    }

    $linea = sprintf("[%s] [%s] %s%s%s", $fecha, $nivelNormalizado, $mensaje, $jsonContexto, PHP_EOL);
    @file_put_contents($rutaLog, $linea, FILE_APPEND | LOCK_EX);
}
