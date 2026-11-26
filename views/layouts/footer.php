<?php
declare(strict_types=1);

$configFooter = cargar_config();
$debugActivo = (bool) ($configFooter['app']['debug'] ?? false);
?>
</main>
<footer class="footer">
    <span>Sistema de Gestión de Asistencias y Participación en Clases (SGAP)</span>
    <?php if ($debugActivo): ?>
        · <a href="<?= e(app_url('health.php')) ?>">Estado del entorno</a>
    <?php endif; ?>
</footer>
</body>
</html>
