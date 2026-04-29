<?php
require 'includes/header.php';

foreach ($permisos["data"] as $key => $value) {
    if ($value["permiso"] == "Project_Management" && $value["valor"] == "false") {
        echo "<script>window.location.href = 'trackers.php'</script>";
    } else {
        break;
    }
}
/*
    foreach($permisos["data"] as $key=>$value) {
        if($value["permiso"] == "Create_Project" && $value["valor"] == "false"){
            echo "<script>window.location.href = 'home.php'</script>";
        }else{
            break;
        }
    }
    */
$fecha = date("Y-m-d");

$fecha1 = date("Y-m-d");
$fecha1 = date("Y-m-d", strtotime($fecha1 . "+ 1 days"));
?>


<div class="container-fluid">
    <!-- start page title -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="javascript: void(0);">ARMORCAR</a></li>
                        <li class="breadcrumb-item active">Projectos</li>
                    </ol>
                </div>
                <h4 class="page-title">Projectos</h4>
            </div>
        </div>
    </div>
    <!-- end page title -->

    <div class="row">
        <div class="col-lg-12">
            <div class="card p-2">
                <div class="row">
                    <div class="col-lg-4">
                        <div class="mb-3">
                            <label for="example-date" class="form-label">Fecha Inicio</label>
                            <input class="form-control" id="date_start" type="date" name="date" min="<?php $fechaActual = date('Y-m-d');
                                                                                                        echo date("Y-m-d", strtotime($fechaActual . ' - 3 years')); ?>" max="<?php $fechaActual = date('Y-m-d');
                                                                                                                                                                                echo date("Y-m-d", strtotime($fechaActual)); ?>" value="<?php $fechaActual = date('Y-m-d');
                                                                                                                                                                                                                                        $lunesDeEstaSemana = date('Y-m-d', strtotime('last monday', strtotime($fechaActual)));
                                                                                                                                                                                                                                        echo $lunesDeEstaSemana; ?>">
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="mb-3">
                            <label for="example-date" class="form-label">Fecha Fin</label>
                            <input class="form-control" id="date_end" type="date" name="date" min="<?php $fechaActual = date('Y-m-d');
                                                                                                    echo date("Y-m-d", strtotime($fechaActual . ' - 3 years')); ?>" max="<?php $fechaActual = date('Y-m-d');
                                                                                                                                                                            echo date("Y-m-d", strtotime($fechaActual)); ?>" value="<?php $fechaActual = date('Y-m-d');
                                                                                                                                                                                                                                                                    echo date("Y-m-d", strtotime($fechaActual)); ?>">
                        </div>

                    </div>
                    <div class="col-lg-4 d-flex align-items-center">
                        <button type="button" class="btn btn-primary" onclick="filtro()"><i class="mdi mdi-filter"></i> Filtrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="tab-content">
                        <div class="tab-pane show active" id="basic-datatable-preview">
                            <!-- <table id="table" class="table table-striped table-centered dt-responsive nowrap w-100"> -->
                            <table id="table" class="table w-100 nowrap table-striped">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:110px;">Acciones</th>
                                        <th>Cliente</th>
                                        <th style="width:120px;">Progreso</th>
                                        <th>Placa</th>
                                        <th>Plan</th>
                                        <th>Taller</th>
                                        <th>Fecha</th>
                                        <th>Hora</th>
                                        <th>Motivo</th>
                                        <th>Estado</th>
                                        <th># Hitos</th>
                                        <th># Tareas</th>
                                        <th>Actualizado</th>
                                    </tr>
                                </thead>

                                <tbody id="trackers">

                                </tbody>
                            </table>
                        </div>
                    </div>

                </div> <!-- end card-body-->
            </div> <!-- end card-->
        </div> <!-- end col -->
    </div>
</div>
<div id="modalTrackers">
</div>
<script src="js/proyectos.js?v0.0.2"></script>
<!-- Alerts js -->
<!-- <script src="js/alerts.js?v0.0.22"></script> -->

<?php
require 'includes/footer.php';
?>