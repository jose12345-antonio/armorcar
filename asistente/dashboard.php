<?php
require 'includes/header.php';
require_once __DIR__ . '/../api/include/DbHandler.php';

$db = new DbHandler();
$dashboard = $db->getAssistantDashboardData();
$summary        = $dashboard['summary']          ?? [];
$statusChart    = $dashboard['status_chart']     ?? [];
$monthlyProjects= $dashboard['monthly_projects'] ?? [];
$recentCitas    = $dashboard['recent_citas']     ?? [];
$upcomingCitas  = $dashboard['upcoming_citas']   ?? [];
$recentProjects = $dashboard['recent_projects']  ?? [];

/* ── helpers ── */
$totalProyectos   = (int)($summary['total_proyectos']   ?? 0);
$totalCitas       = (int)($summary['total_citas']       ?? 0);
$proyectosComplet = (int)($summary['proyectos_completados'] ?? 0);
$asistentesActivos= (int)($summary['asistentes_activos']  ?? 0);

function statusBadge(string $s): string {
    $map = [
        'Confirmada' => 'badge-confirmada',
        'Pendiente'  => 'badge-pendiente',
        'Completada' => 'badge-completada',
        'Cancelada'  => 'badge-cancelada',
    ];
    $cls = $map[$s] ?? 'badge-pendiente';
    return '<span class="ac-badge '.$cls.'">'.htmlspecialchars($s, ENT_QUOTES, 'UTF-8').'</span>';
}
?>

<style>
/* ═══════════════════════════════════════════════
   ARMORCAR DASHBOARD  v2
═══════════════════════════════════════════════ */
/* Forzar modo claro siempre */
html, body { color-scheme: light only !important; }

:root {
    --ac-navy:      #0f172a;
    --ac-blue:      #1f4d6b;
    --ac-orange:    #c36d15;
    --ac-orange-lt: #fff4e8;
    --ac-blue-lt:   #eaf3ff;
    --ac-green-lt:  #eafbf3;
    --ac-slate-lt:  #eef2f7;
    --ac-border:    #e2e8f0;
    --ac-bg:        #f5f8fc;
    --ac-card-bg:   #ffffff;
    --ac-text:      #0f172a;
    --ac-muted:     #64748b;
    --ac-hint:      #94a3b8;
    --ac-radius-xl: 24px;
    --ac-radius-lg: 18px;
    --ac-radius-md: 12px;
    --ac-radius-sm: 8px;
}

/* ── outer wrapper ── */
.ac-dashboard {
    background: var(--ac-bg);
    border-radius: 30px;
    border: 1px solid var(--ac-border);
    padding: 24px;
}

/* ── card ── */
.ac-card {
    background: var(--ac-card-bg);
    border: 1px solid var(--ac-border);
    border-radius: var(--ac-radius-xl);
    box-shadow: 0 4px 24px rgba(15,23,42,.04);
    height: 100%;
}

/* ══════════════════════════════════
   HERO BAR
══════════════════════════════════ */
.ac-hero {
    background: linear-gradient(135deg, #0f172a 0%, #183b56 52%, #c36d15 100%);
    border-radius: 26px;
    padding: 24px 28px;
    color: #fff;
    position: relative;
    overflow: hidden;
    margin-bottom: 24px;
}
.ac-hero::before {
    content: "";
    position: absolute;
    width: 220px; height: 220px;
    border-radius: 50%;
    background: rgba(255,255,255,.07);
    top: -90px; right: -40px;
}
.ac-hero::after {
    content: "";
    position: absolute;
    width: 160px; height: 160px;
    border-radius: 50%;
    background: rgba(255,255,255,.05);
    bottom: -70px; left: 42%;
}
.ac-hero-chip {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px;
    border-radius: 999px;
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.18);
    font-size: 11px; font-weight: 700; letter-spacing: .06em;
    text-transform: uppercase;
}

