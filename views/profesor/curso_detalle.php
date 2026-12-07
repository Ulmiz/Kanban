<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$estaArchivado = ((int) ($curso['archivado'] ?? 0)) === 1;
$descripcion = (string) ($curso['descripcion'] ?? '');
?>
<section class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
        <div>
            <h1><?= e((string) $curso['nombre']) ?></h1>
            <p class="subtitle">
                Detalle del curso perteneciente a <strong><?= e((string) ($usuario['nombre'] ?? 'Profesor')) ?></strong>
            </p>
        </div>
        <div>
            <?php if ($estaArchivado): ?>
                <span class="badge" style="background:#f3f4f6;color:#374151;border-color:#d1d5db;">Archivado</span>
            <?php else: ?>
                <span class="badge" style="background:#ecfdf5;color:#065f46;border-color:#10b981;">Activo</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($estaArchivado): ?>
        <div class="alert alert-error" role="note" style="background:#fef2f2;color:#991b1b;border-color:#fca5a5;">
            Este curso está archivado y no admite nuevas inscripciones ni nuevas sesiones. Puedes seguir consultando su información e historial.
        </div>
    <?php endif; ?>

    <table>
        <tbody>
            <tr>
                <th style="width:220px;">Código de inscripción</th>
                <td><code><?= e((string) $curso['codigo_inscripcion']) ?></code></td>
            </tr>
            <tr>
                <th>Estado</th>
                <td><?= $estaArchivado ? 'Archivado' : 'Activo' ?></td>
            </tr>
            <tr>
                <th>Descripción</th>
                <td><?= $descripcion !== '' ? e($descripcion) : 'Sin descripción registrada.' ?></td>
            </tr>
            <tr>
                <th>Fecha de creación</th>
                <td><?= e((string) $curso['creado_en']) ?></td>
            </tr>
        </tbody>
    </table>

    <div class="actions">
        <a class="btn btn-primary" href="<?= e(app_url('profesor/reportes.php?id=' . (int) $curso['id'])) ?>">Reportes y dashboard</a>
        <a class="btn btn-secondary" href="<?= e(app_url('profesor/curso_editar.php?id=' . (int) $curso['id'])) ?>">Editar curso</a>
        <?php if (!$estaArchivado): ?>
            <a class="btn btn-primary" href="<?= e(app_url('profesor/sesion_nueva.php?curso_id=' . (int) $curso['id'])) ?>">Nueva sesión de clase</a>
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/curso_archivar.php?id=' . (int) $curso['id'])) ?>">Archivar curso</a>
        <?php endif; ?>
        <a class="btn btn-secondary" href="<?= e(app_url('profesor/cursos.php')) ?>">Volver a mis cursos</a>
    </div>
</section>

<section class="card" style="margin-top:1.5rem;">
    <h2>Estudiantes inscritos (<?= count($inscritos ?? []) ?>)</h2>

    <?php if (empty($inscritos)): ?>
        <p class="subtitle">Aún no hay estudiantes inscritos en este curso.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Fecha de inscripción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inscritos as $inscrito): ?>
                    <tr>
                        <td><?= e((string) $inscrito['nombre']) ?></td>
                        <td><?= e((string) $inscrito['correo']) ?></td>
                        <td><?= e((string) $inscrito['inscrito_en']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="card" style="margin-top:1.5rem;">
    <h2>Sesiones de clase (<?= count($sesiones ?? []) ?>)</h2>

    <?php if (empty($sesiones)): ?>
        <p class="subtitle">Aún no se han registrado sesiones de clase en este curso.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Creada en</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sesiones as $sesion): ?>
                    <?php $abierta = ((string) ($sesion['estado'] ?? '')) === 'ABIERTA'; ?>
                    <tr>
                        <td>#<?= e((string) $sesion['id']) ?></td>
                        <td><?= e((string) $sesion['fecha']) ?></td>
                        <td>
                            <?php if ($abierta): ?>
                                <span class="badge" style="background:#ecfdf5;color:#065f46;border-color:#10b981;">ABIERTA</span>
                            <?php else: ?>
                                <span class="badge" style="background:#f3f4f6;color:#374151;border-color:#d1d5db;">CERRADA</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e((string) $sesion['creado_en']) ?></td>
                        <td>
                            <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_detalle.php?id=' . (int) $sesion['id'])) ?>">Ver detalle</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
