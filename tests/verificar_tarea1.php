<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo '403 — Acceso denegado. Solo ejecutable por consola.';
    exit(1);
}

require_once __DIR__ . '/../src/db/conexion.php';

$mantenerDatos = in_array('--mantener', $argv ?? [], true);
$correosPrueba = [
    'tc1.estudiante@sgap.test',
    'tc1.tamper@sgap.test',
    'tc1.profesor@sgap.test',
];

/**
 * Elimina únicamente los correos de prueba de esta suite.
 *
 * @param list<string> $correos
 */
function limpiar_datos_prueba(PDO $pdo, array $correos): void
{
    $placeholders = implode(', ', array_fill(0, count($correos), '?'));
    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE correo IN ($placeholders)");
    $stmt->execute($correos);
}

/**
 * Inicia el servidor HTTP integrado de PHP en un puerto local temporal.
 *
 * @return resource
 */
function iniciar_servidor_prueba(string $docRoot, string $host, int $port)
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
 * Envía una solicitud HTTP POST sin seguimiento de redirecciones inesperado.
 *
 * @param array<string, string> $datos
 * @return array{status: int, body: string}
 */
function enviar_post(string $url, array $datos): array
{
    $contexto = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\nConnection: close\r\n",
            'content' => http_build_query($datos),
            'ignore_errors' => true,
            'timeout' => 5,
        ],
    ]);

    $body = @file_get_contents($url, false, $contexto);
    $status = 0;

    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $linea) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $linea, $m) === 1) {
                $status = (int) $m[1];
                break;
            }
        }
    }

    return [
        'status' => $status,
        'body' => is_string($body) ? $body : '',
    ];
}

/**
 * Ejecuta scripts/crear_profesor.php en un subproceso aislado.
 *
 * @param list<string> $args
 * @return array{code: int, stdout: string, stderr: string}
 */
function ejecutar_crear_profesor(array $args): array
{
    $script = realpath(__DIR__ . '/../scripts/crear_profesor.php');
    $comando = array_merge([PHP_BINARY, (string) $script], $args);
    $descriptores = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $proc = proc_open($comando, $descriptores, $pipes, dirname(__DIR__), null, ['bypass_shell' => true]);
    if (!is_resource($proc)) {
        throw new RuntimeException('No se pudo ejecutar scripts/crear_profesor.php.');
    }

    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($proc);

    return [
        'code' => $code,
        'stdout' => $stdout,
        'stderr' => $stderr,
    ];
}

function contar_usuarios_por_correo(PDO $pdo, string $correo): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE correo = :c');
    $stmt->execute([':c' => $correo]);
    return (int) $stmt->fetchColumn();
}

/**
 * @return array<string, mixed>|null
 */
function obtener_usuario_por_correo(PDO $pdo, string $correo): ?array
{
    $stmt = $pdo->prepare('SELECT id, nombre, correo, password_hash, rol FROM usuarios WHERE correo = :c LIMIT 1');
    $stmt->execute([':c' => $correo]);
    $fila = $stmt->fetch();
    return $fila === false ? null : $fila;
}

$pdo = obtener_conexion();
limpiar_datos_prueba($pdo, $correosPrueba);

$host = '127.0.0.1';
$port = 8089;
$urlRegistro = "http://{$host}:{$port}/registro.php";
$servidor = iniciar_servidor_prueba(realpath(__DIR__ . '/../public') ?: __DIR__ . '/../public', $host, $port);

$resultados = [];
$registrarResultado = static function (string $id, string $desc, bool $ok, string $detalle) use (&$resultados): void {
    $resultados[] = ['id' => $id, 'desc' => $desc, 'ok' => $ok, 'detalle' => $detalle];
    $etiqueta = $ok ? 'PASS' : 'FAIL';
    fwrite(STDOUT, "[{$etiqueta}] {$id} - {$desc}: {$detalle}\n");
};

