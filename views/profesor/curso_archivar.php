<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';
?>
<section class="card">
    <h1>Archivar curso</h1>
    <p class="subtitle">
        Confirma si deseas archivar el curso <strong><?= e((string) $curso['nombre']) ?></strong>.
    </p>

    <div class="alert alert-error" role="note" style="background:#fffbeb;color:#92400e;border-color:#f59e0b;">
        Al confirmar el archivado, el curso no se eliminará y conservará su código de inscripción
        (<code><?= e((string) $curso['codigo_inscripcion']) ?></code>) junto con sus registros previos,
        pero quedará bloqueado para nuevas inscripciones y nuevas sesiones.
    </div>

    <form method="post" action="<?= e(app_url('profesor/curso_archivar.php?id=' . (int) $curso['id'])) ?>">
        <input type="hidden" name="id" value="<?= e((string) $curso['id']) ?>">

        <div class="actions">
            <button type="submit" class="btn btn-primary" style="background:#b91c1c;border-color:#991b1b;">Confirmar archivado</button>
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/curso_detalle.php?id=' . (int) $curso['id'])) ?>">Cancelar</a>
        </div>
    </form>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
