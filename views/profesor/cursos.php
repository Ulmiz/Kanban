<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$listaCursos = is_array($cursos ?? null) ? $cursos : [];
?>
<section class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
        <div>
            <h1>Panel de cursos</h1>
            <p class="subtitle" style="margin-bottom:0;">
                Profesor: <strong><?= e((string) ($usuario['nombre'] ?? 'Profesor')) ?></strong>
                (<?= e((string) ($usuario['correo'] ?? '')) ?>)
            </p>
        </div>
        <a class="btn btn-primary" href="<?= e(app_url('profesor/curso_crear.php')) ?>">Crear curso</a>
    </div>

    <?php if ($listaCursos === []): ?>
        <div class="alert alert-warn" style="margin-top: 1.25rem;" role="status">
            <strong>Aún no has creado ningún curso.</strong>
            <p>Usa el botón "Crear curso" para registrar tu primer grupo y generar su código de inscripción.</p>
        </div>
    <?php else: ?>
        <table style="margin-top: 1.25rem;">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Código de inscripción</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listaCursos as $curso): ?>
                    <?php $estaArchivado = ((int) $curso['archivado']) === 1; ?>
                    <tr>
                        <td><?= e((string) $curso['nombre']) ?></td>
                        <td><code><?= e((string) $curso['codigo_inscripcion']) ?></code></td>
                        <td>
                            <?php if ($estaArchivado): ?>
                                <span class="badge" style="background:#f3f4f6;color:#374151;border-color:#d1d5db;">Archivado</span>
                            <?php else: ?>
                                <span class="badge" style="background:#ecfdf5;color:#065f46;border-color:#10b981;">Activo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions" style="margin-top:0;">
                                <a class="btn btn-secondary" href="<?= e(app_url('profesor/curso_detalle.php?id=' . (int) $curso['id'])) ?>">Ver detalle</a>
                                <a class="btn btn-secondary" href="<?= e(app_url('profesor/reportes.php?id=' . (int) $curso['id'])) ?>">Reportes</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
