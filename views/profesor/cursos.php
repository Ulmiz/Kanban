<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';
?>
<section class="card">
    <h1>Panel de cursos</h1>
    <p class="subtitle">
        Bienvenido, <strong><?= e((string) ($usuario['nombre'] ?? 'Profesor')) ?></strong>.
    </p>

    <div class="alert alert-ok" role="status">
        Sesión activa reconocida con el rol <strong><?= e((string) ($usuario['rol'] ?? 'PROFESOR')) ?></strong>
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
        Aquí podrás crear cursos, generar códigos de inscripción, abrir sesiones de clase y registrar asistencias y participaciones en los siguientes módulos.
    </p>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
