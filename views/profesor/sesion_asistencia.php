<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$estaAbierta = ((string) ($sesion['estado'] ?? '')) === 'ABIERTA';
?>
<section class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
        <div>
            <h1>Lista de asistencia</h1>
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

    <?php if ($errorGuardado !== null): ?>
        <div class="alert alert-error" role="alert">
            <?= e($errorGuardado) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($listaAsistencia)): ?>
        <div class="alert alert-warn" role="status">
            Este curso aún no tiene estudiantes inscritos.
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_qr.php?id=' . (int) $sesion['id'])) ?>">Código QR de asistencia</a>
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_detalle.php?id=' . (int) $sesion['id'])) ?>">Volver a la sesión</a>
        </div>
    <?php else: ?>
        <form method="post" action="<?= e(app_url('profesor/sesion_asistencia.php?id=' . (int) $sesion['id'])) ?>">
            <input type="hidden" name="id" value="<?= e((string) $sesion['id']) ?>">

            <table>
                <thead>
                    <tr>
                        <th>Estudiante</th>
                        <th>Correo</th>
                        <th>Estado actual</th>
                        <th>Origen</th>
                        <th>Registro / Corrección</th>
                        <th>Marcar manualmente</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listaAsistencia as $fila): ?>
                        <?php
                        $estId = (int) $fila['estudiante_id'];
                        $estado = $fila['estado'];
                        $origen = $fila['origen'];
                        $fechaReg = $fila['actualizado_en'] ?? $fila['registrado_en'];
                        ?>
                        <tr>
                            <td><?= e((string) $fila['nombre']) ?></td>
                            <td><?= e((string) $fila['correo']) ?></td>
                            <td>
                                <?php if ($estado === 'PRESENTE'): ?>
                                    <span class="badge" style="background:#ecfdf5;color:#065f46;border-color:#10b981;">PRESENTE</span>
                                <?php elseif ($estado === 'AUSENTE'): ?>
                                    <span class="badge" style="background:#fef2f2;color:#991b1b;border-color:#ef4444;">AUSENTE</span>
                                <?php else: ?>
                                    <span class="badge" style="background:#f3f4f6;color:#374151;border-color:#d1d5db;">Sin registro</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($origen !== null): ?>
                                    <code><?= e((string) $origen) ?></code>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?= $fechaReg !== null ? e((string) $fechaReg) : '—' ?></td>
                            <td>
                                <label style="margin-right:0.75rem;display:inline-flex;align-items:center;gap:0.25rem;cursor:pointer;">
                                    <input
                                        type="radio"
                                        name="asistencia[<?= e((string) $estId) ?>]"
                                        value="PRESENTE"
                                        <?= $estado === 'PRESENTE' ? 'checked' : '' ?>
                                    >
                                    Presente
                                </label>
                                <label style="display:inline-flex;align-items:center;gap:0.25rem;cursor:pointer;">
                                    <input
                                        type="radio"
                                        name="asistencia[<?= e((string) $estId) ?>]"
                                        value="AUSENTE"
                                        <?= $estado === 'AUSENTE' ? 'checked' : '' ?>
                                    >
                                    Ausente
                                </label>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Guardar asistencia</button>
                <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_qr.php?id=' . (int) $sesion['id'])) ?>">Código QR de asistencia</a>
                <a class="btn btn-secondary" href="<?= e(app_url('profesor/sesion_detalle.php?id=' . (int) $sesion['id'])) ?>">Volver a la sesión</a>
            </div>
        </form>
    <?php endif; ?>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
