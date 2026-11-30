<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo '403 — Acceso denegado. Solo ejecutable por consola.';
    exit(1);
}

require_once __DIR__ . '/../src/db/conexion.php';
require_once __DIR__ . '/../src/auth/usuarios.php';

$mantenerDatos = in_array('--mantener', $argv ?? [], true);
$correosPrueba = [
    'tc3.profesor@sgap.test',
    'tc3.esta@sgap.test',
    'tc3.estb@sgap.test',
];

/**
 * @param list<string> $correos
 */
function limpiar_datos_prueba_t3(PDO $pdo, array $correos): void
{
    $placeholders = implode(', ', array_fill(0, count($correos), '?'));
    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE correo IN ($placeholders)");
    $stmt->execute($correos);
}

/**
 * @return resource
 */
function iniciar_servidor_prueba_t3(string $docRoot, string $host, int $port)
{
    $descriptores = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $comando = [PHP_BINARY, '-S', "{$host}:{$port}", '-t', $docRoot];
    $proceso = proc_open($comando, $descriptores, $pipes, dirname($docRoot), null, ['bypass_shell' => true]);

    if (!is_resource($proceso)) {
        throw new RuntimeException('No se pudo iniciar el servidor PHP temporal.');
    }

    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $limite = microtime(true) + 4.0;
    while (microtime(true) < $limite) {
        $conn = @fsockopen($host, $port, $errno, $errstr, 0.2);
        if (is_resource($conn)) {
            fclose($conn);
            return $proceso;
        }
        usleep(100000);
    }

    proc_terminate($proceso);
    proc_close($proceso);
    throw new RuntimeException("El servidor PHP temporal no respondió en {$host}:{$port}.");
}

/**
 * @param array<string, string> $postData
 * @return array{status: int, headers: list<string>, body: string}
 */
function peticion_http_t3(string $method, string $url, array $postData = [], string $cookie = ''): array
{
    $headers = ['Connection: close'];
    $content = '';
    if ($method === 'POST') {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        $content = http_build_query($postData);
    }
    if ($cookie !== '') {
        $headers[] = "Cookie: {$cookie}";
    }

    $ctx = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers) . "\r\n",
            'content' => $content,
            'follow_location' => 0,
            'max_redirects' => 0,
            'ignore_errors' => true,
            'timeout' => 5,
        ],
    ]);

    $body = (string) @file_get_contents($url, false, $ctx);
    $respHeaders = isset($http_response_header) && is_array($http_response_header) ? $http_response_header : [];
    $status = 0;
    foreach ($respHeaders as $h) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $h, $m) === 1) {
            $status = (int) $m[1];
            break;
        }
    }

    return ['status' => $status, 'headers' => $respHeaders, 'body' => $body];
}

/**
 * @param list<string> $headers
 */
function obtener_header_t3(array $headers, string $nombre): string
{
    foreach ($headers as $h) {
        if (stripos($h, $nombre . ':') === 0) {
            return trim($h);
        }
    }
    return '';
}

/**
 * @param list<string> $headers
 */
function extraer_phpsessid_t3(array $headers): string
{
    foreach ($headers as $h) {
        if (stripos($h, 'Set-Cookie:') === 0 && preg_match('/PHPSESSID=([^;\s]+)/i', $h, $m) === 1) {
            return $m[1];
        }
    }
    return '';
}

/**
 * @return list<array<string, mixed>>
 */
function snapshot_usuarios_t3(PDO $pdo): array
{
    return $pdo->query('SELECT id, nombre, correo, password_hash, rol, creado_en FROM usuarios ORDER BY id ASC')->fetchAll();
}

$pdo = obtener_conexion();
limpiar_datos_prueba_t3($pdo, $correosPrueba);

$idProfesor = crear_usuario($pdo, 'Prof. Carlos TC3', 'tc3.profesor@sgap.test', 'ClaveProfe123', 'PROFESOR');
$idEstA = crear_usuario($pdo, 'Ana Estudiante A TC3', 'tc3.esta@sgap.test', 'ClaveEstA123', 'ESTUDIANTE');
$idEstB = crear_usuario($pdo, 'Luis Estudiante B TC3', 'tc3.estb@sgap.test', 'ClaveEstB123', 'ESTUDIANTE');

