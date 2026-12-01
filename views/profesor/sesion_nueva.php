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
    <?php else: ?>
        <div class="alert alert-success" role="status">
            El curso está activo y habilitado para registrar nuevas sesiones de clase (Módulo 3 — Asistencia).
        </div>
    <?php endif; ?>

    <div class="actions">
        <a class="btn btn-secondary" href="<?= e(app_url('profesor/curso_detalle.php?id=' . (int) $curso['id'])) ?>">Volver al detalle del curso</a>
        <a class="btn btn-secondary" href="<?= e(app_url('profesor/cursos.php')) ?>">Volver a mis cursos</a>
    </div>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
