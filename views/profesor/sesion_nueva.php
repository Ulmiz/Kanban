<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';
?>
<section class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
        <div>
            <h1>Nueva sesión de clase</h1>
            <p class="subtitle">
                Curso: <strong><?= e((string) $curso['nombre']) ?></strong> (<code><?= e((string) $curso['codigo_inscripcion']) ?></code>)
            </p>
        </div>
        <div>
            <?php if ($errorBloqueo !== null): ?>
                <span class="badge" style="background:#f3f4f6;color:#374151;border-color:#d1d5db;">Archivado</span>
            <?php else: ?>
                <span class="badge" style="background:#ecfdf5;color:#065f46;border-color:#10b981;">Activo</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($errorBloqueo !== null): ?>
        <div class="alert alert-error" role="alert">
            <?= e($errorBloqueo) ?>
        </div>
        <p class="subtitle">
            Los cursos archivados conservan su historial para consulta, pero el servidor bloquea la apertura de nuevas sesiones o nuevas inscripciones.
        </p>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/curso_detalle.php?id=' . (int) $curso['id'])) ?>">Volver al detalle del curso</a>
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/cursos.php')) ?>">Volver a mis cursos</a>
        </div>
    <?php else: ?>
        <?php if (!empty($errores)): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($errores as $error): ?>
                    <div><?= e((string) $error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p class="subtitle">
            Al abrir la sesión se registrará con la fecha seleccionada y comenzará en estado <strong>ABIERTA</strong>.
        </p>

        <form method="post" action="<?= e(app_url('profesor/sesion_nueva.php?curso_id=' . (int) $curso['id'])) ?>" novalidate>
            <input type="hidden" name="curso_id" value="<?= e((string) $curso['id']) ?>">

            <div class="form-group">
                <label for="fecha">Fecha de la sesión</label>
                <input
                    id="fecha"
                    name="fecha"
                    type="date"
                    value="<?= e((string) ($fechaValor ?? '')) ?>"
                    required
                >
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Abrir sesión</button>
                <a class="btn btn-secondary" href="<?= e(app_url('profesor/curso_detalle.php?id=' . (int) $curso['id'])) ?>">Volver al detalle del curso</a>
            </div>
        </form>
    <?php endif; ?>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
