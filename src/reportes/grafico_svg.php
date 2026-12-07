<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/reportes.php';

/**
 * Genera un gráfico de barras SVG inline con el porcentaje de asistencia por sesión cerrada.
 *
 * @param list<array{sesion_id: int, fecha: string, presentes: int, ausentes: int, total_inscritos: int, porcentaje_asistencia: float}> $serieSesiones
 */
function generar_grafico_asistencia_svg(array $serieSesiones): string
{
    if ($serieSesiones === []) {
        return '';
    }

    $cantidad = count($serieSesiones);
    $padIzq = 54;
    $padDer = 24;
    $padSup = 34;
    $padInf = 64;
    $altoArea = 210;
    $pasoBarra = $cantidad <= 6 ? 96 : 74;
    $anchoBarra = $cantidad <= 6 ? 48 : 38;
    $anchoTotal = max(560, $padIzq + $padDer + ($cantidad * $pasoBarra));
    $altoTotal = $padSup + $altoArea + $padInf;
    $baseY = $padSup + $altoArea;

    $partes = [];
    $partes[] = sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="100%%" height="%d" role="img" aria-label="Gráfico de asistencia por sesión cerrada" style="max-width:%dpx;display:block;">',
        $anchoTotal,
        $altoTotal,
        $altoTotal,
        $anchoTotal
    );

    // Líneas guía horizontales de 0% a 100%
    foreach ([0, 25, 50, 75, 100] as $nivel) {
        $y = (int) round($baseY - (($nivel / 100) * $altoArea));
        $stroke = $nivel === 0 ? '#9ca3af' : '#e5e7eb';
        $partes[] = sprintf(
            '<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="%s" stroke-width="1" />',
            $padIzq,
            $y,
            $anchoTotal - $padDer,
            $y,
            $stroke
        );
        $partes[] = sprintf(
            '<text x="%d" y="%d" text-anchor="end" font-size="11" fill="#6b7280">%d%%</text>',
            $padIzq - 8,
            $y + 4,
            $nivel
        );
    }

    // Eje Y
    $partes[] = sprintf(
        '<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="#9ca3af" stroke-width="1" />',
        $padIzq,
        $padSup,
        $padIzq,
        $baseY
    );

    // Barras por sesión cerrada
    foreach ($serieSesiones as $idx => $punto) {
        $pct = max(0.0, min(100.0, (float) $punto['porcentaje_asistencia']));
        $altoBarra = (int) round(($pct / 100) * $altoArea);
        $centroX = (int) round($padIzq + ($idx * $pasoBarra) + ($pasoBarra / 2));
        $x = (int) round($centroX - ($anchoBarra / 2));
        $y = $baseY - $altoBarra;

        $pctTexto = formatear_porcentaje($pct);
        $detalle = sprintf('%d/%d', (int) $punto['presentes'], (int) $punto['total_inscritos']);
        $fechaTexto = (string) $punto['fecha'];
        $tooltip = sprintf('Sesión %s: %s (%s presentes)', $fechaTexto, $pctTexto, $detalle);

        $partes[] = '<g>';
        if ($altoBarra > 0) {
            $partes[] = sprintf(
                '<rect x="%d" y="%d" width="%d" height="%d" rx="4" fill="#2563eb"><title>%s</title></rect>',
                $x,
                $y,
                $anchoBarra,
                $altoBarra,
                e($tooltip)
            );
        } else {
            $partes[] = sprintf(
                '<rect x="%d" y="%d" width="%d" height="3" rx="1" fill="#9ca3af"><title>%s</title></rect>',
                $x,
                $baseY - 3,
                $anchoBarra,
                e($tooltip)
            );
        }

        $yEtiqueta = max(14, $y - 8);
        $partes[] = sprintf(
            '<text x="%d" y="%d" text-anchor="middle" font-size="12" font-weight="700" fill="#1f2937">%s</text>',
            $centroX,
            $yEtiqueta,
            e($pctTexto)
        );

        $partes[] = sprintf(
            '<text x="%d" y="%d" text-anchor="middle" font-size="11" font-weight="600" fill="#374151">%s</text>',
            $centroX,
            $baseY + 18,
            e($fechaTexto)
        );
        $partes[] = sprintf(
            '<text x="%d" y="%d" text-anchor="middle" font-size="10" fill="#6b7280">%s pres.</text>',
            $centroX,
            $baseY + 34,
            e($detalle)
        );
        $partes[] = '</g>';
    }

    $partes[] = '</svg>';

    return implode("\n", $partes);
}
