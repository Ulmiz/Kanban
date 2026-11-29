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

    <p>
        Aquí podrás consultar tu porcentaje de asistencia, faltas y participaciones acumuladas en los cursos donde estés inscrito.
    </p>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
