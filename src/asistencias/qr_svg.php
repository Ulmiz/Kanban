<?php
declare(strict_types=1);

/**
 * Generador de códigos QR en formato SVG en PHP 8 puro (ISO/IEC 18004, modo Byte, ECC L, versiones 1-10).
 */

/**
 * Calcula tablas de exponentes y logaritmos en GF(256) con polinomio primitivo 0x11D.
 *
 * @return array{exp: array<int, int>, log: array<int, int>}
 */
function qr_gf256_tablas(): array
{
    static $tablas = null;
    if ($tablas !== null) {
        return $tablas;
    }

    $exp = array_fill(0, 512, 0);
    $log = array_fill(0, 256, 0);
    $x = 1;

    for ($i = 0; $i < 255; $i++) {
        $exp[$i] = $x;
        $log[$x] = $i;
        $x <<= 1;
        if (($x & 0x100) !== 0) {
            $x ^= 0x11D;
        }
    }

    for ($i = 255; $i < 512; $i++) {
        $exp[$i] = $exp[$i - 255];
    }

    $tablas = ['exp' => $exp, 'log' => $log];
    return $tablas;
}

/**
 * Multiplica dos elementos en GF(256).
 */
function qr_gf_mul(int $a, int $b): int
{
    if ($a === 0 || $b === 0) {
        return 0;
    }

    $t = qr_gf256_tablas();
    return $t['exp'][$t['log'][$a] + $t['log'][$b]];
}

/**
 * Construye el polinomio generador Reed-Solomon de grado $grado.
 *
 * @return list<int>
 */
function qr_rs_generador(int $grado): array
{
    $gen = [1];
    $t = qr_gf256_tablas();

    for ($i = 0; $i < $grado; $i++) {
        $nuevo = array_fill(0, count($gen) + 1, 0);
        $raiz = $t['exp'][$i];
        foreach ($gen as $idx => $coef) {
            $nuevo[$idx] ^= $coef;
            $nuevo[$idx + 1] ^= qr_gf_mul($coef, $raiz);
        }
        $gen = $nuevo;
    }

    return $gen;
}

/**
 * Calcula los bytes de corrección de errores Reed-Solomon para un bloque de datos.
 *
 * @param list<int> $datos
 * @return list<int>
 */
function qr_rs_calcular(array $datos, int $ecLen): array
{
    $gen = qr_rs_generador($ecLen);
    $res = array_fill(0, $ecLen, 0);

    foreach ($datos as $byte) {
        $factor = $byte ^ $res[0];
        array_shift($res);
        $res[] = 0;
        for ($i = 0; $i < $ecLen; $i++) {
            $res[$i] ^= qr_gf_mul($gen[$i + 1], $factor);
        }
    }

    return $res;
}

/**
 * Especificación por versión (1 a 10) para nivel de corrección L.
 *
 * @return array<int, array{size: int, total: int, data: int, ec: int, g1b: int, g1d: int, g2b: int, g2d: int, align: list<int>}>
 */
