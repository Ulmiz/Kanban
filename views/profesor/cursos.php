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

    <p>
        Aquí podrás crear cursos, generar códigos de inscripción, abrir sesiones de clase y registrar asistencias y participaciones en los siguientes módulos.
    </p>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
