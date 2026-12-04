<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$ok = ($resultado['ok'] ?? false) === true;
$yaRegistrada = !empty($resultado['ya_registrada']);
$sesionInfo = is_array($resultado['sesion'] ?? null) ? $resultado['sesion'] : null;
$asistenciaInfo = is_array($resultado['asistencia'] ?? null) ? $resultado['asistencia'] : null;
?>
<section class="card card-narrow">
    <h1>Registro de asistencia mediante QR</h1>
    <p class="subtitle">
        Estudiante: <strong><?= e((string) ($usuario['nombre'] ?? '')) ?></strong>
        (<?= e((string) ($usuario['correo'] ?? '')) ?>)
    </p>

    <?php if ($ok && !$yaRegistrada): ?>
        <div class="alert alert-ok" role="status">
            <?= e((string) ($resultado['mensaje'] ?? 'Asistencia registrada correctamente como PRESENTE.')) ?>
        </div>
    <?php elseif ($ok && $yaRegistrada): ?>
        <div class="alert alert-warn" role="status">
            <?= e((string) ($resultado['mensaje'] ?? 'Tu asistencia ya está registrada en esta sesión.')) ?>
        </div>
    <?php else: ?>
        <div class="alert alert-error" role="alert">
            <?= e((string) ($resultado['error'] ?? 'No se pudo registrar la asistencia.')) ?>
        </div>
    <?php endif; ?>

    <?php if ($sesionInfo !== null): ?>
        <table>
            <tbody>
                <tr>
                    <th style="width:180px;">Curso</th>
                    <td><?= e((string) ($sesionInfo['curso_nombre'] ?? '')) ?> (<code><?= e((string) ($sesionInfo['curso_codigo'] ?? '')) ?></code>)</td>
                </tr>
                <tr>
                    <th>Sesión</th>
                    <td>#<?= e((string) ($sesionInfo['id'] ?? '')) ?> · Fecha: <?= e((string) ($sesionInfo['fecha'] ?? '')) ?></td>
                </tr>
                <?php if ($asistenciaInfo !== null): ?>
                    <tr>
                        <th>Estado registrado</th>
                        <td><strong><?= e((string) ($asistenciaInfo['estado'] ?? '')) ?></strong> (origen: <code><?= e((string) ($asistenciaInfo['origen'] ?? '')) ?></code>)</td>
                    </tr>
                    <tr>
                        <th>Fecha y hora</th>
                        <td><?= e((string) ($asistenciaInfo['actualizado_en'] ?? $asistenciaInfo['registrado_en'] ?? '')) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="actions">
        <a class="btn btn-primary" href="<?= e(app_url('estudiante/historial.php')) ?>">Ir a mi historial</a>
    </div>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