function qr_versiones_l(): array
{
    return [
        1  => ['size' => 21, 'total' => 26,  'data' => 19,  'ec' => 7,  'g1b' => 1, 'g1d' => 19,  'g2b' => 0, 'g2d' => 0,  'align' => []],
        2  => ['size' => 25, 'total' => 44,  'data' => 34,  'ec' => 10, 'g1b' => 1, 'g1d' => 34,  'g2b' => 0, 'g2d' => 0,  'align' => [6, 18]],
        3  => ['size' => 29, 'total' => 70,  'data' => 55,  'ec' => 15, 'g1b' => 1, 'g1d' => 55,  'g2b' => 0, 'g2d' => 0,  'align' => [6, 22]],
        4  => ['size' => 33, 'total' => 100, 'data' => 80,  'ec' => 20, 'g1b' => 1, 'g1d' => 80,  'g2b' => 0, 'g2d' => 0,  'align' => [6, 26]],
        5  => ['size' => 37, 'total' => 134, 'data' => 108, 'ec' => 26, 'g1b' => 1, 'g1d' => 108, 'g2b' => 0, 'g2d' => 0,  'align' => [6, 30]],
        6  => ['size' => 41, 'total' => 172, 'data' => 136, 'ec' => 18, 'g1b' => 2, 'g1d' => 68,  'g2b' => 0, 'g2d' => 0,  'align' => [6, 34]],
        7  => ['size' => 45, 'total' => 196, 'data' => 156, 'ec' => 20, 'g1b' => 2, 'g1d' => 78,  'g2b' => 0, 'g2d' => 0,  'align' => [6, 22, 38]],
        8  => ['size' => 49, 'total' => 242, 'data' => 194, 'ec' => 24, 'g1b' => 2, 'g1d' => 97,  'g2b' => 0, 'g2d' => 0,  'align' => [6, 24, 42]],
        9  => ['size' => 53, 'total' => 292, 'data' => 232, 'ec' => 30, 'g1b' => 2, 'g1d' => 116, 'g2b' => 0, 'g2d' => 0,  'align' => [6, 26, 46]],
        10 => ['size' => 57, 'total' => 346, 'data' => 274, 'ec' => 18, 'g1b' => 2, 'g1d' => 68,  'g2b' => 2, 'g2d' => 69, 'align' => [6, 28, 50]],
    ];
}

/**
 * Añade $numBits bits de $valor al flujo de bits.
 *
 * @param list<int> $bits
 */
function qr_push_bits(array &$bits, int $valor, int $numBits): void
{
    for ($i = $numBits - 1; $i >= 0; $i--) {
        $bits[] = ($valor >> $i) & 1;
    }
}

/**
 * Evalúa la penalización de una matriz enmascarada según ISO/IEC 18004.
 *
 * @param list<list<int>> $grid
 */
function qr_penalizacion(array $grid): int
{
    $n = count($grid);
    $pen = 0;

    // Regla 1: filas y columnas con >= 5 módulos consecutivos iguales
    for ($r = 0; $r < $n; $r++) {
        $runColor = $grid[$r][0];
        $runLen = 1;
        for ($c = 1; $c < $n; $c++) {
            if ($grid[$r][$c] === $runColor) {
                $runLen++;
            } else {
                if ($runLen >= 5) {
                    $pen += 3 + ($runLen - 5);
                }
                $runColor = $grid[$r][$c];
                $runLen = 1;
            }
        }
        if ($runLen >= 5) {
            $pen += 3 + ($runLen - 5);
        }
    }

    for ($c = 0; $c < $n; $c++) {
        $runColor = $grid[0][$c];
        $runLen = 1;
        for ($r = 1; $r < $n; $r++) {
            if ($grid[$r][$c] === $runColor) {
                $runLen++;
            } else {
                if ($runLen >= 5) {
                    $pen += 3 + ($runLen - 5);
                }
                $runColor = $grid[$r][$c];
                $runLen = 1;
            }
        }
        if ($runLen >= 5) {
            $pen += 3 + ($runLen - 5);
        }
    }

    // Regla 2: bloques 2x2 uniformes
    for ($r = 0; $r < $n - 1; $r++) {
        for ($c = 0; $c < $n - 1; $c++) {
            $v = $grid[$r][$c];
            if ($v === $grid[$r][$c + 1] && $v === $grid[$r + 1][$c] && $v === $grid[$r + 1][$c + 1]) {
                $pen += 3;
            }
        }
    }

    // Regla 3: patrón 1:1:3:1:1 con 4 ceros antes o después
    $pA = [1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 0];
    $pB = [0, 0, 0, 0, 1, 0, 1, 1, 1, 0, 1];
    for ($r = 0; $r < $n; $r++) {
        for ($c = 0; $c <= $n - 11; $c++) {
            $matchA = true;
            $matchB = true;
            for ($k = 0; $k < 11; $k++) {
                if ($grid[$r][$c + $k] !== $pA[$k]) {
                    $matchA = false;
                }
                if ($grid[$r][$c + $k] !== $pB[$k]) {
                    $matchB = false;
                }
            }
            if ($matchA || $matchB) {
                $pen += 40;
            }
        }
    }
    for ($c = 0; $c < $n; $c++) {
        for ($r = 0; $r <= $n - 11; $r++) {
            $matchA = true;
            $matchB = true;
            for ($k = 0; $k < 11; $k++) {
                if ($grid[$r + $k][$c] !== $pA[$k]) {
                    $matchA = false;
                }
                if ($grid[$r + $k][$c] !== $pB[$k]) {
                    $matchB = false;
                }
            }
            if ($matchA || $matchB) {
                $pen += 40;
            }
        }
    }

    // Regla 4: proporción de módulos oscuros
    $dark = 0;
    for ($r = 0; $r < $n; $r++) {
        for ($c = 0; $c < $n; $c++) {
            if ($grid[$r][$c] === 1) {
                $dark++;
            }
        }
    }
    $pct = ($dark * 100.0) / ($n * $n);
    $prev = (int) (floor($pct / 5) * 5);
    $next = (int) (ceil($pct / 5) * 5);
    $kPrev = (int) (abs($prev - 50) / 5);
    $kNext = (int) (abs($next - 50) / 5);
    $pen += min($kPrev, $kNext) * 10;

    return $pen;
}

