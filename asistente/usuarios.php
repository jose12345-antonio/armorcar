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
                        <li class="breadcrumb-item"><a href="home.php">ARMORCAR</a></li>
                        <li class="breadcrumb-item active">Asistentes</li>
                    </ol>
                </div>
                <h4 class="page-title">Asistentes</h4>
            </div>
        </div>
    </div>
    <!-- end page title -->

    <!--div class="row justify-content-center">
        <div class="col-lg-7 col-md-10 col-sm-11">

            <div class="horizontal-steps mt-4 mb-4 pb-5" id="tooltip-container">
                <div class="horizontal-steps-content">
                    <div class="step-item">
                        <span data-bs-container="#tooltip-container" data-bs-toggle="tooltip" data-bs-placement="bottom" title="20/08/2018 07:24 PM">Order Placed</span>
                    </div>
                    <div class="step-item current">
                        <span data-bs-container="#tooltip-container" data-bs-toggle="tooltip" data-bs-placement="bottom" title="21/08/2018 11:32 AM">Packed</span>
                    </div>
                    <div class="step-item">
                        <span>Shipped</span>
                    </div>
                    <div class="step-item">
                        <span>Delivered</span>
                    </div>
                    <div class="step-item">
                        <span>Shape</span>
                    </div>
                    <div class="step-item">
                        <span>Next</span>
                    </div>
                </div>

                <div class="process-line" style="width: 100%;"></div>
            </div>
        </div>
    </!--div-->
    <!-- end row -->

    <div class="row">
        <div class="col-12">

            <div class="card">
                <div class="card-header py-2 bg-light">
                    <button class="btn-primary btn" type="button" onclick="openAsistenteModal()">
                        <i class="ri-user-add-line me-1"></i> Crear Asistente
                    </button>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <div class="tab-pane show active" id="basic-datatable-preview">
                            <!-- <table id="table" class="table table-striped table-centered dt-responsive nowrap w-100"> -->
                            <table id="tableAdmins" class="table w-100 nowrap table-striped">
                                <thead class="table-light">
                                    <tr>
                                        <th>Acciones</th>
                                        <th>Nombre</th>
                                        <th>Correo electrónico</th>
                                        <th>Estado</th>
                                        <th>Fecha de creación</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyAdmins"></tbody>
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
<div id="usuariosModalContainer"></div>
<script src="js/usuarios.js?v=<?php echo time(); ?>"></script>
<!-- Alerts js -->
<script src="js/alerts.js?v0.0.22"></script>
<!-- Google Maps API -->

<?php
require 'includes/footer.php';
?>
