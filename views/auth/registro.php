<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$nombreValor = (string) ($valores['nombre'] ?? '');
$correoValor = (string) ($valores['correo'] ?? '');
$listaErrores = is_array($errores ?? null) ? $errores : [];
?>
<section class="card card-narrow">
    <h1>Registro de estudiante</h1>
    <p class="subtitle">
        Crea tu cuenta de estudiante para inscribirte a cursos y consultar tu historial de asistencias.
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
            <strong>Revisa los datos ingresados:</strong>
            <ul>
                <?php foreach ($listaErrores as $error): ?>
                    <li><?= e((string) $error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('registro.php')) ?>" novalidate>
        <div class="form-group">
            <label for="nombre">Nombre completo</label>
            <input
                type="text"
                id="nombre"
                name="nombre"
                maxlength="120"
                required
                autocomplete="name"
                value="<?= e($nombreValor) ?>"
                placeholder="Ej. Ana López Pérez"
            >
        </div>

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
                autocomplete="new-password"
                placeholder="Mínimo 6 caracteres"
            >
        </div>

        <button type="submit" class="btn btn-primary btn-block">Registrarse</button>
    </form>

    <p class="form-footer">
        ¿Ya tienes cuenta? <a href="<?= e(app_url('login.php')) ?>">Inicia sesión</a>
    </p>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