/**
 * Construye la matriz binaria del código QR para $contenido.
 *
 * @return list<list<int>>
 */
function generar_matriz_qr(string $contenido): array
{
    $lenBytes = strlen($contenido);
    if ($lenBytes === 0) {
        throw new InvalidArgumentException('El contenido del código QR no puede estar vacío.');
    }

    $versiones = qr_versiones_l();
    $versionElegida = null;
    foreach ($versiones as $v => $spec) {
        $headerBits = 4 + ($v >= 10 ? 16 : 8);
        $capacidadBytes = (int) floor(($spec['data'] * 8 - $headerBits) / 8);
        if ($lenBytes <= $capacidadBytes) {
            $versionElegida = $v;
            break;
        }
    }

    if ($versionElegida === null) {
        throw new InvalidArgumentException('El enlace del código QR excede la longitud soportada (versión 10).');
    }

    $spec = $versiones[$versionElegida];
    $bits = [];
    qr_push_bits($bits, 0b0100, 4); // Modo Byte
    qr_push_bits($bits, $lenBytes, $versionElegida >= 10 ? 16 : 8);
    for ($i = 0; $i < $lenBytes; $i++) {
        qr_push_bits($bits, ord($contenido[$i]), 8);
    }

    $capDataBits = $spec['data'] * 8;
    $terminador = min(4, $capDataBits - count($bits));
    qr_push_bits($bits, 0, $terminador);
    while ((count($bits) % 8) !== 0) {
        $bits[] = 0;
    }

    $padBytes = [0xEC, 0x11];
    $padIdx = 0;
    while (count($bits) < $capDataBits) {
        qr_push_bits($bits, $padBytes[$padIdx], 8);
        $padIdx ^= 1;
    }

    $dataCodewords = [];
    for ($i = 0; $i < $capDataBits; $i += 8) {
        $val = 0;
        for ($b = 0; $b < 8; $b++) {
            $val = ($val << 1) | $bits[$i + $b];
        }
        $dataCodewords[] = $val;
    }

    // Dividir en bloques y calcular RS
    $bloquesDatos = [];
    $bloquesEc = [];
    $offset = 0;
    for ($b = 0; $b < $spec['g1b']; $b++) {
        $bloque = array_slice($dataCodewords, $offset, $spec['g1d']);
        $offset += $spec['g1d'];
        $bloquesDatos[] = $bloque;
        $bloquesEc[] = qr_rs_calcular($bloque, $spec['ec']);
    }
    for ($b = 0; $b < $spec['g2b']; $b++) {
        $bloque = array_slice($dataCodewords, $offset, $spec['g2d']);
        $offset += $spec['g2d'];
        $bloquesDatos[] = $bloque;
        $bloquesEc[] = qr_rs_calcular($bloque, $spec['ec']);
    }

    // Intercalar datos y EC
    $finalBytes = [];
    $maxData = max($spec['g1d'], $spec['g2d']);
    for ($i = 0; $i < $maxData; $i++) {
        foreach ($bloquesDatos as $bloque) {
            if (isset($bloque[$i])) {
                $finalBytes[] = $bloque[$i];
            }
        }
    }
    for ($i = 0; $i < $spec['ec']; $i++) {
        foreach ($bloquesEc as $ecBloque) {
            $finalBytes[] = $ecBloque[$i];
        }
    }

    $finalBits = [];
    foreach ($finalBytes as $byte) {
        qr_push_bits($finalBits, $byte, 8);
    }

    // Inicializar matriz y funciones fijas
    $n = $spec['size'];
    $grid = array_fill(0, $n, array_fill(0, $n, 0));
    $func = array_fill(0, $n, array_fill(0, $n, false));

    $colocarFinder = static function (int $top, int $left) use (&$grid, &$func, $n): void {
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $r = $top + $dr;
                $c = $left + $dc;
                if ($r < 0 || $r >= $n || $c < 0 || $c >= $n) {
                    continue;
                }
                $dist = max(abs($dr - 3), abs($dc - 3));
                $esOscuro = ($dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6) && ($dist === 3 || $dist <= 1);
                $grid[$r][$c] = $esOscuro ? 1 : 0;
                $func[$r][$c] = true;
            }
        }
    };

    $colocarFinder(0, 0);
    $colocarFinder(0, $n - 7);
    $colocarFinder($n - 7, 0);

    // Timing patterns
    for ($i = 8; $i < $n - 8; $i++) {
        $bit = ($i % 2) === 0 ? 1 : 0;
        $grid[6][$i] = $bit;
        $func[6][$i] = true;
        $grid[$i][6] = $bit;
        $func[$i][6] = true;
    }

    // Alignment patterns
    $align = $spec['align'];
    $lastIdx = $n - 7;
    foreach ($align as $ar) {
        foreach ($align as $ac) {
            if (($ar === 6 && $ac === 6) || ($ar === 6 && $ac === $lastIdx) || ($ar === $lastIdx && $ac === 6)) {
                continue;
            }
            for ($dr = -2; $dr <= 2; $dr++) {
                for ($dc = -2; $dc <= 2; $dc++) {
                    $dist = max(abs($dr), abs($dc));
                    $grid[$ar + $dr][$ac + $dc] = ($dist === 2 || $dist === 0) ? 1 : 0;
                    $func[$ar + $dr][$ac + $dc] = true;
                }
            }
        }
    }

    // Reservar formato y módulo oscuro
    for ($i = 0; $i <= 8; $i++) {
        if ($i !== 6) {
            $func[8][$i] = true;
            $func[$i][8] = true;
        }
    }
    for ($i = 0; $i < 8; $i++) {
        $func[8][$n - 1 - $i] = true;
    }
    for ($i = 0; $i < 7; $i++) {
        $func[$n - 1 - $i][8] = true;
    }
    $grid[$n - 8][8] = 1;
    $func[$n - 8][8] = true;

    // Información de versión para v >= 7
    if ($versionElegida >= 7) {
        $rem = $versionElegida;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 11) & 1) * 0x1F25);
        }
        $verBits = ($versionElegida << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
            $bit = ($verBits >> $i) & 1;
            $a = (int) floor($i / 3);
            $b = $n - 11 + ($i % 3);
            $grid[$a][$b] = $bit;
            $func[$a][$b] = true;
            $grid[$b][$a] = $bit;
            $func[$b][$a] = true;
        }
    }

    // Colocar bits de datos en zigzag
    $bitIdx = 0;
    $totalBits = count($finalBits);
    $subiendo = true;
    for ($col = $n - 1; $col >= 1; $col -= 2) {
        if ($col === 6) {
            $col--;
        }
        for ($step = 0; $step < $n; $step++) {
            $row = $subiendo ? ($n - 1 - $step) : $step;
            for ($dx = 0; $dx < 2; $dx++) {
                $c = $col - $dx;
                if (!$func[$row][$c]) {
                    $grid[$row][$c] = $bitIdx < $totalBits ? $finalBits[$bitIdx++] : 0;
                }
            }
        }
        $subiendo = !$subiendo;
    }

    // Probar las 8 máscaras y elegir la de menor penalización
    $mejorGrid = $grid;
    $mejorPen = PHP_INT_MAX;

    for ($mask = 0; $mask < 8; $mask++) {
        $cand = $grid;
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($func[$r][$c]) {
                    continue;
                }
                $inv = match ($mask) {
                    0 => (($r + $c) % 2) === 0,
                    1 => ($r % 2) === 0,
                    2 => ($c % 3) === 0,
                    3 => (($r + $c) % 3) === 0,
                    4 => (((int) floor($r / 2) + (int) floor($c / 3)) % 2) === 0,
                    5 => ((($r * $c) % 2) + (($r * $c) % 3)) === 0,
                    6 => (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    7 => (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                };
                if ($inv) {
                    $cand[$r][$c] ^= 1;
                }
            }
        }

        // Escribir bits de formato (ECC L = 0b01)
        $fmtData = (0b01 << 3) | $mask;
        $rem = $fmtData;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 9) & 1) * 0x537);
        }
        $fmtBits = (($fmtData << 10) | $rem) ^ 0x5412;

        for ($i = 0; $i <= 5; $i++) {
            $cand[8][$i] = ($fmtBits >> (14 - $i)) & 1;
        }
        $cand[8][7] = ($fmtBits >> 8) & 1;
        $cand[8][8] = ($fmtBits >> 7) & 1;
        $cand[7][8] = ($fmtBits >> 6) & 1;
        for ($i = 0; $i <= 5; $i++) {
            $cand[$i][8] = ($fmtBits >> $i) & 1;
        }

        for ($i = 0; $i < 8; $i++) {
            $cand[8][$n - 1 - $i] = ($fmtBits >> $i) & 1;
        }
        for ($i = 0; $i < 7; $i++) {
            $cand[$n - 1 - $i][8] = ($fmtBits >> (14 - $i)) & 1;
        }

        $pen = qr_penalizacion($cand);
        if ($pen < $mejorPen) {
            $mejorPen = $pen;
            $mejorGrid = $cand;
        }
    }

    return $mejorGrid;
}

