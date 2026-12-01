<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';
?>
<section class="card">
    <h1>Editar curso</h1>
    <p class="subtitle">
        Actualiza el nombre o la descripción del curso perteneciente a <strong><?= e((string) ($usuario['nombre'] ?? 'Profesor')) ?></strong>.
    </p>

    <?php if (!empty($errores)): ?>
        <div class="alert alert-error" role="alert">
            <ul style="margin:0;padding-left:1.2rem;">
                <?php foreach ($errores as $error): ?>
                    <li><?= e((string) $error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('profesor/curso_editar.php?id=' . (int) $curso['id'])) ?>" novalidate>
        <input type="hidden" name="id" value="<?= e((string) $curso['id']) ?>">

        <div class="form-group">
            <label for="nombre">Nombre del curso</label>
            <input
                id="nombre"
                name="nombre"
                type="text"
                maxlength="120"
                required
                value="<?= e((string) ($valores['nombre'] ?? '')) ?>"
            >
        </div>

        <div class="form-group">
            <label for="descripcion">Descripción (opcional)</label>
            <textarea
                id="descripcion"
                name="descripcion"
                rows="4"
                maxlength="1000"
            ><?= e((string) ($valores['descripcion'] ?? '')) ?></textarea>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/curso_detalle.php?id=' . (int) $curso['id'])) ?>">Cancelar</a>
        </div>
    </form>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
