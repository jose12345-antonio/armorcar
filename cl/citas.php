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

cl_render_portal_start('Citas', 'citas', $user, $profile, $counts);
cl_render_page_header(
    'Mis citas',
    'Agenda e historial de atenciones',
    'Consulta cada cita vinculada a tus vehiculos, con fecha, taller, plan de mantenimiento y estado del servicio.'
);
?>

<section class="panel">
    <div class="panel-header">
        <h2>Listado de citas</h2>
        <p>Vista completa del movimiento de tus atenciones, tanto futuras como historicas.</p>
    </div>
    <div class="panel-body">
        <?php if ($appointments === []): ?>
            <div class="empty">No existen citas relacionadas con este cliente.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Vehiculo</th>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Taller</th>
                            <th>Plan</th>
                            <th>Estado</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td>#<?php echo (int) $appointment['id_citas']; ?></td>
                                <td>
                                    <strong><?php echo cl_escape((string) ($appointment['codigo_armorcar'] ?? 'Sin codigo')); ?></strong><br>
                                    <span class="muted"><?php echo cl_escape((string) ($appointment['placa'] ?? 'Sin placa')); ?></span>
                                </td>
                                <td><?php echo cl_escape((string) ($appointment['fecha'] ?? '')); ?></td>
                                <td><?php echo cl_escape((string) ($appointment['hora'] ?? '')); ?></td>
                                <td><?php echo cl_escape((string) ($appointment['taller_nombre'] ?? 'Por confirmar')); ?></td>
                                <td><?php echo cl_escape((string) ($appointment['plan_nombre'] ?? 'Sin plan')); ?></td>
                                <td><span class="pill"><?php echo cl_escape((string) ($appointment['status'] ?? '')); ?></span></td>
                                <td><?php echo cl_escape((string) ($appointment['motivo_cita'] ?? 'Sin detalle')); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php cl_render_portal_end(); ?>
