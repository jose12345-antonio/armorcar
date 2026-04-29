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

cl_render_portal_start('Vehiculos', 'vehiculos', $user, $profile, $counts);
cl_render_page_header(
    'Mis vehiculos',
    'Vehiculos registrados en tu cuenta',
    'Encuentra aqui la ficha visual de cada vehiculo con su placa, codigo Armorcar y datos principales del servicio.'
);
?>

<section class="panel">
    <div class="panel-header">
        <h2>Listado visual</h2>
        <p>Si un vehiculo no tiene fotografia cargada, veras una imagen neutra por defecto para mantener la vista clara y uniforme.</p>
    </div>
    <div class="panel-body">
        <?php if ($vehicles === []): ?>
            <div class="empty">Todavia no hay vehiculos asociados a este cliente.</div>
        <?php else: ?>
            <div class="vehicle-grid">
                <?php foreach ($vehicles as $vehicle): ?>
                    <article class="vehicle-card">
                        <div class="thumb">
                            <img src="<?php echo cl_escape(cl_vehicle_image_url($vehicle)); ?>" alt="Vehiculo">
                        </div>
                        <div class="card-content">
                            <h3 class="card-title"><?php echo cl_escape(trim(((string) ($vehicle['marca_nombre'] ?? '')) . ' ' . ((string) ($vehicle['modelo_nombre'] ?? '')))); ?></h3>
                            <span class="pill"><?php echo cl_escape((string) ($vehicle['codigo_armorcar'] ?? 'Sin codigo')); ?></span>
                            <div class="meta-list">
                                <div><span>Placa</span><strong><?php echo cl_escape((string) ($vehicle['placa'] ?? '-')); ?></strong></div>
                                <div><span>Anio</span><strong><?php echo cl_escape((string) ($vehicle['anio'] ?? '-')); ?></strong></div>
                                <div><span>Color</span><strong><?php echo cl_escape((string) ($vehicle['color'] ?? '-')); ?></strong></div>
                                <div><span>Blindaje</span><strong><?php echo cl_escape((string) ($vehicle['tipo_blindaje'] ?? '-')); ?></strong></div>
                                <div><span>Entrega</span><strong><?php echo cl_escape((string) ($vehicle['fecha_entrega'] ?? '-')); ?></strong></div>
                                <div><span>Garantia</span><strong><?php echo cl_escape((string) ($vehicle['garantia'] ?? '-')); ?></strong></div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php cl_render_portal_end(); ?>
