<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$estaAbierta = ((string) ($sesion['estado'] ?? '')) === 'ABIERTA';
$tieneTokenPrevio = !empty($sesion['qr_token']);
?>
<section class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
        <div>
            <h1>Código QR de asistencia</h1>
            <p class="subtitle">
                Curso: <strong><?= e((string) ($sesion['curso_nombre'] ?? '')) ?></strong>
                (<code><?= e((string) ($sesion['curso_codigo'] ?? '')) ?></code>) ·
                Sesión <strong>#<?= e((string) $sesion['id']) ?></strong> (fecha: <strong><?= e((string) $sesion['fecha']) ?></strong>)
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

    <?php if ($errorQr !== null): ?>
        <div class="alert alert-error" role="alert">
            <?= e($errorQr) ?>
        </div>
    <?php endif; ?>

    <?php if (!$estaAbierta): ?>
        <div class="alert alert-error" role="note">
            Esta sesión se encuentra <strong>CERRADA</strong>; el código QR dejó de funcionar y no es posible generar ni renovar nuevos códigos.
        </div>
    <?php elseif ($qrActivo && $svgQr !== null && $urlQr !== null): ?>
        <div style="display:flex;flex-direction:column;align-items:center;gap:0.9rem;padding:1.25rem;margin:1rem 0;border:1px solid #d1d5db;border-radius:8px;background:#ffffff;">
            <div>
                <?= $svgQr ?>
            </div>
            <p style="margin:0;text-align:center;">
                <strong>Vence el:</strong> <?= e((string) ($sesion['qr_expira_en'] ?? '')) ?> (vigencia de 15 minutos)
            </p>
            <p style="margin:0;text-align:center;word-break:break-all;font-size:0.9rem;">
                Enlace de asistencia: <a href="<?= e($urlQr) ?>"><?= e($urlQr) ?></a>
            </p>
        </div>

        <form method="post" action="<?= e(app_url('profesor/sesion_qr.php?id=' . (int) $sesion['id'])) ?>">
            <input type="hidden" name="id" value="<?= e((string) $sesion['id']) ?>">
            <div class="actions">
                <button type="submit" class="btn btn-primary">Renovar código QR</button>
                <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_asistencia.php?id=' . (int) $sesion['id'])) ?>">Lista de asistencia</a>
                <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_detalle.php?id=' . (int) $sesion['id'])) ?>">Volver a la sesión</a>
            </div>
        </form>
    <?php else: ?>
        <?php if ($tieneTokenPrevio): ?>
            <div class="alert alert-error" role="status">
                El código QR generado anteriormente ya venció (<code><?= e((string) ($sesion['qr_expira_en'] ?? '')) ?></code>). Renueva el código para permitir nuevos escaneos.
            </div>
        <?php else: ?>
            <div class="alert alert-warn" role="status">
                Aún no se ha generado un código QR activo para esta sesión abierta. Genera uno con vigencia de 15 minutos.
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(app_url('profesor/sesion_qr.php?id=' . (int) $sesion['id'])) ?>">
            <input type="hidden" name="id" value="<?= e((string) $sesion['id']) ?>">
            <div class="actions">
                <button type="submit" class="btn btn-primary"><?= $tieneTokenPrevio ? 'Renovar código QR' : 'Generar código QR' ?></button>
                <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_asistencia.php?id=' . (int) $sesion['id'])) ?>">Lista de asistencia</a>
                <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_detalle.php?id=' . (int) $sesion['id'])) ?>">Volver a la sesión</a>
            </div>
        </form>
    <?php endif; ?>

    <?php if (!$estaAbierta): ?>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_asistencia.php?id=' . (int) $sesion['id'])) ?>">Lista de asistencia</a>
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_detalle.php?id=' . (int) $sesion['id'])) ?>">Volver a la sesión</a>
        </div>
    <?php endif; ?>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
