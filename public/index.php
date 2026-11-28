<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers/response.php';

// Cuando login.php exista (Módulo 1), este punto de entrada delegará al flujo de autenticación.
if (is_file(__DIR__ . '/login.php')) {
    redirigir('login.php');
}

$tituloPagina = 'Inicio SDD';
require __DIR__ . '/../views/layouts/header.php';
?>
<section class="card">
    <h1>SGAP listo para construir con SDD</h1>
    <p class="subtitle">
        La estructura Specification-Driven Development y los helpers base ya están instalados.
    </p>
    <div class="alert alert-warn">
        <strong>Siguiente paso recomendado:</strong> ejecuta el diagnóstico del entorno y luego pide a tu agente Gemini implementar la <strong>Subtarea 1.1</strong> siguiendo <code>GEMINI.md</code> y <code>specs/prompts-gemini.md</code>.
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="<?= e(app_url('health.php')) ?>">Revisar estado del entorno</a>
        <?php if (is_file(__DIR__ . '/registro.php')): ?>
            <a class="btn btn-secondary" href="<?= e(app_url('registro.php')) ?>">Ir al registro de estudiantes</a>
        <?php endif; ?>
    </div>
</section>
<?php
require __DIR__ . '/../views/layouts/footer.php';
