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

$activeProjects = 0;
$completedProjects = 0;
$totalProgress = 0.0;
foreach ($projects as $project) {
    $progress = (float) ($project['progreso'] ?? 0);
    $totalProgress += $progress;
    if ($progress >= 100) {
        $completedProjects++;
    } else {
        $activeProjects++;
    }
}
$averageProgress = count($projects) > 0 ? round($totalProgress / count($projects), 1) : 0.0;

$statusBuckets = [
    'Agendadas' => 0,
    'En proceso' => 0,
    'Entregadas' => 0,
    'Otras' => 0,
];
$nextAppointment = null;
foreach ($appointments as $appointment) {
    $status = strtoupper(trim((string) ($appointment['status'] ?? '')));
    if (in_array($status, ['AGENDADO', 'AGENDADA'], true)) {
        $statusBuckets['Agendadas']++;
        if ($nextAppointment === null) {
            $nextAppointment = $appointment;
        }
    } elseif (in_array($status, ['INGRESADO', 'EN PROCESO', 'PROCESO'], true)) {
        $statusBuckets['En proceso']++;
    } elseif (in_array($status, ['ENTREGADO', 'FINALIZADO'], true)) {
        $statusBuckets['Entregadas']++;
    } else {
        $statusBuckets['Otras']++;
    }
}

$maxStatus = max(1, ...array_values($statusBuckets));
$topProjects = array_slice($projects, 0, 4);

cl_render_portal_start('Dashboard', 'dashboard', $user, $profile, $counts);
cl_render_page_header(
    'Portal del cliente',
    'Resumen general de tu servicio',
    'Consulta en una sola vista el estado de tus vehiculos, citas y proyectos con avances visuales y seguimiento actualizado.'
);
?>

<section class="dashboard-grid">
    <article class="stat-card highlight-card">
        <span class="kpi-label">Avance promedio</span>
        <div class="stat-main">
            <div class="kpi-value"><?php echo number_format($averageProgress, 1); ?>%</div>
            <div class="ring-progress" style="--progress: <?php echo max(0, min(100, $averageProgress)); ?>;">
                <span><?php echo (int) round($averageProgress); ?>%</span>
            </div>
        </div>
        <p>Promedio de ejecucion de los proyectos vinculados a tus vehiculos.</p>
    </article>

    <article class="stat-card">
        <span class="kpi-label">Vehiculos registrados</span>
        <div class="kpi-value"><?php echo count($vehicles); ?></div>
        <p>Unidades activas asociadas a tu cuenta para seguimiento.</p>
    </article>

    <article class="stat-card">
        <span class="kpi-label">Citas registradas</span>
        <div class="kpi-value"><?php echo count($appointments); ?></div>
        <p>Agenda historica y futuras atenciones visibles en el portal.</p>
    </article>

    <article class="stat-card">
        <span class="kpi-label">Proyectos activos</span>
        <div class="kpi-value"><?php echo $activeProjects; ?></div>
        <p><?php echo $completedProjects; ?> proyecto(s) ya figuran como completados.</p>
    </article>
</section>

