<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$correoValor = (string) ($valores['correo'] ?? '');
$listaErrores = is_array($errores ?? null) ? $errores : [];
?>
<section class="card card-narrow">
    <h1>Iniciar sesión</h1>
    <p class="subtitle">
        Ingresa con tu correo y contraseña de profesor o estudiante.
    </p>

    <?php if (!empty($exito)): ?>
        <div class="alert alert-ok" role="status">
            <?= e((string) $exito) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($aviso)): ?>
        <div class="alert alert-warn" role="status">
            <?= e((string) $aviso) ?>
        </div>
    <?php endif; ?>

    <?php if ($listaErrores !== []): ?>
        <div class="alert alert-error" role="alert">
            <strong>No se pudo iniciar sesión:</strong>
            <ul>
                <?php foreach ($listaErrores as $error): ?>
                    <li><?= e((string) $error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('login.php')) ?>" novalidate>
        <div class="form-group">
            <label for="correo">Correo electrónico</label>
            <input
                type="email"
                id="correo"
                name="correo"
                maxlength="190"
                required
                autocomplete="email"
                value="<?= e($correoValor) ?>"
                placeholder="ejemplo@correo.com"
            >
        </div>

        <div class="form-group">
            <label for="password">Contraseña</label>
            <input
                type="password"
                id="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Tu contraseña"
            >
        </div>

        <button type="submit" class="btn btn-primary btn-block">Iniciar sesión</button>
    </form>

    <p class="form-footer">
        ¿Eres estudiante nuevo? <a href="<?= e(app_url('registro.php')) ?>">Regístrate aquí</a>
    </p>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
