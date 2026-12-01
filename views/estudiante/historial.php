<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';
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
        Aquí podrás consultar tu porcentaje de asistencia, faltas y participaciones acumuladas en los cursos donde estés inscrito.
    </p>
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
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
