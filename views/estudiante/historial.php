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
<?php
require __DIR__ . '/../layouts/footer.php';