<section class="analytics-grid">
    <article class="panel">
        <div class="panel-header">
            <h2>Estado de citas</h2>
            <p>Distribucion actual de las atenciones relacionadas con tu cuenta.</p>
        </div>
        <div class="panel-body">
            <div class="chart-bars">
                <?php foreach ($statusBuckets as $label => $value): ?>
                    <div class="chart-row">
                        <div class="chart-label">
                            <strong><?php echo cl_escape($label); ?></strong>
                            <span><?php echo $value; ?></span>
                        </div>
                        <div class="chart-track">
                            <div class="chart-fill" style="width:<?php echo ($value / $maxStatus) * 100; ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </article>

    <article class="panel">
        <div class="panel-header">
            <h2>Proxima atencion</h2>
            <p>Tu siguiente cita programada con la informacion mas importante.</p>
        </div>
        <div class="panel-body">
            <?php if ($nextAppointment !== null): ?>
                <div class="spotlight-card">
                    <span class="pill"><?php echo cl_escape((string) ($nextAppointment['status'] ?? '')); ?></span>
                    <h3><?php echo cl_escape((string) ($nextAppointment['codigo_armorcar'] ?? 'Sin codigo')); ?></h3>
                    <p><?php echo cl_escape((string) ($nextAppointment['placa'] ?? 'Sin placa')); ?> · <?php echo cl_escape((string) ($nextAppointment['taller_nombre'] ?? 'Taller por confirmar')); ?></p>
                    <div class="meta-list">
                        <div><span>Fecha</span><strong><?php echo cl_escape((string) ($nextAppointment['fecha'] ?? '')); ?></strong></div>
                        <div><span>Hora</span><strong><?php echo cl_escape((string) ($nextAppointment['hora'] ?? '')); ?></strong></div>
                        <div><span>Plan</span><strong><?php echo cl_escape((string) ($nextAppointment['plan_nombre'] ?? 'Sin plan')); ?></strong></div>
                        <div><span>Motivo</span><strong><?php echo cl_escape((string) ($nextAppointment['motivo_cita'] ?? 'Sin detalle')); ?></strong></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty">No hay citas agendadas por el momento.</div>
            <?php endif; ?>
        </div>
    </article>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>Avance de proyectos</h2>
        <p>Monitoreo visual de los proyectos mas recientes para que identifiques rapido su nivel de cumplimiento.</p>
    </div>
    <div class="panel-body">
        <?php if ($topProjects === []): ?>
            <div class="empty">Todavia no hay proyectos asociados a tus citas.</div>
        <?php else: ?>
            <div class="progress-summary-grid">
                <?php foreach ($topProjects as $project): ?>
                    <article class="progress-summary-card">
                        <div class="progress-summary-head">
                            <div>
                                <span class="kpi-label">Proyecto #<?php echo (int) $project['id_proyecto']; ?></span>
                                <h3><?php echo cl_escape((string) (($project['plantilla_nombre'] ?? '') !== '' ? $project['plantilla_nombre'] : 'Proyecto de servicio')); ?></h3>
                            </div>
                            <span class="pill"><?php echo cl_escape((string) ($project['codigo_armorcar'] ?? 'Sin codigo')); ?></span>
                        </div>
                        <div class="progress-track large">
                            <div class="progress-bar" style="width:<?php echo max(0, min(100, (float) $project['progreso'])); ?>%;"></div>
                        </div>
                        <div class="summary-metrics">
                            <div>
                                <span>Avance</span>
                                <strong><?php echo number_format((float) $project['progreso'], 1); ?>%</strong>
                            </div>
                            <div>
                                <span>Placa</span>
                                <strong><?php echo cl_escape((string) ($project['placa'] ?? '-')); ?></strong>
                            </div>
                            <div>
                                <span>Actualizado</span>
                                <strong><?php echo cl_escape((string) ($project['updated_at'] ?? '')); ?></strong>
                            </div>
                        </div>
                        <a class="btn btn-primary" href="proyecto.php?id=<?php echo (int) $project['id_proyecto']; ?>" target="_blank" rel="noopener noreferrer">Ver detalle</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="quick-links-grid">
    <a class="quick-link-card" href="vehiculos.php">
        <span class="kpi-label">Vista dedicada</span>
        <h3>Vehiculos</h3>
        <p>Revisa ficha, placa, codigo Armorcar y datos del blindaje.</p>
    </a>
    <a class="quick-link-card" href="citas.php">
        <span class="kpi-label">Agenda</span>
        <h3>Citas</h3>
        <p>Consulta el historial y el estado actual de cada atencion.</p>
    </a>
    <a class="quick-link-card" href="proyectos.php">
        <span class="kpi-label">Seguimiento</span>
        <h3>Proyectos</h3>
        <p>Ingresa al detalle de hitos, tareas y evidencias cargadas.</p>
    </a>
</section>

<?php cl_render_portal_end(); ?>
