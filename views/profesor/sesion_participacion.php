<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$estaAbierta = ((string) ($sesion['estado'] ?? '')) === 'ABIERTA';
?>
<section class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
        <div>
            <h1>Participaciones de la sesión</h1>
            <p class="subtitle">
                Curso: <strong><?= e((string) ($sesion['curso_nombre'] ?? '')) ?></strong>
                (<code><?= e((string) ($sesion['curso_codigo'] ?? '')) ?></code>) ·
                Sesión <strong>#<?= e((string) $sesion['id']) ?></strong> (fecha: <strong><?= e((string) $sesion['fecha']) ?></strong>) ·
                Total en sesión: <strong><?= e((string) ($totalSesion ?? 0)) ?></strong>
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

    <?php if ($errorOperacion !== null): ?>
        <div class="alert alert-error" role="alert">
            <?= e($errorOperacion) ?>
        </div>
    <?php endif; ?>

    <?php if (!$estaAbierta): ?>
        <div class="alert alert-warn" role="note">
            Esta sesión se encuentra <strong>CERRADA</strong>. No es posible registrar ni deshacer participaciones; los contadores permanecen en modo solo consulta.
        </div>
    <?php endif; ?>

    <?php if (empty($listaParticipaciones)): ?>
        <div class="alert alert-warn" role="status">
            Este curso aún no tiene estudiantes inscritos.
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Estudiante</th>
                    <th>Correo</th>
                    <th>Participaciones</th>
                    <th>Última intervención</th>
                    <?php if ($estaAbierta): ?>
                        <th>Acciones</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listaParticipaciones as $fila): ?>
                    <?php
                    $estId = (int) $fila['estudiante_id'];
                    $totalEst = (int) $fila['total_participaciones'];
                    $ultimaEn = $fila['ultima_en'] ?? null;
                    ?>
                    <tr>
                        <td><?= e((string) $fila['nombre']) ?></td>
                        <td><?= e((string) $fila['correo']) ?></td>
                        <td>
                            <span class="badge" style="background:#eff6ff;color:#1e3a8a;border-color:#93c5fd;">
                                <?= e((string) $totalEst) ?>
                            </span>
                        </td>
                        <td><?= $ultimaEn !== null ? e((string) $ultimaEn) : '—' ?></td>
                        <?php if ($estaAbierta): ?>
                            <td>
                                <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
                                    <form method="post" action="<?= e(app_url('profesor/sesion_participacion.php?id=' . (int) $sesion['id'])) ?>" style="margin:0;">
                                        <input type="hidden" name="id" value="<?= e((string) $sesion['id']) ?>">
                                        <input type="hidden" name="estudiante_id" value="<?= e((string) $estId) ?>">
                                        <input type="hidden" name="accion" value="sumar">
                                        <button type="submit" class="btn btn-primary">+1</button>
                                    </form>
                                    <form method="post" action="<?= e(app_url('profesor/sesion_participacion.php?id=' . (int) $sesion['id'])) ?>" style="margin:0;">
                                        <input type="hidden" name="id" value="<?= e((string) $sesion['id']) ?>">
                                        <input type="hidden" name="estudiante_id" value="<?= e((string) $estId) ?>">
                                        <input type="hidden" name="accion" value="deshacer">
                                        <button type="submit" class="btn btn-secondary">Deshacer último +1</button>
                                    </form>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="actions">
        <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_asistencia.php?id=' . (int) $sesion['id'])) ?>">Lista de asistencia</a>
        <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_qr.php?id=' . (int) $sesion['id'])) ?>">Código QR de asistencia</a>
        <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_detalle.php?id=' . (int) $sesion['id'])) ?>">Volver a la sesión</a>
    </div>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
