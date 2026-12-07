<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$etiquetaOrigen = static function (string $origen): string {
    return match ($origen) {
        'QR' => 'Código QR',
        'MANUAL' => 'Registro manual',
        'CIERRE_AUTO' => 'Cierre automático',
        default => 'Sin registro previo',
    };
};
?>
<section class="card">
    <h1>Mi historial</h1>
    <p class="subtitle">
        Bienvenido, <strong><?= e((string) ($usuario['nombre'] ?? 'Estudiante')) ?></strong>.
    </p>

    <div class="alert alert-ok" role="status">
        Sesión activa reconocida con el rol <strong><?= e((string) ($usuario['rol'] ?? 'ESTUDIANTE')) ?></strong>
        (<?= e((string) ($usuario['correo'] ?? '')) ?>).
    </div>

    <table>
        <thead>
            <tr>
                <th>ID de cuenta</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Rol de sesión</th>
                <th>Creado en</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>#<?= e((string) ($usuario['id'] ?? '')) ?></td>
                <td><?= e((string) ($usuario['nombre'] ?? '')) ?></td>
                <td><?= e((string) ($usuario['correo'] ?? '')) ?></td>
                <td><span class="badge"><?= e((string) ($usuario['rol'] ?? '')) ?></span></td>
                <td><?= e((string) ($usuario['creado_en'] ?? '')) ?></td>
            </tr>
        </tbody>
    </table>

    <p style="margin-top: 1rem;">
        Consulta tus estadísticas personales de asistencia y participación por curso en modo solo lectura.
    </p>
</section>

<section class="card" style="margin-top: 1.5rem;">
    <h2>Historial y estadísticas por curso</h2>

    <?php if (empty($cursosInscritos) || $cursoSeleccionado === null): ?>
        <div class="alert alert-info" role="status">
            Aún no estás inscrito en ningún curso. Ingresa un código de inscripción abajo para consultar tu historial.
        </div>
    <?php else: ?>
        <form method="get" action="<?= e(app_url('estudiante/historial.php')) ?>" class="filter-bar">
            <div class="filter-field" style="flex:2 1 280px;">
                <label for="curso_id">Curso inscrito</label>
                <select id="curso_id" name="curso_id">
                    <?php foreach ($cursosInscritos as $cursoItem): ?>
                        <?php $idItem = (int) $cursoItem['id']; ?>
                        <option value="<?= e((string) $idItem) ?>" <?= $idItem === (int) $cursoSeleccionado['id'] ? 'selected' : '' ?>>
                            <?= e((string) $cursoItem['nombre']) ?> (<?= e((string) $cursoItem['codigo_inscripcion']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="actions" style="margin-top:0;">
                <button type="submit" class="btn btn-primary">Consultar historial</button>
            </div>
        </form>

        <p class="subtitle" style="margin-bottom:0.5rem;">
            Curso seleccionado: <strong><?= e((string) $cursoSeleccionado['nombre']) ?></strong>
            · Profesor: <?= e((string) $cursoSeleccionado['profesor_nombre']) ?>
            · Sesiones cerradas: <strong><?= e((string) $sesionesCerradasCurso) ?></strong>
        </p>

        <div class="kpi-grid">
            <div class="kpi-card">
                <span class="kpi-label">Porcentaje de asistencia</span>
                <strong class="kpi-value"><?= e(formatear_porcentaje((float) ($estadisticasCurso['porcentaje_asistencia'] ?? 0.0))) ?></strong>
                <span class="kpi-sub">Sobre <?= e((string) $sesionesCerradasCurso) ?> sesión(es) cerrada(s)</span>
            </div>
            <div class="kpi-card">
                <span class="kpi-label">Asistencias</span>
                <strong class="kpi-value"><?= e((string) ($estadisticasCurso['asistencias'] ?? 0)) ?></strong>
                <span class="kpi-sub">Sesiones con presencia</span>
            </div>
            <div class="kpi-card">
                <span class="kpi-label">Faltas</span>
                <strong class="kpi-value"><?= e((string) ($estadisticasCurso['faltas'] ?? 0)) ?></strong>
                <span class="kpi-sub">Sesiones cerradas sin asistencia</span>
            </div>
            <div class="kpi-card">
                <span class="kpi-label">Puntos de participación</span>
                <strong class="kpi-value"><?= e((string) ($estadisticasCurso['participaciones'] ?? 0)) ?></strong>
                <span class="kpi-sub">Acumulados en este curso</span>
            </div>
        </div>

        <h3 style="margin-top:1.5rem;margin-bottom:0.5rem;">Sesiones cerradas del curso (solo lectura)</h3>

        <?php if (empty($historialSesiones)): ?>
            <div class="alert alert-info" role="status">
                Aún no existen registros de sesiones cerradas en este curso. Tus estadísticas se actualizarán cuando el profesor cierre sesiones.
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Fecha de sesión</th>
                        <th>Estado de asistencia</th>
                        <th>Registro</th>
                        <th>Participaciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historialSesiones as $fila): ?>
                        <?php $presente = ((string) $fila['estado']) === 'PRESENTE'; ?>
                        <tr>
                            <td><?= e((string) $fila['fecha']) ?></td>
                            <td>
                                <?php if ($presente): ?>
                                    <span class="badge" style="background:#ecfdf5;color:#065f46;border-color:#10b981;">PRESENTE</span>
                                <?php else: ?>
                                    <span class="badge" style="background:#fef2f2;color:#991b1b;border-color:#fca5a5;">AUSENTE</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($etiquetaOrigen((string) $fila['origen'])) ?></td>
                            <td><strong><?= e((string) $fila['participaciones']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="card" style="margin-top: 1.5rem;">
    <h2>Inscribirse a un curso</h2>
    <p class="subtitle">Ingresa el código de inscripción proporcionado por tu profesor.</p>

    <form method="post" action="<?= e(app_url('estudiante/inscribirse.php')) ?>" novalidate>
        <div class="form-group">
            <label for="codigo_inscripcion">Código de inscripción</label>
            <input
                id="codigo_inscripcion"
                name="codigo_inscripcion"
                type="text"
                maxlength="16"
                placeholder="Ej. ABC12345"
                required
            >
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Inscribirse</button>
        </div>
    </form>
</section>

<section class="card" style="margin-top: 1.5rem;">
    <h2>Mis cursos inscritos</h2>

    <?php if (empty($cursosInscritos)): ?>
        <p class="subtitle">Aún no estás inscrito en ningún curso.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Curso</th>
                    <th>Código</th>
                    <th>Profesor</th>
                    <th>Estado</th>
                    <th>Fecha de inscripción</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cursosInscritos as $curso): ?>
                    <?php $estaArchivado = ((int) ($curso['archivado'] ?? 0)) === 1; ?>
                    <tr>
                        <td><?= e((string) $curso['nombre']) ?></td>
                        <td><code><?= e((string) $curso['codigo_inscripcion']) ?></code></td>
                        <td><?= e((string) $curso['profesor_nombre']) ?></td>
                        <td>
                            <?php if ($estaArchivado): ?>
                                <span class="badge" style="background:#f3f4f6;color:#374151;border-color:#d1d5db;">Archivado</span>
                            <?php else: ?>
                                <span class="badge" style="background:#ecfdf5;color:#065f46;border-color:#10b981;">Activo</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e((string) $curso['inscrito_en']) ?></td>
                        <td>
                            <a class="btn btn-secondary" href="<?= e(app_url('estudiante/historial.php?curso_id=' . (int) $curso['id'])) ?>">Ver historial</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
