<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$nombreValor = (string) ($valores['nombre'] ?? '');
$descripcionValor = (string) ($valores['descripcion'] ?? '');
$listaErrores = is_array($errores ?? null) ? $errores : [];
?>
<section class="card card-narrow">
    <h1>Crear curso</h1>
    <p class="subtitle">
        Registra un nuevo curso. El sistema generará automáticamente un código único de inscripción.
    </p>

    <?php if (!empty($exito)): ?>
        <div class="alert alert-ok" role="status">
            <strong><?= e((string) $exito) ?></strong>
            <?php if (!empty($cursoCreado) && is_array($cursoCreado)): ?>
                <p style="margin-top: 0.5rem;">
                    Estado inicial: <span class="badge">Activo</span>
                    · Código: <code><?= e((string) $cursoCreado['codigo_inscripcion']) ?></code>
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($listaErrores !== []): ?>
        <div class="alert alert-error" role="alert">
            <strong>Revisa los datos del curso:</strong>
            <ul>
                <?php foreach ($listaErrores as $error): ?>
                    <li><?= e((string) $error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('profesor/curso_crear.php')) ?>" novalidate>
        <div class="form-group">
            <label for="nombre">Nombre del curso</label>
            <input
                type="text"
                id="nombre"
                name="nombre"
                maxlength="150"
                required
                value="<?= e($nombreValor) ?>"
                placeholder="Ej. Programación Web"
            >
        </div>

        <div class="form-group">
            <label for="descripcion">Descripción</label>
            <textarea
                id="descripcion"
                name="descripcion"
                rows="4"
                maxlength="2000"
                placeholder="Descripción breve del curso y objetivos (opcional)"
            ><?= e($descripcionValor) ?></textarea>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Guardar curso</button>
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/cursos.php')) ?>">Volver a mis cursos</a>
        </div>
    </form>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
