<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Escapa texto para imprimirlo de forma segura en HTML (prevención XSS).
 */
function e(?string $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Calcula la ruta base web de la carpeta public/ comparándola contra DOCUMENT_ROOT.
 * Permite que los enlaces funcionen igual en XAMPP (/Kanban/public) y en php -S (/).
 */
function app_base_url(): string
{
    static $baseUrl = null;

    if ($baseUrl !== null) {
        return $baseUrl;
    }

    $config = cargar_config();
    $configBase = $config['app']['base_url'] ?? '';
    if (is_string($configBase) && trim($configBase) !== '') {
        $baseUrl = rtrim(str_replace('\\', '/', trim($configBase)), '/');
        return $baseUrl;
    }

    $publicDir = realpath(__DIR__ . '/../../public');
    $docRootRaw = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $docRoot = is_string($docRootRaw) && $docRootRaw !== '' ? realpath($docRootRaw) : false;

    if ($publicDir !== false && $docRoot !== false) {
        $publicNorm = rtrim(str_replace('\\', '/', $publicDir), '/');
        $docRootNorm = rtrim(str_replace('\\', '/', $docRoot), '/');

        if (stripos($publicNorm, $docRootNorm) === 0) {
            $relativo = substr($publicNorm, strlen($docRootNorm));
            $baseUrl = $relativo === '' ? '' : '/' . ltrim($relativo, '/');
            return $baseUrl;
        }
    }

    $baseUrl = '';
    return $baseUrl;
}

/**
 * Construye una URL interna relativa a public/.
 */
function app_url(string $ruta = ''): string
{
    $base = app_base_url();
    $rutaLimpia = ltrim($ruta, '/');

    if ($rutaLimpia === '') {
        return $base === '' ? '/' : $base . '/';
    }

    return ($base === '' ? '' : $base) . '/' . $rutaLimpia;
}

/**
 * Construye una URL absoluta (http/https + host + app_url) para enlaces QR escaneables desde móvil.
 */
function app_url_absoluta(string $ruta = ''): string
{
    $esHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $esquema = $esHttps ? 'https' : 'http';
    $hostRaw = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $hostRaw);
    if (!is_string($host) || $host === '') {
        $host = 'localhost';
    }

    return $esquema . '://' . $host . app_url($ruta);
}

/**
 * Valida que una ruta de retorno post-login sea interna (inicia con '/' simple, sin esquema ni saltos).
 */
function sanitizar_destino_interno(?string $destino): ?string
{
    if ($destino === null) {
        return null;
    }

    $limpio = trim($destino);
    if ($limpio === '' || str_contains($limpio, "\r") || str_contains($limpio, "\n")) {
        return null;
    }

    if (!str_starts_with($limpio, '/') || str_starts_with($limpio, '//')) {
        return null;
    }

    $partes = parse_url($limpio);
    if ($partes === false || isset($partes['scheme']) || isset($partes['host'])) {
        return null;
    }

    return $limpio;
}

/**
 * Envía una redirección HTTP y detiene la ejecución inmediatamente.
 */
function redirigir(string $ruta): never
{
    $destino = str_starts_with($ruta, 'http://') || str_starts_with($ruta, 'https://') || str_starts_with($ruta, '/')
        ? $ruta
        : app_url($ruta);

    header('Location: ' . $destino);
    exit;
}

/**
 * Guarda un mensaje flash temporal en la sesión activa (si existe).
 */
function set_flash(string $tipo, string $mensaje): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['_flash'] = [
            'tipo' => $tipo,
            'mensaje' => $mensaje,
        ];
    }
}

/**
 * Obtiene y limpia el mensaje flash de la sesión activa.
 *
 * @return array{tipo: string, mensaje: string}|null
 */
function get_flash(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
        return null;
    }

    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);

    return [
        'tipo' => (string) ($flash['tipo'] ?? 'info'),
        'mensaje' => (string) ($flash['mensaje'] ?? ''),
    ];
}

/**
 * Responde HTTP 403 con el mensaje estándar de acceso denegado y detiene el script.
 */
function mostrar_error_403(string $detalle = 'No tienes permisos para acceder a esta sección.'): never
{
    http_response_code(403);
    $tituloPagina = '403 — Acceso denegado';

    require __DIR__ . '/../../views/layouts/header.php';
    ?>
    <section class="card card-narrow">
        <div class="alert alert-error" role="alert">
            <strong>403 — Acceso denegado</strong>
            <p><?= e($detalle) ?></p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= e(app_url('index.php')) ?>">Volver al inicio</a>
        </div>
    </section>
    <?php
    require __DIR__ . '/../../views/layouts/footer.php';
    exit;
}
