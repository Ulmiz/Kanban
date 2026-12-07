<?php
declare(strict_types=1);

require __DIR__ . '/../layouts/header.php';

$cursoId = (int) $curso['id'];
$estaArchivado = ((int) ($curso['archivado'] ?? 0)) === 1;
$ordenActual = (string) ($tablaOrdenada['columna'] ?? 'nombre');
$dirActual = (string) ($tablaOrdenada['direccion'] ?? 'asc');
$filas = is_array($tablaOrdenada['filas'] ?? null) ? $tablaOrdenada['filas'] : [];

$paramsBase = ['id' => $cursoId];
if ($filtroActivo) {
    if ($fechaInicioConsulta !== null) {
        $paramsBase['fecha_inicio'] = $fechaInicioConsulta;
    }
    if ($fechaFinConsulta !== null) {
        $paramsBase['fecha_fin'] = $fechaFinConsulta;
    }
}

$urlOrdenar = static function (string $col) use ($paramsBase, $ordenActual, $dirActual): string {
    $siguienteDir = ($ordenActual === $col && $dirActual === 'asc') ? 'desc' : 'asc';
    $params = $paramsBase;
    $params['orden'] = $col;
    $params['dir'] = $siguienteDir;
    return app_url('profesor/reportes.php?' . http_build_query($params));
};

$indicadorOrden = static function (string $col) use ($ordenActual, $dirActual): string {
    if ($ordenActual !== $col) {
        return '↕';
    }
    return $dirActual === 'asc' ? '▲' : '▼';
};

$paramsCsv = $paramsBase;
$paramsCsv['orden'] = $ordenActual;
$paramsCsv['dir'] = $dirActual;
$urlCsv = app_url('profesor/reportes_csv.php?' . http_build_query($paramsCsv));
$urlLimpiar = app_url('profesor/reportes.php?' . http_build_query(['id' => $cursoId]));

$sinRegistrosEnPeriodo = $filtroActivo
    && (int) $reporte['sesiones_cerradas'] === 0
    && (int) $reporte['total_participaciones'] === 0;
$sinRegistrosGenerales = !$filtroActivo
    && (int) $reporte['sesiones_cerradas'] === 0
    && (int) $reporte['total_participaciones'] === 0;
?>
<section class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
        <div>
            <h1>Reportes — <?= e((string) $curso['nombre']) ?></h1>
            <p class="subtitle" style="margin-bottom:0;">
                Dashboard de asistencia y participación · Código: <code><?= e((string) $curso['codigo_inscripcion']) ?></code>
            </p>
        </div>
        <div class="actions" style="margin-top:0;">
            <?php if ($estaArchivado): ?>
                <span class="badge" style="background:#f3f4f6;color:#374151;border-color:#d1d5db;">Archivado</span>
            <?php else: ?>
                <span class="badge" style="background:#ecfdf5;color:#065f46;border-color:#10b981;">Activo</span>
            <?php endif; ?>
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/curso_detalle.php?id=' . $cursoId)) ?>">Detalle del curso</a>
            <a class="btn btn-secondary" href="<?= e(app_url('profesor/cursos.php')) ?>">Mis cursos</a>
        </div>
    </div>

    <form method="get" action="<?= e(app_url('profesor/reportes.php')) ?>" class="filter-bar" novalidate>
        <input type="hidden" name="id" value="<?= e((string) $cursoId) ?>">
        <input type="hidden" name="orden" value="<?= e($ordenActual) ?>">
        <input type="hidden" name="dir" value="<?= e($dirActual) ?>">

        <div class="filter-field">
            <label for="fecha_inicio">Fecha inicial</label>
            <input id="fecha_inicio" name="fecha_inicio" type="date" value="<?= e($fechaInicioRaw) ?>">
        </div>

        <div class="filter-field">
            <label for="fecha_fin">Fecha final</label>
            <input id="fecha_fin" name="fecha_fin" type="date" value="<?= e($fechaFinRaw) ?>">
        </div>

        <div class="actions" style="margin-top:0;align-items:flex-end;">
            <button type="submit" class="btn btn-primary">Aplicar filtro</button>
            <a class="btn btn-secondary" href="<?= e($urlLimpiar) ?>">Limpiar filtro</a>
            <a class="btn btn-secondary" href="<?= e($urlCsv) ?>">Exportar CSV</a>
        </div>
    </form>

    <?php if ($errorFiltro !== null): ?>
        <div class="alert alert-error" role="alert">
            <strong>Filtro no aplicado:</strong> <?= e($errorFiltro) ?>
        </div>
    <?php elseif ($filtroActivo): ?>
        <div class="alert alert-info" role="status">
            Mostrando datos del periodo
            <strong><?= e($fechaInicioConsulta ?? 'inicio') ?></strong>
            al
            <strong><?= e($fechaFinConsulta ?? 'actual') ?></strong>.
            <?php if ($sinRegistrosEnPeriodo): ?>
                No existen registros en el periodo seleccionado.
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($sinRegistrosGenerales): ?>
        <div class="alert alert-info" role="status">
            Aún no hay registros de sesiones cerradas ni participaciones en este curso. Los indicadores se muestran en cero.
        </div>
    <?php endif; ?>

    <div class="kpi-grid">
        <div class="kpi-card">
            <span class="kpi-label">Promedio de asistencia</span>
            <strong class="kpi-value"><?= e(formatear_porcentaje((float) $reporte['promedio_asistencia'])) ?></strong>
            <span class="kpi-sub"><?= e((string) $reporte['total_estudiantes']) ?> estudiante(s) inscrito(s)</span>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Total de participaciones</span>
            <strong class="kpi-value"><?= e((string) $reporte['total_participaciones']) ?></strong>
            <span class="kpi-sub">Puntos netos registrados</span>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Sesiones cerradas</span>
            <strong class="kpi-value"><?= e((string) $reporte['sesiones_cerradas']) ?></strong>
            <span class="kpi-sub">Únicamente sesiones en estado CERRADA</span>
        </div>
    </div>
