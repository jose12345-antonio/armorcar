<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = cl_require_login();
$profile = cl_fetch_client_profile((int) $user['id_cliente']);
$vehicles = cl_fetch_vehicles((int) $user['id_cliente']);
$appointments = cl_fetch_appointments((int) $user['id_cliente']);
$projects = cl_fetch_projects((int) $user['id_cliente']);

$counts = [
    'dashboard' => 1,
    'vehiculos' => count($vehicles),
    'citas' => count($appointments),
    'proyectos' => count($projects),
];

cl_render_portal_start('Proyectos', 'proyectos', $user, $profile, $counts);
cl_render_page_header(
    'Mis proyectos',
    'Seguimiento detallado de proyectos',
    'Accede al estado de ejecucion de cada proyecto vinculado a tus citas y entra al detalle para revisar hitos, tareas y evidencias.'
);
?>

<section class="panel">
    <div class="panel-header">
        <h2>Listado de proyectos</h2>
        <p>Cada tarjeta resume el porcentaje de avance, el vehiculo asociado y el ultimo movimiento registrado.</p>
    </div>
    <div class="panel-body">
        <?php if ($projects === []): ?>
            <div class="empty">No hay proyectos asociados a tus citas todavia.</div>
        <?php else: ?>
            <div class="project-grid">
                <?php foreach ($projects as $project): ?>
                    <article class="project-card">
                        <div class="card-content">
                            <div class="progress-summary-head">
                                <div>
                                    <span class="kpi-label">Proyecto #<?php echo (int) $project['id_proyecto']; ?></span>
                                    <h3 class="card-title"><?php echo cl_escape((string) (($project['plantilla_nombre'] ?? '') !== '' ? $project['plantilla_nombre'] : 'Proyecto de servicio')); ?></h3>
                                </div>
                                <span class="pill"><?php echo cl_escape((string) ($project['codigo_armorcar'] ?? 'Sin codigo')); ?></span>
                            </div>
                            <p class="muted"><?php echo cl_escape((string) ($project['motivo_cita'] ?? 'Seguimiento general del servicio')); ?></p>
                            <div class="progress-track large">
                                <div class="progress-bar" style="width:<?php echo max(0, min(100, (float) $project['progreso'])); ?>%;"></div>
                            </div>
                            <div class="summary-metrics">
                                <div><span>Avance</span><strong><?php echo number_format((float) $project['progreso'], 1); ?>%</strong></div>
                                <div><span>Placa</span><strong><?php echo cl_escape((string) ($project['placa'] ?? '-')); ?></strong></div>
                                <div><span>Actualizado</span><strong><?php echo cl_escape((string) ($project['updated_at'] ?? '')); ?></strong></div>
                            </div>
                            <div style="margin-top:16px;">
                                <a class="btn btn-primary" href="proyecto.php?id=<?php echo (int) $project['id_proyecto']; ?>" target="_blank" rel="noopener noreferrer">Ver detalle</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php cl_render_portal_end(); ?>
