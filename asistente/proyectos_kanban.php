<?php
require 'includes/header.php';

foreach ($permisos["data"] as $key => $value) {
    if ($value["permiso"] == "Project_Management" && $value["valor"] == "false") {
        echo "<script>window.location.href = 'trackers.php'</script>";
    } else {
        break;
    }
}



?>

<style>
    /* Board */
    .board {

        overflow-x: auto;
        padding-bottom: 8px;
    }

    .tasks {
        min-width: 320px;
        max-width: 360px;
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 10px;
    }

    /* Header columna */
    .task-header {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 10px 12px;
        margin-bottom: 10px;
    }

    .task-header h5 {
        font-size: 15px;
        margin: 0;
        font-weight: 700;
    }

    .task-header .counter {
        font-size: 12px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #eef2ff;
        border: 1px solid #e0e7ff;
        color: #3730a3;
        font-weight: 600;
    }

    /* List */
    .task-list-items {
        min-height: 60px;
        flex-direction: column;
    }

    /* Card */
    .kanban-card {
        border-radius: 14px;
        overflow: hidden;
    }

    .kanban-card .card-body {
        padding: 12px;
    }

    .kanban-title {
        font-weight: 800;
        font-size: 14px;
        margin: 0;
        line-height: 1.2;
    }

    .kanban-sub {
        font-size: 12px;
        color: #6b7280;
    }

    .kanban-meta {
        font-size: 12px;
        color: #111827;
    }

    .kanban-meta b {
        font-weight: 700;
    }

    /* Progreso */
    .kanban-progress {
        height: 10px;
        border-radius: 999px;
        overflow: hidden;
        background: #e5e7eb;
    }

    .kanban-progress>div {
        height: 100%;
    }

    /* Drag states */
    .gu-mirror {
        border-radius: 14px !important;
        box-shadow: 0 12px 30px rgba(0, 0, 0, .15) !important;
    }

    .gu-transit {
        opacity: .35 !important;
    }

    .task-list-items {
        transition: background .15s ease;
    }

    .task-list-items.drag-over {
        background: rgba(59, 130, 246, .06);
        border-radius: 12px;
        padding: 6px;
    }

    .kanban-progress {
        width: 100%;
        height: 14px;
        background: #e9ecef;
        border-radius: 999px;
        overflow: hidden;
    }

    .kanban-progress>div {
        height: 100%;
        background: #0d6efd;
        /* bootstrap primary */
        width: 0%;
        transition: width .25s ease;
        border-radius: 999px;
    }
</style>



<div class="container-fluid">
    <!-- start page title -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="javascript: void(0);">ARMORCAR</a></li>
                        <li class="breadcrumb-item active">Proyectos</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <!-- end page title -->

    <div class="row d-none">
        <div class="col-lg-12">
            <div class="card p-2">
                <div class="row">
                    <div class="col-lg-3">
                        <div class="mb-3">
                            <label for="example-date" class="form-label">Fecha Inicio</label>
                            <input class="form-control" id="date_start123" type="date" name="date" min="<?php $fechaActual = date('Y-m-d');
                                                                                                        echo date("Y-m-d", strtotime($fechaActual . ' - 3 years')); ?>" max="<?php $fechaActual = date('Y-m-d');
                                                                                                                                                                                echo date("Y-m-d", strtotime($fechaActual)); ?>" value="<?php $fechaActual = date('Y-m-d');
                                                                                                                                                                                                                                        $lunesDeEstaSemana = date('Y-m-d', strtotime('last monday', strtotime($fechaActual)));
                                                                                                                                                                                                                                        echo $lunesDeEstaSemana; ?>">
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <div class="mb-3">
                            <label for="example-date" class="form-label">Fecha Fin</label>
                            <input class="form-control" id="date_end123" type="date" name="date" min="<?php $fechaActual = date('Y-m-d');
                                                                                                        echo date("Y-m-d", strtotime($fechaActual . ' - 3 years')); ?>" max="<?php $fechaActual = date('Y-m-d');
                                                                                                                                                                                echo date("Y-m-d", strtotime($fechaActual)); ?>" value="<?php $fechaActual = date('Y-m-d');
                                                                                                                                                                                                                                        echo date("Y-m-d", strtotime($fechaActual)); ?>">
                        </div>

                    </div>
                    <!-- <div class="col-lg-4">
                        <div class="mb-3">
                            <label for="example-date" class="form-label">Motivo</label>
                            <select name="motivo" id="motivo" class="form-control select2" onchange="filtrarProyecto()"></select>
                        </div>

                    </div> -->
                    <div class="col-lg-2 d-flex align-items-center">
                        <button type="button" class="btn btn-primary" onclick="filtrarProyecto()"><i class="mdi mdi-filter"></i> Filtrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light py-2">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">

                        <!-- IZQUIERDA -->
                        <div class="d-flex align-items-center">

                            <!-- buscador -->
                            <input type="text" id="searchText" class="form-control form-control-sm"
                                placeholder="Buscar por cliente, placa, código, marca, modelo..."
                                style="min-width:280px;">



                            <!-- inputs ocultos (NO visibles, pero siempre con valor) -->
                            <input type="hidden" id="date_start" value="">
                            <input type="hidden" id="date_end" value="">
                        </div>

                        <div class="d-flex justify-content-center align-items-center">
                            <div style="min-width:260px;">
                                <select name="motivo" id="motivo" class="form-control select2" onchange="filtrarProyecto()"></select>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm ms-2" onclick="openModalFechas()">
                                <i class="mdi mdi-calendar-search"></i>
                            </button>
                        </div>


                    </div>
                </div>

                <div class="card-body py-1 px-1">
                    <div id="listHitos" class="board"></div>
                </div>

            </div>
        </div> <!-- end col -->
    </div>
</div>
<div id="modalTrackers">
</div>
<!-- ============================
     MODAL FORMULARIO (Bootstrap 5)
     (ponlo una sola vez en tu HTML)
     ============================ -->
<div class="modal fade" id="modalFormulario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h3 class="modal-title" id="modalFormularioTitle">Formulario</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div id="formularioLoading" class="d-none">
                    <div class="alert alert-info mb-0">Cargando formulario...</div>
                </div>

                <div id="formularioBody"></div>
            </div>

            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" id="btnGuardarFormulario">
                    <i class="ri-save-3-line"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>


<!-- Modal Fechas -->
<div class="modal fade" id="modalFechas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Filtrar por fechas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-12">
                        <label class="form-label">Fecha inicio</label>
                        <input type="date" id="modal_date_start" class="form-control">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Fecha fin</label>
                        <input type="date" id="modal_date_end" class="form-control">
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" onclick="applyFechasFromModal()">Aplicar</button>
            </div>

        </div>
    </div>
</div>

<!-- Hidden inputs (si no existen ya en tu HTML) -->
<input type="hidden" id="date_start_hidden">
<input type="hidden" id="date_end_hidden">


<script async defer src="https://maps.googleapis.com/maps/api/js?key=AIzaSyAO-o5grVvaS5wwq6CFZ3-VBOMBzSclCEg&libraries=places,geometry"></script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dragula/3.7.3/dragula.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/dragula/3.7.3/dragula.min.js"></script>

<script src="js/proyectos_kanban.js?v0.0.0.0.0.13"></script>
<!-- Alerts js -->
<!-- <script src="js/alerts.js?v0.0.22"></script> -->

<?php
require 'includes/footer.php';
?>