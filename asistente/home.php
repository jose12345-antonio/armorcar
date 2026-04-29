<?php
require 'includes/header.php';
$fecha = date("Y-m-d");
?>
<link href="theme/assets/vendor/flatpickr/flatpickr.min.css" rel="stylesheet" type="text/css" />
<link href="theme/assets/vendor/daterangepicker/daterangepicker.css" rel="stylesheet" type="text/css" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.5.1/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    .kpi-card {
        background-color: #FFF;
        border: 1px solid #eef0f4;
        border-radius: .5rem;
        padding: 14px 16px;
        height: 100%
    }

    .kpi-title {
        font-size: .95rem; 
        color: #6c757d;
        margin-bottom: 6px
    }

    .kpi-value {
        font-size: 2rem;
        font-weight: 600;
        line-height: 1
    }

    .kpi-sub {
        font-size: .8rem;
        color: #6c757d
    }

    .kpi-pill {
        background: #e9f7ef;
        color: #198754;
        border-radius: .35rem;
        padding: 2px 8px;
        font-size: .8rem;
        white-space: nowrap
    }

    .section-title {
        font-weight: 600
    }

    .filter-label {
        font-size: .8rem;
        color: #6c757d;
        margin-bottom: 4px
    }

    .table-status {
        padding: .25rem .5rem;
        border-radius: .4rem;
        font-weight: 600;
        font-size: .75rem
    }

    .st-completado {
        background: #e8f5e9;
        color: #2e7d32
    }

    .st-taller {
        background: #fff8e1;
        color: #ab6800
    }

    .st-agendado {
        background: #e3f2fd;
        color: #1565c0
    }
</style>

<div class="container-fluid">
    <div class="row align-items-center mb-2">
        <div class="col">
            <h4 class="page-title mb-0">Reporte de Mantenimiento de Vehículos</h4>
        </div>
        <div class="col-auto text-muted small"><span id="lastUpdated">Última actualización | —</span></div>
    </div>

    <!-- Filtros -->
    <div class="row g-3">
        <div class="col-sm-6 col-lg-3">
            <div class="filter-label">Fecha inicio</div>
            <input id="fStart" type="text" class="form-control" placeholder="dd/mm/aaaa">
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="filter-label">Fecha fin</div>
            <input id="fEnd" type="text" class="form-control" placeholder="dd/mm/aaaa">
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="filter-label">Tipo de vehículo</div>
            <select id="fType" class="form-select">
                <option value="">Todos</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="filter-label">Marca de vehículo</div>
            <select id="fBrand" class="form-select">
                <option value="">Todas</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="filter-label">Planes de mantenimiento</div>
            <select id="fTask" class="form-select">
                <option value="">Todos</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="filter-label">Localización (Guayaquil)</div>
            <select id="fLoc" class="form-select" disabled>
                <option value="Guayaquil" selected>Guayaquil</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="filter-label">Técnico</div>
            <select id="fTech" class="form-select">
                <option value="">Todos</option>
            </select>
        </div>
    </div>

    <!-- KPIs fila 1 -->
    <div class="row g-3 mt-2">
        <div class="col-lg-3">
            <div class="kpi-card">
                <div class="kpi-title">Total vehículo en mantenimiento</div>
                <div class="d-flex align-items-center justify-content-between">
                    <div class="kpi-value" id="kpiTotal">120</div> <!-- número alto -->
                    <div class="kpi-pill" id="kpiTotalDelta">+20%</div>
                </div>
                <div class="d-flex justify-content-between mt-2 kpi-sub">
                    <span>Actual</span><span>Anterior</span><span>% cambio</span>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="kpi-card">
                <div class="kpi-title">Total vehículos reparados en este mes</div>
                <div class="d-flex align-items-center justify-content-between">
                    <div class="kpi-value" id="kpiRepaired">100</div> <!-- número alto -->
                    <div class="kpi-pill" id="kpiRepairedDelta">+6%</div>
                </div>
                <div class="d-flex justify-content-between mt-2 kpi-sub">
                    <span>Actual</span><span>Anterior</span><span>% cambio</span>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="kpi-card">
                <div class="kpi-title">Total de vehículos reparado a esta hora</div>
                <div class="d-flex align-items-center justify-content-between">
                    <div class="kpi-value" id="kpiNow">20</div> <!-- calculado -->
                    <div class="kpi-pill" id="kpiNowDelta">30%</div>
                </div>
                <div class="d-flex justify-content-between mt-2 kpi-sub">
                    <span>Actual</span><span>Anterior</span><span>% cambio</span>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="kpi-card h-100">
                <div class="kpi-title mb-2">Total de tareas distribuida</div>
                <canvas id="chartDonut" height="150"></canvas>
            </div>
        </div>
    </div>

    <!-- KPIs fila 2 -->
    <div class="row g-3 mt-1">
        <div class="col-lg-3">
            <div class="kpi-card">
                <div class="kpi-title">Costo promedio de reparaciones ($)</div>
                <div class="d-flex align-items-center justify-content-between">
                    <div class="kpi-value" id="kpiAvgCost">0</div>
                    <div class="kpi-pill" id="kpiAvgCostDelta">+0%</div>
                </div>
                <div class="d-flex justify-content-between mt-2 kpi-sub">
                    <span>Actual</span><span>Anterior</span><span>% cambio</span>
                </div>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="kpi-card">
                <div class="kpi-title">Horas de inactividad</div>
                <div class="d-flex align-items-center justify-content-between">
                    <div class="kpi-value" id="kpiDowntime">0</div>
                    <div class="kpi-pill" id="kpiDowntimeDelta">+0%</div>
                </div>
                <div class="d-flex justify-content-between mt-2 kpi-sub">
                    <span>Actual</span><span>Anterior</span><span>% cambio</span>
                </div>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="kpi-card">
                <div class="kpi-title">Cumplimiento de mantenimientos programados</div>
                <div class="d-flex align-items-center justify-content-between">
                    <div class="kpi-value" id="kpiCompliance">0%</div>
                    <div class="kpi-pill" id="kpiComplianceDelta">+0%</div>
                </div>
                <div class="d-flex justify-content-between mt-2 kpi-sub">
                    <span>Actual</span><span>Anterior</span><span>% cambio</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráficas + tabla -->
    <div class="row g-3 mt-2">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><span class="section-title"># Reparaciones por marca de vehículo</span></div>
                <div class="card-body"><canvas id="chartBars" height="200"></canvas></div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex align-items-center gap-2">
                    <span class="section-title">Detalles de vehículos con citas</span>
                    <div class="ms-auto d-flex align-items-center gap-2">
                        <div class="filter-label mb-0 me-1">Estado:</div>
                        <select id="fStatus" class="form-select form-select-sm" style="width:auto">
                            <option value="">Todos</option>
                            <option>COMPLETADO</option>
                            <option>EN EL TALLER</option>
                            <option>AGENDADO</option>
                        </select>
                    </div>
                </div>
                <div class="card-body pt-2">
                    <table id="tblDetails" class="table table-sm table-striped w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Vehículo</th>
                                <th>Tipo</th>
                                <th>Marca</th>
                                <th>Plan / Tarea</th>
                                <th>Fecha cita</th>
                                <th>Hora cita</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>