$snapshotAntes = snapshot_usuarios_t3($pdo);

$host = '127.0.0.1';
$port = 8089;
$base = "http://{$host}:{$port}";
$servidor = iniciar_servidor_prueba_t3(realpath(__DIR__ . '/../public') ?: __DIR__ . '/../public', $host, $port);

$resultados = [];
$registrar = static function (string $id, string $desc, bool $ok, string $detalle) use (&$resultados): void {
    $resultados[] = ['id' => $id, 'desc' => $desc, 'ok' => $ok, 'detalle' => $detalle];
    $etiqueta = $ok ? 'PASS' : 'FAIL';
    fwrite(STDOUT, "[{$etiqueta}] {$id} - {$desc}: {$detalle}\n");
};

try {
    // TC-3.1: Visitante -> GET /profesor/cursos.php
    $r31 = peticion_http_t3('GET', "{$base}/profesor/cursos.php");
    $loc31 = obtener_header_t3($r31['headers'], 'Location');
    $ok31 = $r31['status'] === 302 && str_contains($loc31, 'login.php') && strlen($r31['body']) === 0;
    $registrar('TC-3.1', 'Visitante hacia profesor/cursos.php', $ok31, $ok31 ? '302 a login.php sin cuerpo protegido' : "status={$r31['status']}");

    // TC-3.2: Visitante -> GET /estudiante/historial.php
    $r32 = peticion_http_t3('GET', "{$base}/estudiante/historial.php");
    $loc32 = obtener_header_t3($r32['headers'], 'Location');
    $ok32 = $r32['status'] === 302 && str_contains($loc32, 'login.php') && strlen($r32['body']) === 0;
    $registrar('TC-3.2', 'Visitante hacia estudiante/historial.php', $ok32, $ok32 ? '302 a login.php sin cuerpo protegido' : "status={$r32['status']}");

    // TC-3.3: Login con correo inexistente y contraseña incorrecta
    $r33a = peticion_http_t3('POST', "{$base}/login.php", ['correo' => 'noexiste@sgap.test', 'password' => 'Cualquiera1']);
    $r33b = peticion_http_t3('POST', "{$base}/login.php", ['correo' => 'tc3.esta@sgap.test', 'password' => 'ClaveMala']);
    $ok33 = $r33a['status'] === 200 && str_contains($r33a['body'], 'Credenciales incorrectas') && !str_contains($r33a['body'], 'Cerrar sesión')
        && $r33b['status'] === 200 && str_contains($r33b['body'], 'Credenciales incorrectas') && !str_contains($r33b['body'], 'Cerrar sesión');
    $registrar('TC-3.3', 'Credenciales inválidas muestran mensaje genérico', $ok33, $ok33 ? 'Ambos casos: "Credenciales incorrectas" sin sesión' : 'Fallo mensaje o sesión');

    // TC-3.4: Login válido Profesor + cookie HttpOnly
    $r34 = peticion_http_t3('POST', "{$base}/login.php", ['correo' => 'tc3.profesor@sgap.test', 'password' => 'ClaveProfe123']);
    $setCookieProfe = obtener_header_t3($r34['headers'], 'Set-Cookie');
    $sidProfe = extraer_phpsessid_t3($r34['headers']);
    $loc34 = obtener_header_t3($r34['headers'], 'Location');
    $r34Dash = $sidProfe !== '' ? peticion_http_t3('GET', "{$base}/profesor/cursos.php", [], "PHPSESSID={$sidProfe}") : ['status' => 0, 'body' => ''];
    $ok34 = $r34['status'] === 302 && str_contains($loc34, 'profesor/cursos.php')
        && $sidProfe !== '' && stripos($setCookieProfe, 'HttpOnly') !== false
        && $r34Dash['status'] === 200 && str_contains($r34Dash['body'], 'Prof. Carlos TC3');
    $registrar('TC-3.4', 'Login válido Profesor y cookie HttpOnly', $ok34, $ok34 ? "ID={$idProfesor}, HttpOnly, panel=200" : 'Fallo login profesor');

    // TC-3.5: Login válido Estudiante A
    $r35 = peticion_http_t3('POST', "{$base}/login.php", ['correo' => 'tc3.esta@sgap.test', 'password' => 'ClaveEstA123']);
    $sidEstA = extraer_phpsessid_t3($r35['headers']);
    $loc35 = obtener_header_t3($r35['headers'], 'Location');
    $r35Dash = $sidEstA !== '' ? peticion_http_t3('GET', "{$base}/estudiante/historial.php", [], "PHPSESSID={$sidEstA}") : ['status' => 0, 'body' => ''];
    $ok35 = $r35['status'] === 302 && str_contains($loc35, 'estudiante/historial.php')
        && $sidEstA !== '' && $r35Dash['status'] === 200 && str_contains($r35Dash['body'], 'Ana Estudiante A TC3');
    $registrar('TC-3.5', 'Login válido Estudiante A', $ok35, $ok35 ? "ID={$idEstA}, historial=200" : 'Fallo login estudiante A');

    // TC-3.6: Estudiante A visita directa a profesor/cursos.php -> 403
    $r36 = peticion_http_t3('GET', "{$base}/profesor/cursos.php", [], "PHPSESSID={$sidEstA}");
    $ok36 = $r36['status'] === 403 && str_contains($r36['body'], '403 — Acceso denegado') && !str_contains($r36['body'], 'Panel de cursos');
    $registrar('TC-3.6', 'Estudiante bloqueado en ruta de profesor', $ok36, $ok36 ? 'HTTP 403 — Acceso denegado' : "status={$r36['status']}");

    // TC-3.7: Profesor visita directa a estudiante/historial.php -> 403
    $r37 = peticion_http_t3('GET', "{$base}/estudiante/historial.php", [], "PHPSESSID={$sidProfe}");
    $ok37 = $r37['status'] === 403 && str_contains($r37['body'], '403 — Acceso denegado') && !str_contains($r37['body'], 'Mi historial');
    $registrar('TC-3.7', 'Profesor bloqueado en ruta de estudiante', $ok37, $ok37 ? 'HTTP 403 — Acceso denegado' : "status={$r37['status']}");

    // TC-3.8: Estudiante A manipula GET/POST con ID de B y rol=PROFESOR
    $r38Get = peticion_http_t3('GET', "{$base}/estudiante/historial.php?id={$idEstB}&usuario_id={$idEstB}&rol=PROFESOR", [], "PHPSESSID={$sidEstA}");
    $r38Post = peticion_http_t3('POST', "{$base}/estudiante/historial.php", ['id' => (string) $idEstB, 'usuario_id' => (string) $idEstB, 'rol' => 'PROFESOR'], "PHPSESSID={$sidEstA}");
    $r38Prof = peticion_http_t3('GET', "{$base}/profesor/cursos.php?id={$idEstB}&rol=PROFESOR", [], "PHPSESSID={$sidEstA}");
    $ok38 = $r38Get['status'] === 200 && str_contains($r38Get['body'], "#{$idEstA}") && !str_contains($r38Get['body'], 'Luis Estudiante B TC3')
        && $r38Post['status'] === 200 && str_contains($r38Post['body'], "#{$idEstA}") && !str_contains($r38Post['body'], 'Luis Estudiante B TC3')
        && $r38Prof['status'] === 403 && str_contains($r38Prof['body'], '403 — Acceso denegado');
    $registrar('TC-3.8', 'Solicitudes manipuladas de Estudiante A', $ok38, $ok38 ? "Mantiene ID=#{$idEstA} y profesor=403" : 'Fallo aislamiento A');

    // TC-3.9: Segunda cuenta Estudiante B aislada de A
    $r39Login = peticion_http_t3('POST', "{$base}/login.php", ['correo' => 'tc3.estb@sgap.test', 'password' => 'ClaveEstB123']);
    $sidEstB = extraer_phpsessid_t3($r39Login['headers']);
    $r39Get = peticion_http_t3('GET', "{$base}/estudiante/historial.php?id={$idEstA}&usuario_id={$idEstA}&rol=PROFESOR", [], "PHPSESSID={$sidEstB}");
    $ok39 = $sidEstB !== '' && $r39Get['status'] === 200
        && str_contains($r39Get['body'], "#{$idEstB}") && str_contains($r39Get['body'], 'Luis Estudiante B TC3')
        && !str_contains($r39Get['body'], 'Ana Estudiante A TC3');
    $registrar('TC-3.9', 'Segunda cuenta Estudiante B aislada', $ok39, $ok39 ? "Mantiene ID=#{$idEstB} ignorando ?id={$idEstA}" : 'Fallo aislamiento B');

    // TC-3.10: Cierre de sesión Profesor y reintento
    $r310Out = peticion_http_t3('POST', "{$base}/logout.php", [], "PHPSESSID={$sidProfe}");
    $r310Retry = peticion_http_t3('GET', "{$base}/profesor/cursos.php", [], "PHPSESSID={$sidProfe}");
    $ok310 = $r310Out['status'] === 302 && str_contains(obtener_header_t3($r310Out['headers'], 'Location'), 'login.php?cerrado=1')
        && $r310Retry['status'] === 302 && str_contains(obtener_header_t3($r310Retry['headers'], 'Location'), 'login.php')
        && strlen($r310Retry['body']) === 0;
    $registrar('TC-3.10', 'Cierre de sesión Profesor y bloqueo posterior', $ok310, $ok310 ? 'Cookie expirada; reacceso=302' : 'Fallo logout profesor');

    // TC-3.11: Cierre de sesión Estudiante A y reintento
    $r311Out = peticion_http_t3('POST', "{$base}/logout.php", [], "PHPSESSID={$sidEstA}");
    $r311Retry = peticion_http_t3('GET', "{$base}/estudiante/historial.php", [], "PHPSESSID={$sidEstA}");
    $ok311 = $r311Out['status'] === 302 && str_contains(obtener_header_t3($r311Out['headers'], 'Location'), 'login.php?cerrado=1')
        && $r311Retry['status'] === 302 && str_contains(obtener_header_t3($r311Retry['headers'], 'Location'), 'login.php')
        && strlen($r311Retry['body']) === 0;
    $registrar('TC-3.11', 'Cierre de sesión Estudiante y bloqueo posterior', $ok311, $ok311 ? 'Cookie expirada; reacceso=302' : 'Fallo logout estudiante');

    // Cerrar sesión de Estudiante B también
    peticion_http_t3('POST', "{$base}/logout.php", [], "PHPSESSID={$sidEstB}");

    // TC-3.12: Integridad exacta de MySQL tras operaciones rechazadas y manipuladas
    $snapshotDespues = snapshot_usuarios_t3($pdo);
    $ok312 = $snapshotAntes === $snapshotDespues;
    $registrar('TC-3.12', 'Integridad de BD tras operaciones rechazadas', $ok312, $ok312 ? 'Snapshot usuarios 100% idéntico (' . count($snapshotDespues) . ' filas)' : 'La tabla usuarios cambió');
} finally {
    if (is_resource($servidor)) {
        proc_terminate($servidor);
        proc_close($servidor);
    }
    if (!$mantenerDatos) {
        limpiar_datos_prueba_t3($pdo, $correosPrueba);
    }
}

$aprobadas = count(array_filter($resultados, static fn(array $r): bool => $r['ok']));
$total = count($resultados);
fwrite(STDOUT, "\nResumen Tarea 3: {$aprobadas}/{$total} pruebas aprobadas.\n");
fwrite(STDOUT, "IDS_PRUEBA prof={$idProfesor} estA={$idEstA} estB={$idEstB}\n");

exit($aprobadas === $total ? 0 : 1);
