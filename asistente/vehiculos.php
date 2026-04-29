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
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="dashboard.php">ARMORCAR</a></li>
                        <li class="breadcrumb-item active">Vehiculos</li>
                    </ol>
                </div>
                <h4 class="page-title">Vehículos</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header py-2 bg-light">
                    <a class="btn btn-primary" href="crear_vehiculo.php">
                        <i class="ri-truck-line me-1"></i> Crear Vehiculo
                    </a>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <div class="tab-pane show active" id="basic-datatable-preview">
                            <table id="table" class="table w-100 nowrap table-striped">
                                <thead class="table-light">
                                    <tr>
                                        <th>Acciones</th>
                                        <th>Codigo ARMORCAR</th>
                                        <th>Placa</th>
                                        <th>Cliente</th>
                                        <th>Compania</th>
                                        <th>Marca</th>
                                        <th>Modelo</th>
                                        <th>Color</th>
                                        <th>Año</th>
                                        <th>Blindaje</th>
                                        <th>Fecha de entrega</th>
                                    </tr>
                                </thead>
                                <tbody id="vehiculos1">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div> <!-- end card-body-->
            </div> <!-- end card-->
        </div> <!-- end col -->
    </div>
</div>
<script src="js/vehiculos.js?v=<?php echo time(); ?>"></script>

<?php
require 'includes/footer.php';
?>
