<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = cl_require_login();
$profile = cl_fetch_client_profile((int) $user['id_cliente']);
$vehicles = cl_fetch_vehicles((int) $user['id_cliente']);
$appointments = cl_fetch_appointments((int) $user['id_cliente']);
$projects = cl_fetch_projects((int) $user['id_cliente']);
$idProyecto = (int) ($_GET['id'] ?? 0);
$project = $idProyecto > 0 ? cl_fetch_project_detail($idProyecto, (int) $user['id_cliente']) : null;

$counts = [
    'dashboard' => 1,
    'vehiculos' => count($vehicles),
    'citas' => count($appointments),
    'proyectos' => count($projects),
];

if ($project === null) {
    http_response_code(404);
}

cl_render_portal_start('Detalle de proyecto', 'proyectos', $user, $profile, $counts);
cl_render_page_header(
    'Proyecto',
    $project !== null
        ? (string) (($project['plantilla_nombre'] ?? '') !== '' ? $project['plantilla_nombre'] : 'Detalle del proyecto')
        : 'Proyecto no encontrado',
    $project !== null
        ? 'Revision completa del cumplimiento por hitos, tareas, formularios y evidencias del servicio.'
        : 'No encontramos ese proyecto para tu cuenta. Revisa el enlace o vuelve al listado general.',
    [
        ['href' => 'proyectos.php', 'label' => 'Volver a proyectos', 'class' => 'btn-secondary'],
    ]
);
?>

<?php if ($project === null): ?>
    <section class="panel">
        <div class="panel-body">
            <div class="empty">No encontramos ese proyecto para tu cuenta. Revisa el enlace o vuelve al panel principal.</div>
        </div>
    </section>