<script>
    /* ========= Datos quemados (Guayaquil, solo Carro) ========= */
    const today = new Date();
    const d = (off) => {
        const x = new Date(today);
        x.setDate(x.getDate() - off);
        return x.toISOString().slice(0, 10);
    };

    // id, type=Carro, brand, task(plan), location, tech, start(Fecha cita), time(Hora cita), end(para completados), hours, cost, status(ES), priority, scheduled
    const raw = [
        ["C001", "Carro", "Toyota", "Mantenimiento Preventivo", "Guayaquil", "M. Silva", d(20), "09:15", d(18), 6, 150, "COMPLETADO", "Routine", true],
        ["C002", "Carro", "Nissan", "Mantenimiento Correctivo", "Guayaquil", "L. Torres", d(17), "10:00", d(15), 10, 500, "COMPLETADO", "Corrective", true],
        ["C003", "Carro", "Chevrolet", "Mantenimiento Preventivo", "Guayaquil", "J. Ruiz", d(16), "11:30", d(16), 3, 200, "COMPLETADO", "Urgent", false],
        ["C004", "Carro", "Ford", "Mantenimiento Correctivo", "Guayaquil", "A. Mena", d(21), "14:45", d(10), 20, 1200, "EN EL TALLER", "Corrective", false],
        ["C005", "Carro", "Kia", "Mantenimiento Preventivo", "Guayaquil", "P. Ríos", d(14), "16:00", d(14), 2, 80, "AGENDADO", "Routine", true],
        ["C006", "Carro", "Hyundai", "Mantenimiento Preventivo", "Guayaquil", "J. Vega", d(9), "09:00", d(7), 28, 3500, "COMPLETADO", "Routine", true],
        ["C007", "Carro", "Mazda", "Mantenimiento Correctivo", "Guayaquil", "C. León", d(8), "10:40", d(7), 9, 1800, "COMPLETADO", "Urgent", false],
        ["C008", "Carro", "Renault", "Mantenimiento Correctivo", "Guayaquil", "R. Silva", d(6), "12:10", d(5), 7, 600, "EN EL TALLER", "Corrective", false],
        ["C009", "Carro", "Volkswagen", "Mantenimiento Preventivo", "Guayaquil", "M. Silva", d(4), "15:20", d(4), 4, 260, "COMPLETADO", "Routine", true],
        ["C010", "Carro", "Honda", "Mantenimiento Correctivo", "Guayaquil", "L. Torres", d(3), "09:30", d(2), 12, 950, "COMPLETADO", "Corrective", false]
    ].map(r => ({
        id: r[0],
        type: r[1],
        brand: r[2],
        task: r[3],
        location: r[4],
        tech: r[5],
        start: r[6],
        time: r[7],
        end: r[8],
        hours: r[9],
        cost: r[10],
        status: r[11],
        priority: r[12],
        scheduled: r[13]
    }));

    /* ========= Helpers ========= */
    const fmt = d => d ? new Date(d) : null;
    const toDMY = d => {
        const x = fmt(d);
        if (!x) return "—";
        const z = n => String(n).padStart(2, "0");
        return `${z(x.getDate())}/${z(x.getMonth()+1)}/${x.getFullYear()}`;
    };
    const avg = a => a.length ? a.r