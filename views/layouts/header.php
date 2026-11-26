<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/helpers/response.php';

$configApp = cargar_config();
$nombreApp = (string) ($configApp['app']['name'] ?? 'SGAP');
$titulo = isset($tituloPagina) && is_string($tituloPagina) && $tituloPagina !== ''
    ? $tituloPagina . ' — ' . $nombreApp
    : $nombreApp;

$usuarioEnSesion = (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['usuario_id'], $_SESSION['usuario_rol']))
    ? [
        'id' => (int) $_SESSION['usuario_id'],
        'nombre' => (string) ($_SESSION['usuario_nombre'] ?? 'Usuario'),
        'rol' => (string) $_SESSION['usuario_rol'],
    ]
    : null;

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?></title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/styles.css')) ?>">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= e(app_url('index.php')) ?>">
            <span>SGAP</span> · Asistencias y Participación
        </a>
        <?php if ($usuarioEnSesion !== null): ?>
            <nav class="user-nav" aria-label="Sesión de usuario">
                <span><?= e($usuarioEnSesion['nombre']) ?></span>
                <span class="badge"><?= e($usuarioEnSesion['rol']) ?></span>
                <form method="post" action="<?= e(app_url('logout.php')) ?>" style="margin: 0;">
                    <button type="submit" class="btn btn-secondary">Cerrar sesión</button>
                </form>
            </nav>
        <?php endif; ?>
    </div>
</header>
<main class="container">
    <?php if ($flash !== null && $flash['mensaje'] !== ''): ?>
        <?php
        $claseFlash = match ($flash['tipo']) {
            'exito' => 'alert-ok',
            'error' => 'alert-error',
            default => 'alert-warn',
        };
        ?>
        <div class="alert <?= e($claseFlash) ?>" role="status">
            <?= e($flash['mensaje']) ?>
        </div>
    <?php endif; ?>