<?php else: ?>
    <section class="hero-card">
        <div>
            <h1><?php echo cl_escape((string) (($project['plantilla_nombre'] ?? '') !== '' ? $project['plantilla_nombre'] : 'Detalle de proyecto')); ?></h1>
            <p><?php echo cl_escape((string) (($project['motivo_cita'] ?? '') !== '' ? $project['motivo_cita'] : 'Seguimiento completo del servicio asociado a tu vehiculo.')); ?></p>
            <div class="kpi-grid">
                <article class="kpi-card">
                    <span class="kpi-label">Avance</span>
                    <div class="kpi-value"><?php echo number_format((float) $project['progreso'], 1); ?>%</div>
                </article>
                <article class="kpi-card">
                    <span class="kpi-label">Vehiculo</span>
                    <div class="kpi-value compact"><?php echo cl_escape((string) ($project['placa'] ?? '-')); ?></div>
                </article>
                <article class="kpi-card">
                    <span class="kpi-label">Cita</span>
                    <div class="kpi-value compact">#<?php echo (int) $project['id_citas']; ?></div>
                </article>
                <article class="kpi-card">
                    <span class="kpi-label">Hitos</span>
                    <div class="kpi-value"><?php echo count($project['hitos']); ?></div>
                </article>
            </div>
        </div>
        <div class="timeline-card">
            <span class="kpi-label">Ficha rapida</span>
            <div class="meta-list">
                <div><span>Codigo Armorcar</span><strong><?php echo cl_escape((string) ($project['codigo_armorcar'] ?? '-')); ?></strong></div>
                <div><span>Taller</span><strong><?php echo cl_escape((string) ($project['taller_nombre'] ?? 'Por confirmar')); ?></strong></div>
                <div><span>Fecha de cita</span><strong><?php echo cl_escape((string) ($project['cita_fecha'] ?? '')); ?></strong></div>
                <div><span>Hora</span><strong><?php echo cl_escape((string) ($project['cita_hora'] ?? '')); ?></strong></div>
                <div><span>Estado cita</span><strong><?php echo cl_escape((string) ($project['cita_status'] ?? '')); ?></strong></div>
                <div><span>Ultima actualizacion</span><strong><?php echo cl_escape((string) ($project['updated_at'] ?? '')); ?></strong></div>
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Hitos y tareas</h2>
            <p>Aqui puedes revisar el cumplimiento detallado de cada fase del proyecto con valores, notas y evidencias.</p>
        </div>
        <div class="panel-body">
            <?php if ($project['hitos'] === []): ?>
                <div class="empty">Este proyecto aun no tiene hitos visibles.</div>
            <?php else: ?>
                <?php foreach ($project['hitos'] as $hito): ?>
                    <article class="milestone">
                        <div class="milestone-head">
                            <div>
                                <h3><?php echo cl_escape((string) $hito['nombre']); ?></h3>
                                <div class="muted">
                                    <?php echo count($hito['tareas']); ?> tareas ·
                                    Creado <?php echo cl_escape((string) $hito['fecha_creacion']); ?>
                                </div>
                            </div>
                            <div class="milestone-progress">
                                <div class="progress-track">
                                    <div class="progress-bar" style="width:<?php echo max(0, min(100, (float) $hito['porcentaje'])); ?>%;"></div>
                                </div>
                                <div class="milestone-progress-label">
                                    <?php echo number_format((float) $hito['porcentaje'], 1); ?>%
                                </div>
                            </div>
                        </div>
                        <div class="task-list">
                            <?php foreach ($hito['tareas'] as $task): ?>
                                <article class="task-card">
                                    <div class="task-top">
                                        <div>
                                            <h4 class="task-title"><?php echo cl_escape((string) $task['nombre']); ?></h4>
                                            <div class="task-pill-row">
                                                <span class="type-pill type-<?php echo cl_escape((string) $task['tipo_class']); ?>"><?php echo cl_escape((string) $task['tipo_label']); ?></span>
                                                <span class="status-pill status-<?php echo cl_escape((string) $task['estado_class']); ?>"><?php echo cl_escape((string) $task['estado_label']); ?></span>
                                            </div>
                                        </div>
                                        <div class="task-side-meta">
                                            <div>ID tarea #<?php echo (int) $task['id_tarea']; ?></div>
                                            <div>Actualizada <?php echo cl_escape((string) $task['updated_at']); ?></div>
                                        </div>
                                    </div>

                                    <?php if (trim((string) ($task['nota'] ?? '')) !== ''): ?>
                                        <p class="task-note"><strong>Indicaciones:</strong> <?php echo nl2br(cl_escape((string) $task['nota'])); ?></p>
                                    <?php endif; ?>

                                    <?php if (trim((string) ($task['valor'] ?? '')) !== ''): ?>
                                        <p class="task-value"><strong>Resultado registrado:</strong> <?php echo nl2br(cl_escape((string) $task['valor'])); ?></p>
                                    <?php endif; ?>

                                    <?php if (($task['formularios_registrados'] ?? []) !== []): ?>
                                        <div class="meta-list">
                                            <div>
                                                <span>Formularios registrados</span>
                                                <strong>
                                                    <?php
                                                    $names = [];
                                                    foreach ($task['formularios_registrados'] as $form) {
                                                        $names[] = (string) (($form['formulario_nombre'] ?? '') !== '' ? $form['formulario_nombre'] : ('Formulario #' . $form['id_formulario']));
                                                    }
                                                    echo cl_escape(implode(', ', $names));
                                                    ?>
                                                </strong>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (($task['imagenes'] ?? []) !== []): ?>
                                        <div class="task-media-grid">
                                            <?php foreach ($task['imagenes'] as $image): ?>
                                                <a class="task-media-item" href="<?php echo cl_escape((string) $image['url']); ?>" target="_blank" rel="noopener noreferrer">
                                                    <?php
                                                    $file = (string) ($image['image'] ?? '');
                                                    $isImage = preg_match('/\.(png|jpe?g|webp|gif)$/i', $file) === 1;
                                                    ?>
                                                    <?php if ($isImage): ?>
                                                        <img src="<?php echo cl_escape((string) $image['url']); ?>" alt="Evidencia">
                                                    <?php else: ?>
                                                        <div class="file-placeholder">Abrir archivo</div>
                                                    <?php endif; ?>
                                                    <div class="task-media-meta"><?php echo cl_escape(basename($file)); ?></div>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Evidencias adicionales del proyecto</h2>
            <p>Archivos o imagenes complementarias subidas a nivel general del proyecto.</p>
        </div>
        <div class="panel-body">
            <?php if ($project['extras'] === []): ?>
                <div class="empty">No hay evidencias adicionales cargadas para este proyecto.</div>
            <?php else: ?>
                <div class="task-media-grid">
                    <?php foreach ($project['extras'] as $extra): ?>
                        <a class="task-media-item" href="<?php echo cl_escape((string) $extra['url']); ?>" target="_blank" rel="noopener noreferrer">
                            <?php
                            $file = (string) ($extra['imagen'] ?? '');
                            $isImage = preg_match('/\.(png|jpe?g|webp|gif)$/i', $file) === 1;
                            ?>
                            <?php if ($isImage): ?>
                                <img src="<?php echo cl_escape((string) $extra['url']); ?>" alt="Archivo extra">
                            <?php else: ?>
                                <div class="file-placeholder">Abrir archivo</div>
                            <?php endif; ?>
                            <div class="task-media-meta">
                                <?php echo cl_escape(basename($file)); ?><br>
                                <span class="muted"><?php echo cl_escape((string) ($extra['created_at'] ?? '')); ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php cl_render_portal_end(); ?>
