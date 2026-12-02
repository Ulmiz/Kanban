<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$yaCerrada = ((string) ($sesion['estado'] ?? '')) === 'CERRADA';
?>
<section class="card">
    <h1>Cerrar sesión de clase</h1>
    <p class="subtitle">
        Sesión <strong>#<?= e((string) $sesion['id']) ?></strong> del curso
        <strong><?= e((string) ($sesion['curso_nombre'] ?? '')) ?></strong>
        (fecha: <strong><?= e((string) $sesion['fecha']) ?></strong>, estado actual: <strong><?= e((string) $sesion['estado']) ?></strong>).
    </p>

    <?php if ($yaCerrada): ?>
        <div class="alert alert-warn" role="status">
            Esta sesión ya se encuentra en estado <strong>CERRADA</strong>. Al confirmar, se conservarán intactos su estado y su información previa.
        </div>
    <?php else: ?>
        <div class="alert alert-error" role="note" style="background:#fffbeb;color:#92400e;border-color:#f59e0b;">
            Al confirmar el cierre, la sesión cambiará su estado a <strong>CERRADA</strong> y conservará toda su fecha e información registrada para futuras consultas.
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('profesor/sesion_cerrar.php?id=' . (int) $sesion['id'])) ?>">
        <input type="hidden" name="id" value="<?= e((string) $sesion['id']) ?>">

        <div class="actions">
            <button type="submit" class="btn btn-primary" style="background:#b91c1c;border-color:#991b1b;">Confirmar cierre</button>
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_detalle.php?id=' . (int) $sesion['id'])) ?>">Cancelar</a>
        </div>
    </form>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
