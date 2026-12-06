<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$estaAbierta = ((string) ($sesion['estado'] ?? '')) === 'ABIERTA';
$cerradaEn = $sesion['cerrada_en'] ?? null;
?>
<section class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
        <div>
            <h1>Sesión de clase #<?= e((string) $sesion['id']) ?></h1>
            <p class="subtitle">
                Curso: <strong><?= e((string) ($sesion['curso_nombre'] ?? '')) ?></strong>
                (<code><?= e((string) ($sesion['curso_codigo'] ?? '')) ?></code>)
            </p>
        </div>
        <div>
            <?php if ($estaAbierta): ?>
                <span class="badge" style="background:#ecfdf5;color:#065f46;border-color:#10b981;">ABIERTA</span>
            <?php else: ?>
                <span class="badge" style="background:#f3f4f6;color:#374151;border-color:#d1d5db;">CERRADA</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$estaAbierta): ?>
        <div class="alert alert-warn" role="note">
            Esta sesión se encuentra en estado <strong>CERRADA</strong> y conserva toda su fecha e información registrada para consulta.
        </div>
    <?php endif; ?>

    <table>
        <tbody>
            <tr>
                <th style="width:220px;">Fecha de la sesión</th>
                <td><?= e((string) $sesion['fecha']) ?></td>
            </tr>
            <tr>
                <th>Estado</th>
                <td><?= e((string) $sesion['estado']) ?></td>
            </tr>
            <tr>
                <th>Creada en</th>
                <td><?= e((string) $sesion['creado_en']) ?></td>
            </tr>
            <?php if ($cerradaEn !== null && $cerradaEn !== ''): ?>
                <tr>
                    <th>Cerrada en</th>
                    <td><?= e((string) $cerradaEn) ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="actions">
        <a class="btn btn-primary" href="<?= e(app_url('profesor/sesion_qr.php?id=' . (int) $sesion['id'])) ?>">Código QR de asistencia</a>
        <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_asistencia.php?id=' . (int) $sesion['id'])) ?>">Lista de asistencia</a>
        <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_participacion.php?id=' . (int) $sesion['id'])) ?>">Participaciones (+1)</a>
        <?php if ($estaAbierta): ?>
            <a class="btn btn-primary" style="background:#b91c1c;border-color:#991b1b;" href="<?= e(app_url('profesor/sesion_cerrar.php?id=' . (int) $sesion['id'])) ?>">Cerrar sesión</a>
        <?php endif; ?>
        <a class="btn btn-secondary" href="<?= e(app_url('profesor/curso_detalle.php?id=' . (int) $sesion['curso_id'])) ?>">Volver al detalle del curso</a>
    </div>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