</section>

<section class="card" style="margin-top:1.5rem;">
    <h2>Estadísticas por estudiante</h2>
    <p class="subtitle">Haz clic en cualquier encabezado de columna para ordenar la tabla sin alterar los datos.</p>

    <?php if ($filas === []): ?>
        <div class="alert alert-info" role="status">
            No hay estudiantes inscritos en este curso para mostrar en la tabla.
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>
                        <a class="sort-link" href="<?= e($urlOrdenar('nombre')) ?>">
                            Estudiante <?= e($indicadorOrden('nombre')) ?>
                        </a>
                    </th>
                    <th>
                        <a class="sort-link" href="<?= e($urlOrdenar('porcentaje_asistencia')) ?>">
                            Porcentaje de asistencia <?= e($indicadorOrden('porcentaje_asistencia')) ?>
                        </a>
                    </th>
                    <th>
                        <a class="sort-link" href="<?= e($urlOrdenar('faltas')) ?>">
                            Faltas <?= e($indicadorOrden('faltas')) ?>
                        </a>
                    </th>
                    <th>
                        <a class="sort-link" href="<?= e($urlOrdenar('participaciones')) ?>">
                            Puntos de participación <?= e($indicadorOrden('participaciones')) ?>
                        </a>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($filas as $fila): ?>
                    <tr>
                        <td>
                            <strong><?= e((string) $fila['nombre']) ?></strong>
                            <div style="font-size:0.85rem;color:var(--muted);"><?= e((string) $fila['correo']) ?></div>
                        </td>
                        <td><span class="badge"><?= e(formatear_porcentaje((float) $fila['porcentaje_asistencia'])) ?></span></td>
                        <td><?= e((string) $fila['faltas']) ?></td>
                        <td><strong><?= e((string) $fila['participaciones']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="card" style="margin-top:1.5rem;">
    <h2>Asistencia por sesión cerrada</h2>
    <p class="subtitle">Porcentaje de asistencia calculado por fecha de sesión cerrada.</p>

    <?php if ($svgGrafico === ''): ?>
        <div class="alert alert-info" role="status">
            No existen sesiones cerradas <?= $filtroActivo ? 'en el rango de fechas seleccionado ' : '' ?>para mostrar en el gráfico.
        </div>
    <?php else: ?>
        <div class="chart-wrapper">
            <?= $svgGrafico ?>
        </div>
    <?php endif; ?>
</section>
<?php
require __DIR__ . '/../layouts/footer.php';