/* ══════════════════════════════════
   ACCESOS RÁPIDOS
══════════════════════════════════ */
.ac-quicklinks {
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 12px;
    margin-bottom: 24px;
}
.ac-ql {
    display: flex; flex-direction: column;
    align-items: center; justify-content: center; gap: 8px;
    padding: 18px 12px;
    border: 1px solid var(--ac-border);
    border-radius: var(--ac-radius-lg);
    background: var(--ac-card-bg);
    color: var(--ac-text);
    text-decoration: none;
    font-size: 12px; font-weight: 600;
    text-align: center;
    transition: transform .18s, box-shadow .18s, border-color .18s;
}
.ac-ql:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(15,23,42,.09);
    border-color: var(--ac-blue);
    color: var(--ac-blue);
}
.ac-ql-icon {
    width: 44px; height: 44px;
    border-radius: var(--ac-radius-md);
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}
.ql-orange { background: var(--ac-orange-lt); color: var(--ac-orange); }
.ql-blue   { background: var(--ac-blue-lt);   color: #2563eb; }
.ql-green  { background: var(--ac-green-lt);  color: #059669; }
.ql-slate  { background: var(--ac-slate-lt);  color: #334155; }

/* ══════════════════════════════════
   MÉTRICAS
══════════════════════════════════ */
.ac-metrics {
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 12px;
    margin-bottom: 24px;
}
.ac-metric {
    padding: 18px 20px;
    border: 1px solid var(--ac-border);
    border-radius: var(--ac-radius-xl);
    background: var(--ac-card-bg);
    position: relative; overflow: hidden;
}
.ac-metric::after {
    content: "";
    position: absolute;
    width: 110px; height: 110px;
    border-radius: 50%;
    right: -30px; top: -30px;
    background: rgba(15,23,42,.03);
}
.ac-metric-icon {
    width: 46px; height: 46px;
    border-radius: var(--ac-radius-md);
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; margin-bottom: 10px;
}
.ac-metric-value {
    font-size: 2rem; font-weight: 800; line-height: 1;
    color: var(--ac-text);
}
.ac-metric-label {
    font-size: 12px; font-weight: 600;
    color: var(--ac-muted); margin-top: 4px;
}
.ac-metric-sub {
    font-size: 11px; color: var(--ac-hint); margin-top: 4px;
}

/* ══════════════════════════════════
   SECTION HEADERS
══════════════════════════════════ */
.ac-sec-title {
    font-size: 14px; font-weight: 800; color: var(--ac-text);
}
.ac-sec-sub {
    font-size: 12px; color: var(--ac-muted); margin-top: 2px;
}

/* ══════════════════════════════════
   BADGES DE ESTADO
══════════════════════════════════ */
.ac-badge {
    display: inline-flex; align-items: center;
    padding: 4px 10px; border-radius: 999px;
    font-size: 11px; font-weight: 700;
    letter-spacing: .04em; text-transform: uppercase;
}
.badge-confirmada { background: #d1fae5; color: #065f46; }
.badge-pendiente  { background: #fef3c7; color: #92400e; }
.badge-completada { background: #dbeafe; color: #1e40af; }
.badge-cancelada  { background: #fee2e2; color: #991b1b; }

/* ══════════════════════════════════
   DATATABLES CUSTOM
══════════════════════════════════ */
.ac-dt-wrap .dataTables_wrapper .dataTables_length,
.ac-dt-wrap .dataTables_wrapper .dataTables_filter {
    margin-bottom: 10px;
    font-size: 12px; color: var(--ac-muted);
}
.ac-dt-wrap .dataTables_wrapper .dataTables_info,
.ac-dt-wrap .dataTables_wrapper .dataTables_paginate {
    font-size: 11px; margin-top: 10px;
}
.ac-dt-wrap .dataTables_wrapper .dataTables_paginate .paginate_button {
    border-radius: var(--ac-radius-sm) !important;
    font-size: 11px !important; padding: 3px 10px !important;
}
.ac-dt-wrap .dataTables_wrapper .dataTables_paginate .paginate_button.current {
    background: var(--ac-navy) !important;
    border-color: var(--ac-navy) !important;
    color: #fff !important;
}
.ac-table {
    width: 100% !important;
    font-size: 12px !important;
}
.ac-table thead th {
    background: #f8fafc !important;
    color: var(--ac-muted) !important;
    font-size: 11px !important;
    text-transform: uppercase !important;
    letter-spacing: .07em !important;
    border-bottom: 1px solid var(--ac-border) !important;
    font-weight: 700 !important;
}
.ac-table tbody tr:hover td { background: #f8fbff !important; }
.ac-table td { vertical-align: middle !important; }

/* ══════════════════════════════════
   PROGRESS BAR (proyectos)
══════════════════════════════════ */
.ac-prog {
    height: 8px; border-radius: 999px;
    background: var(--ac-border); overflow: hidden;
    margin-top: 4px;
}
.ac-prog > div {
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #1f4d6b 0%, #c36d15 100%);
    transition: width .6s ease;
}

/* ══════════════════════════════════
   UPCOMING CITAS CARDS
══════════════════════════════════ */
.ac-up-item {
    padding: 12px 14px;
    border: 1px solid var(--ac-border);
    border-radius: var(--ac-radius-lg);
    background: #fbfdff;
}
.ac-up-name { font-weight: 600; font-size: 13px; color: var(--ac-text); }
.ac-up-meta { font-size: 11px; color: var(--ac-muted); margin-top: 2px; }

/* ══════════════════════════════════
   RESPONSIVE
══════════════════════════════════ */
@media (max-width: 1100px) {
    .ac-quicklinks { grid-template-columns: repeat(2,1fr); }
    .ac-metrics    { grid-template-columns: repeat(2,1fr); }
}
@media (max-width: 600px) {
    .ac-quicklinks { grid-template-columns: repeat(2,1fr); }
    .ac-metrics    { grid-template-columns: 1fr 1fr; }
}
</style>

<div class="ac-dashboard">

    <!-- ══ HERO ══ -->
    <div class="ac-hero mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <div class="ac-hero-chip mb-2">
                    <i class="ri-shield-check-line"></i> Panel Asistente
                </div>
                <h4 class="fw-bold mb-1 text-white">Bienvenido, <?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></h4>
                <p class="mb-0" style="font-size:13px;opacity:.7;">
                    <?php echo date('l, d \d\e F \d\e Y'); ?> · Resumen operativo en tiempo real
                </p>
            </div>
            <div class="d-flex gap-3 flex-wrap">
                <?php
                $heroStats = [
                    ['label' => 'Proyectos',  'value' => $totalProyectos],
                    ['label' => 'Citas hoy',  'value' => count(array_filter($upcomingCitas, fn($c) => ($c['fecha'] ?? '') === date('Y-m-d')))],
                ];
                foreach ($heroStats as $hs): ?>
                <div style="background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);border-radius:16px;padding:14px 20px;text-align:center;backdrop-filter:blur(4px);">
                    <div style="font-size:1.6rem;font-weight:800;line-height:1;"><?php echo $hs['value']; ?></div>
                    <div style="font-size:11px;opacity:.75;margin-top:2px;"><?php echo $hs['label']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ══ 1. ACCESOS RÁPIDOS ══ -->
    <div class="mb-2">
        <div class="ac-sec-title">Accesos rápidos</div>
        <div class="ac-sec-sub">Entradas frecuentes del asistente</div>
    </div>
    <div class="ac-quicklinks mb-4">
        <a class="ac-ql" href="citas.php">
            <div class="ac-ql-icon ql-orange"><i class="ri-calendar-check-line"></i></div>
            Gestionar citas
        </a>
        <a class="ac-ql" href="proyectos_kanban.php">
            <div class="ac-ql-icon ql-blue"><i class="ri-kanban-view"></i></div>
            Seguimiento proyectos
        </a>
        <a class="ac-ql" href="usuarios.php">
            <div class="ac-ql-icon ql-green"><i class="ri-user-settings-line"></i></div>
            Administrar asistentes
        </a>
        <a class="ac-ql" href="formularios.php">
            <div class="ac-ql-icon ql-slate"><i class="ri-file-list-3-line"></i></div>
            Revisar formularios
        </a>
    </div>

    <!-- ══ 2. MÉTRICAS ══ -->
    <div class="mb-2">
        <div class="ac-sec-title">Resumen de actividad</div>
        <div class="ac-sec-sub">Conteos generales del periodo actual</div>
    </div>
    <div class="ac-metrics mb-4">
        <div class="ac-metric">
            <div class="ac-metric-icon ql-orange"><i class="ri-folder-open-line"></i></div>
            <div class="ac-metric-value"><?php echo $totalProyectos; ?></div>
            <div class="ac-metric-label">Total proyectos</div>
            <div class="ac-metric-sub">Acumulado general</div>
        </div>
        <div class="ac-metric">
            <div class="ac-metric-icon ql-blue"><i class="ri-calendar-2-line"></i></div>
            <div class="ac-metric-value"><?php echo $totalCitas; ?></div>
            <div class="ac-metric-label">Citas agendadas</div>
            <div class="ac-metric-sub">Total en sistema</div>
        </div>
        <div class="ac-metric">
            <div class="ac-metric-icon ql-green"><i class="ri-checkbox-circle-line"></i></div>
            <div class="ac-metric-value"><?php echo $proyectosComplet; ?></div>
            <div class="ac-metric-label">Proyectos completados</div>
            <div class="ac-metric-sub">
                <?php echo $totalProyectos > 0 ? number_format($proyectosComplet / $totalProyectos * 100, 0) . '% del total' : '—'; ?>
            </div>
        </div>
        <div class="ac-metric">
            <div class="ac-metric-icon ql-slate"><i class="ri-team-line"></i></div>
            <div class="ac-metric-value"><?php echo $asistentesActivos; ?></div>
            <div class="ac-metric-label">Asistentes activos</div>
            <div class="ac-metric-sub">En el sistema</div>
        </div>
    </div>

    <!-- ══ 3. GRÁFICAS ══ -->
    <div class="row g-3 mb-4">
        <!-- Área chart: proyectos por mes -->
        <div class="col-xl-7">
            <div class="ac-card p-4">
                <div class="ac-sec-title">Proyectos creados por mes</div>
                <div class="ac-sec-sub mb-3">Tendencia de carga operativa reciente</div>
                <div id="chartProjectsByMonth" style="height:300px;"></div>
            </div>
        </div>
        <!-- Donut chart: estado citas -->
        <div class="col-xl-5">
            <div class="ac-card p-4">
                <div class="ac-sec-title">Distribución por estado de cita</div>
                <div class="ac-sec-sub mb-3">Resumen actual de la cola operativa</div>
                <div id="chartStatusCitas" style="height:300px;"></div>
            </div>
        </div>
    </div>

    <!-- ══ 4. TABLAS DATATABLE ══ -->
    <div class="row g-3 mb-4">
        <!-- Últimas citas -->
        <div class="col-xl-6">
            <div class="ac-card p-4">
                <div class="ac-sec-title mb-1">Últimas citas registradas</div>
                <div class="ac-sec-sub mb-3">Actividad reciente del módulo de agenda</div>
                <div class="ac-dt-wrap table-responsive">
                    <table id="dtRecentCitas" class="table ac-table align-middle">
                        <thead>
                            <tr>
                                <th>Cliente / Placa</th>
                                <th>Motivo</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$recentCitas): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">Sin actividad reciente.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($recentCitas as $cita): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($cita['cliente'] ?: 'Sin nombre', ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($cita['placa'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($cita['motivo_cita'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars(($cita['fecha'] ?? '') . ' ' . ($cita['hora'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo statusBadge($cita['status'] ?? 'Pendiente'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Últimos proyectos -->
        <div class="col-xl-6">
            <div class="ac-card p-4">
                <div class="ac-sec-title mb-1">Últimos proyectos</div>
                <div class="ac-sec-sub mb-3">Monitoreo rápido de avances recientes</div>
                <div class="ac-dt-wrap table-responsive">
                    <table id="dtRecentProjects" class="table ac-table align-middle">
                        <thead>
                            <tr>
                                <th>Cliente / Placa</th>
                                <th>Plantilla</th>
                                <th>Avance</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$recentProjects): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">No hay proyectos recientes.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($recentProjects as $p):
                                $pct = max(0, min(100, (float)($p['porcentaje'] ?? 0)));
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($p['cliente'] ?: 'Sin nombre', ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($p['placa'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($p['plantilla'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td style="min-width:100px;">
                                    <div style="font-size:11px;display:flex;justify-content:space-between;">
                                        <span><?php echo number_format($pct, 0); ?>%</span>
                                    </div>
                                    <div class="ac-prog">
                                        <div style="width:<?php echo $pct; ?>%;"></div>
                                    </div>
                                </td>
                                <td>
                                    <a href="detalle_proyecto.php?id_proyecto=<?php echo (int)$p['id_proyecto']; ?>"
                                       class="btn btn-sm btn-outline-secondary" style="font-size:11px;padding:3px 10px;border-radius:8px;">
                                        Ver
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ 5. PRÓXIMAS CITAS ══ -->
    <div class="ac-card p-4">
        <div class="ac-sec-title mb-1">Próximas citas</div>
        <div class="ac-sec-sub mb-3">Agenda estimada para los siguientes 7 días</div>
        <?php if (!$upcomingCitas): ?>
            <p class="text-muted mb-0">No hay citas programadas en los próximos 7 días.</p>
        <?php else: ?>
        <div class="row g-3">
            <?php foreach ($upcomingCitas as $cita): ?>
            <div class="col-xl-4 col-md-6">
                <div class="ac-up-item h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="ac-up-name">
                                <?php echo htmlspecialchars(($cita['cliente'] ?: 'Sin nombre') . ' · ' . ($cita['placa'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div class="ac-up-meta">
                                <i class="ri-time-line me-1"></i>
                                <?php echo htmlspecialchars(($cita['fecha'] ?? '—') . ' ' . ($cita['hora'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        </div>
                        <?php echo statusBadge($cita['status'] ?? 'Pendiente'); ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div><!-- /.ac-dashboard -->

<?php require 'includes/footer.php'; ?>

<script>
/* ── Data desde PHP ── */
const statusSeries = <?php echo json_encode(array_map(fn($i) => (int)$i['total'], $statusChart)); ?>;
const statusLabels = <?php echo json_encode(array_map(fn($i) => $i['status'], $statusChart)); ?>;
const monthSeries  = <?php echo json_encode(array_map(fn($i) => (int)$i['total'], $monthlyProjects)); ?>;
const monthLabels  = <?php echo json_encode(array_map(fn($i) => $i['periodo'], $monthlyProjects)); ?>;

/* ── ApexCharts ── */
if (window.ApexCharts) {
    /* Área: proyectos por mes */
    new ApexCharts(document.querySelector('#chartProjectsByMonth'), {
        chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
        series: [{ name: 'Proyectos', data: monthSeries.length ? monthSeries : [0] }],
        xaxis: { categories: monthLabels.length ? monthLabels : ['Sin datos'], labels: { style: { colors: '#64748b', fontSize: '11px' } } },
        yaxis: { labels: { style: { colors: '#64748b', fontSize: '11px' } } },
        stroke: { curve: 'smooth', width: 2.5 },
        colors: ['#1f4d6b'],
        fill: {
            type: 'gradient',
            gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.03 }
        },
        dataLabels: { enabled: false },
        markers: { size: 4, colors: ['#1f4d6b'], strokeColors: '#fff', strokeWidth: 2 },
        grid: { borderColor: '#e2e8f0', strokeDashArray: 4 },
        tooltip: { theme: 'light' }
    }).render();

    /* Donut: estado citas */
    new ApexCharts(document.querySelector('#chartStatusCitas'), {
        chart: { type: 'donut', height: 300, fontFamily: 'inherit' },
        series: statusSeries.length ? statusSeries : [1],
        labels: statusLabels.length ? statusLabels : ['Sin datos'],
        colors: ['#1f4d6b', '#2563eb', '#059669', '#dc2626', '#9333ea', '#475569'],
        legend: { position: 'bottom', fontSize: '12px', labels: { colors: '#64748b' }, markers: { width: 10, height: 10, radius: 2 } },
        dataLabels: { enabled: true, style: { fontSize: '11px' } },
        stroke: { colors: ['#ffffff'], width: 3 },
        plotOptions: { pie: { donut: { size: '65%', labels: {
            show: true,
            total: { show: true, label: 'Total', fontSize: '13px', fontWeight: 700, color: '#0f172a' }
        } } } },
        tooltip: { theme: 'light' }
    }).render();
}


/* ── DataTables ── */
$(document).ready(function () {
    const dtDefaults = {
        language: {
            search: '',
            searchPlaceholder: 'Buscar…',
            lengthMenu: '_MENU_ por página',
            info: 'Mostrando _START_–_END_ de _TOTAL_',
            paginate: { previous: '‹', next: '›' },
            zeroRecords: 'Sin resultados',
            emptyTable: 'Sin datos disponibles'
        },
        pageLength: 5,
        lengthMenu: [5, 10, 25],
        responsive: true,
        dom: '<"d-flex justify-content-between align-items-center mb-2"lf>t<"d-flex justify-content-between align-items-center mt-2"ip>'
    };

    $('#dtRecentCitas').DataTable({
        ...dtDefaults,
        order: [[2, 'desc']],
        columnDefs: [{ orderable: false, targets: [3] }]
    });

    $('#dtRecentProjects').DataTable({
        ...dtDefaults,
        order: [[2, 'desc']],
        columnDefs: [{ orderable: false, targets: [3] }]
    });
});
</script>