/**
 * Genera el SVG estándar (con zona silenciosa de 4 módulos) para un contenido QR.
 */
function generar_qr_svg(string $contenido, int $tamanoPx = 260): string
{
    $grid = generar_matriz_qr($contenido);
    $n = count($grid);
    $quiet = 4;
    $dim = $n + ($quiet * 2);

    $paths = [];
    for ($r = 0; $r < $n; $r++) {
        $c = 0;
        while ($c < $n) {
            if ($grid[$r][$c] === 1) {
                $inicio = $c;
                while ($c < $n && $grid[$r][$c] === 1) {
                    $c++;
                }
                $run = $c - $inicio;
                $x = $inicio + $quiet;
                $y = $r + $quiet;
                $paths[] = "M{$x},{$y}h{$run}v1h-{$run}z";
            } else {
                $c++;
            }
        }
    }

    $d = implode('', $paths);
    $size = max(120, $tamanoPx);

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $dim . ' ' . $dim . '" width="' . $size . '" height="' . $size . '" shape-rendering="crispEdges" role="img" aria-label="Código QR de asistencia">'
        . '<rect width="' . $dim . '" height="' . $dim . '" fill="#ffffff"/>'
        . '<path d="' . $d . '" fill="#000000"/>'
        . '</svg>';
}