try {
    // TC-1.1: Registro válido de estudiante
    $r1 = enviar_post($urlRegistro, [
        'nombre' => 'Ana Estudiante TC1',
        'correo' => 'tc1.estudiante@sgap.test',
        'password' => 'ClaveEstudiante1',
    ]);
    $u1 = obtener_usuario_por_correo($pdo, 'tc1.estudiante@sgap.test');
    $ok1 = $r1['status'] === 200
        && str_contains($r1['body'], 'Cuenta de estudiante registrada correctamente.')
        && contar_usuarios_por_correo($pdo, 'tc1.estudiante@sgap.test') === 1
        && $u1 !== null
        && $u1['rol'] === 'ESTUDIANTE';
    $registrarResultado('TC-1.1', 'Registro válido de estudiante', $ok1, $ok1 ? "ID={$u1['id']}, rol=ESTUDIANTE" : 'Falló registro válido');

    // TC-1.2: Campos obligatorios vacíos
    $totalAntes2 = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $r2 = enviar_post($urlRegistro, [
        'nombre' => '',
        'correo' => '',
        'password' => '',
    ]);
    $totalDespues2 = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $ok2 = $r2['status'] === 200
        && str_contains($r2['body'], 'El nombre es obligatorio.')
        && str_contains($r2['body'], 'El correo electrónico es obligatorio.')
        && str_contains($r2['body'], 'La contraseña es obligatoria.')
        && $totalAntes2 === $totalDespues2;
    $registrarResultado('TC-1.2', 'Campos obligatorios vacíos', $ok2, $ok2 ? 'Rechazado sin insertar en BD' : 'No rechazó campos vacíos');

    // TC-1.3: Nombre formado solo por espacios
    $totalAntes3 = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $r3 = enviar_post($urlRegistro, [
        'nombre' => '     ',
        'correo' => 'espacios@sgap.test',
        'password' => 'ClaveEstudiante1',
    ]);
    $totalDespues3 = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $ok3 = $r3['status'] === 200
        && str_contains($r3['body'], 'El nombre es obligatorio.')
        && $totalAntes3 === $totalDespues3;
    $registrarResultado('TC-1.3', 'Nombre de solo espacios', $ok3, $ok3 ? 'Rechazado sin insertar en BD' : 'No rechazó espacios');

    // TC-1.4: Correo con formato inválido
    $totalAntes4 = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $r4 = enviar_post($urlRegistro, [
        'nombre' => 'Nombre Válido',
        'correo' => 'correo-malo',
        'password' => 'ClaveEstudiante1',
    ]);
    $totalDespues4 = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $ok4 = $r4['status'] === 200
        && str_contains($r4['body'], 'Ingresa un correo electrónico válido.')
        && $totalAntes4 === $totalDespues4;
    $registrarResultado('TC-1.4', 'Correo inválido', $ok4, $ok4 ? 'Rechazado con mensaje claro' : 'No rechazó correo inválido');

    // TC-1.5: Correo duplicado
    $r5 = enviar_post($urlRegistro, [
        'nombre' => 'Duplicado TC1',
        'correo' => 'tc1.estudiante@sgap.test',
        'password' => 'ClaveEstudiante1',
    ]);
    $ok5 = $r5['status'] === 200
        && str_contains($r5['body'], 'Ya existe una cuenta registrada con ese correo electrónico.')
        && contar_usuarios_por_correo($pdo, 'tc1.estudiante@sgap.test') === 1;
    $registrarResultado('TC-1.5', 'Correo duplicado', $ok5, $ok5 ? 'Bloqueó duplicado; persiste 1 sola cuenta' : 'Permitió duplicado o faltó mensaje');

    // TC-1.6: Solicitud pública manipulando rol=PROFESOR
    $r6 = enviar_post($urlRegistro, [
        'nombre' => 'Carlos Tamper TC1',
        'correo' => 'tc1.tamper@sgap.test',
        'password' => 'ClaveTamper1',
        'rol' => 'PROFESOR',
    ]);
    $u6 = obtener_usuario_por_correo($pdo, 'tc1.tamper@sgap.test');
    $ok6 = $r6['status'] === 200
        && str_contains($r6['body'], 'Cuenta de estudiante registrada correctamente.')
        && $u6 !== null
        && $u6['rol'] === 'ESTUDIANTE';
    $registrarResultado('TC-1.6', 'Manipulación rol=PROFESOR en registro público', $ok6, $ok6 ? "ID={$u6['id']}, rol forzado=ESTUDIANTE" : 'Vulnerabilidad o fallo de guardado');

    // TC-1.7: Alta válida de profesor vía script CLI
    $r7 = ejecutar_crear_profesor([
        '--nombre=Prof. Carlos TC1',
        '--correo=tc1.profesor@sgap.test',
        '--password=ClaveProfesor1',
    ]);
    $u7 = obtener_usuario_por_correo($pdo, 'tc1.profesor@sgap.test');
    $ok7 = $r7['code'] === 0
        && str_contains($r7['stdout'], 'Cuenta de profesor creada correctamente.')
        && str_contains($r7['stdout'], 'Rol: PROFESOR')
        && $u7 !== null
        && $u7['rol'] === 'PROFESOR';
    $registrarResultado('TC-1.7', 'Alta válida de profesor por CLI', $ok7, $ok7 ? "ID={$u7['id']}, rol=PROFESOR, exit=0" : 'Falló script CLI');

    // TC-1.8: Alta CLI rechaza campos inválidos y correo duplicado
    $totalAntes8 = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $r8a = ejecutar_crear_profesor(['--nombre=   ', '--correo=invalido', '--password=123']);
    $r8b = ejecutar_crear_profesor(['--nombre=Otro Profe', '--correo=tc1.profesor@sgap.test', '--password=ClaveProfesor1']);
    $totalDespues8 = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $ok8 = $r8a['code'] !== 0
        && str_contains($r8a['stderr'], 'El nombre es obligatorio.')
        && $r8b['code'] !== 0
        && str_contains($r8b['stderr'], 'Ya existe una cuenta registrada con ese correo electrónico.')
        && $totalAntes8 === $totalDespues8;
    $registrarResultado('TC-1.8', 'Rechazo CLI de inválidos y duplicados', $ok8, $ok8 ? 'Ambos rechazados con exit=1 sin alterar BD' : 'Fallo en validación CLI');

    // TC-1.9: Verificación de hashes en MySQL
    $pares = [
        ['correo' => 'tc1.estudiante@sgap.test', 'plain' => 'ClaveEstudiante1'],
        ['correo' => 'tc1.tamper@sgap.test', 'plain' => 'ClaveTamper1'],
        ['correo' => 'tc1.profesor@sgap.test', 'plain' => 'ClaveProfesor1'],
    ];
    $ok9 = true;
    $detalles9 = [];
    foreach ($pares as $par) {
        $u = obtener_usuario_por_correo($pdo, $par['correo']);
        $hash = is_array($u) ? (string) $u['password_hash'] : '';
        $esHash = (str_starts_with($hash, '$2y$') || str_starts_with($hash, '$argon2'))
            && $hash !== $par['plain']
            && password_verify($par['plain'], $hash);
        if (!$esHash) {
            $ok9 = false;
        }
        $detalles9[] = $par['correo'] . '=' . substr($hash, 0, 7);
    }
    $registrarResultado('TC-1.9', 'Hashes protegidos en MySQL', $ok9, implode(', ', $detalles9));
} finally {
    if (is_resource($servidor)) {
        proc_terminate($servidor);
        proc_close($servidor);
    }
    if (!$mantenerDatos) {
        limpiar_datos_prueba($pdo, $correosPrueba);
    }
}

$aprobadas = count(array_filter($resultados, static fn(array $r): bool => $r['ok']));
$total = count($resultados);
fwrite(STDOUT, "\nResumen Tarea 1: {$aprobadas}/{$total} pruebas aprobadas.\n");

exit($aprobadas === $total ? 0 : 1);
