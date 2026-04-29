<?php
require 'includes/header.php';

foreach ($permisos["data"] as $key => $value) {
    if ($value["permiso"] == "Templates" && $value["valor"] == "false") {
        echo "<script>window.location.href = 'home.php'</script>";
    }
}

$id_plantilla = isset($_GET["id_plantilla"]) ? (int)$_GET["id_plantilla"] : 0;
echo '<input type="hidden" id="id_plantilla" value="' . $id_plantilla . '">';

?>
<!-- <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script> -->

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="./home.php"><?php echo $permisos["empresa"]["nombre"]; ?></a></li>
                        <li class="breadcrumb-item"><a href="javascript: void(0);">Plantilla</a></li>
                        <li class="breadcrumb-item active">Crear Plantilla</li>
                    </ol>
                </div>
                <h4 class="page-title">Create Plantilla</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="card">

            <div class="card-body">

                <!-- Checkout Steps -->
                <ul class="nav nav-pills bg-nav-pills nav-justified mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a href="#billing-information" data-bs-toggle="tab" aria-expanded="false" class="nav-link rounded-0 active" aria-selected="true" role="tab" id="templateInfo">
                            <i class="uil-files-landscapes-alt font-18"></i>
                            <span class="d-none d-lg-block">Crear Plantilla</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a href="#shipping-information"
                            data-bs-toggle="tab"
                            class="nav-link rounded-0"
                            role="tab"
                            onclick="return irAHitos(event)">
                            <i class="uil-file-landscape-alt font-18"></i>
                            <span class="d-none d-lg-block">Hitos</span>
                        </a>
                    </li>
                </ul>

                <!-- Steps Information -->
                <div class="tab-content">

                    <!-- Billing Content-->
                    <div class="tab-pane active show" id="billing-information" role="tabpanel">
                        <div class="row">
                            <div class="col-lg-12">
                                <h4 class="mt-2">Crear Plantilla</h4>

                                <p class="text-muted mb-4">Completar el siguiente formulario.</p>

                                <form id="formulario" class="needs-validation" novalidate>
                                    <div class="row g-2" id="contacto">
                                        <div class="mb-3 col-md-6">
                                            <label for="inputEmail4" class="form-label">Nombre plantilla</label>
                                            <input type="text" class="form-control" id="templateName" placeholder="Nombre de plantilla" name="templateName">
                                        </div>
                                        <div class="mb-3 col-md-3">
                                            <label for="inputPassword4" class="form-label">Tipo Plan</label>
                                            <select name="tipoPlan" class="form-select" id="tipoPlan">


                                            </select>
                                        </div>
                                        <div class="mb-3 col-md-3">
                                            <label for="inputPassword4" class="form-label">Número de hitos</label>
                                            <input type="number" class="form-control" id="milestonesNumber" placeholder="Números de hitos" onchange="agregarHito_valor()">
                                        </div>
                                        <div class="mb-3 col-md-12">
                                            <label for="inputEmail4" class="form-label">Nota</label>
                                            <input type="email" class="form-control" id="note" placeholder="Nota">
                                        </div>
                                    </div>
                                    <a class="btn btn-primary mb-3" onclick="agragarHito()"><i class="fas fa-plus-circle"></i> Agregar hitos</a>

                                    <!-- <a  class="btn btn-primary3 mb-3" onclick="siguiente()">Crear Proyecto</a> -->

                                </form>
                            </div>

                        </div> <!-- end row-->
                    </div>
                    <!-- End Billing Information Content-->

                    <!-- Shipping Content-->
                    <div class="tab-pane" id="shipping-information" role="tabpanel">
                        <div class="row">
                            <div class="col-lg-12">
                                <h4 class="mt-2">Tareas de plantilla</h4>

                                <p class="text-muted mb-3">Complete el siguiente formulario para agregar las tareas.</p>

                                <div class="row">
                                    <div class="col-md-12" id="tareas">
                                        <div class="accordion accordion-flush" id="accordionFlushExample">



                                        </div>
                                    </div>

                                </div>
                                <!-- end row-->

                                <!-- type="submit" -->
                                <a class="btn btn-primary" id="btnGuardarPlantilla" onclick="guardarPlantilla()">
                                    <i class="fas fa-save"></i> Guardar
                                </a>
                            </div>

                        </div> <!-- end row-->
                    </div>
                    <!-- End Shipping Information Content-->

                </div> <!-- end tab content-->

            </div>

        </div>
    </div>
</div>


<?php
require 'includes/footer.php';
?> 

<script src="js/crear_plantilla.js?v1.0.0.0.0.8"></script>