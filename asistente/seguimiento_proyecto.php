<?php
require 'includes/header.php';

$id_proyecto = $_GET["id_proyecto"];
if ($id_proyecto) {
    $input_id_proyecto = "<input type='hidden' id='id_proyecto' value='$id_proyecto' >";
    echo $input_id_proyecto;
}

foreach ($permisos["data"] as $key => $value) {
    if ($value["permiso"] == "Project_Management" && $value["valor"] == "false") {
        echo "<script>window.location.href = 'trackers.php'</script>";
    }
}
?>

<!--script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></!--script-->
<link href="https://cdnjs.cloudflare.com/ajax/libs/clockpicker/0.0.7/bootstrap-clockpicker.min.css" rel="stylesheet" type="text/css">
<link href="https://weareoutman.github.io/clockpicker/dist/jquery-clockpicker.min.css" rel="stylesheet" />

<div class="container-fluid">
    <!-- start page title -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="./trackers.php">Transteiner</a></li>
                        <li class="breadcrumb-item active"><a href="javascript: void(0);">Seguimiento de proyecto</a></li>
                        <!-- <li class="breadcrumb-item active">CRM</li> -->
                    </ol>
                </div>
                <h4 class="page-title">Seguimiento de proyecto</h4>
            </div>
        </div>
    </div>
    <!-- end page title -->
    <div class="row">
        <div class="col-xxl-8 col-lg-8 col-md-8 col-sm-12">
            <div class="card">
                <div class="row">
                    <div class="col-lg-12 text-center">
                        <h4 class="page-title"><i class="ri-suitcase-line me-1"></i>Seguimiento de proyecto</h4>
                    </div>
                    <div class=""> <!-- card-img-overlay -->
                        <div id="estadoC">
                            <div id="estado" class="badge bg-secondary text-light p-1">En proceso</div>
                        </div>
                    </div>
                </div>
                <div class="row justify-content-center">
                    <div class="" style="overflow-x: overlay; height: 225px;">
                        <div class="row justify-content-center">
                            <div class="col-lg-8 col-md-8 col-sm-8 d-flex justify-content-center">
                                <div class="px-3" style="overflow-x: overlay; height: 225px;">
                                    <div class="horizontal-steps mt-4 mb-4 pb-2" id="tooltip-container">
                                        <div class="horizontal-steps-content" id="items">

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-4 col-lg-4 col-md-4 col-sm-12">
            <div class="text-center card">
                <h3>Progreso del Proyecto</h3>
                <div class="text-center d-flex justify-content-center align-items-center">
                    <div id="progressList">

                    </div>

                </div>
                <div class="row mt-3">
                    <div class="col-6 mb-2 border-end">
                        <div class="text-center">
                            <h3 id="tareasPendientes"></h3>
                            <p class="text-muted mb-0">
                                <i class="mdi mdi-circle text-primary"></i> Tareas Pendientes

                            </p>
                        </div>
                    </div>
                    <div class="col-6 mb-2">
                        <div class="text-center">
                            <h3 id="TareasCompletadas"></h3>
                            <p class="fw-semibold text-muted mb-0">
                                <i class="mdi mdi-circle text-success"></i> Tareas Completadas
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-xxl-9 col-xl-9">
            <div class="row">
                <div class="col-lg-12 col-xxl-12 col-sm-12">
                    <div class="card">
                        <div class="tab-content bg-info d-none" id="final">
                            <div class="mb-3 mt-3 col-lg-12 text-center">
                                <h3 class="form-label text-white">Proyecto Finalizada</h3>
                            </div>
                        </div>
                        <div class="card-body p-0" id="cuadrosTareas">
                            <div id="cuadroList">

                            </div>
                            <div class="tab-content">
                                <div class="tab-pane show active" id="completed">
                                    <div class="card-body">
                                        <div class="mt-3 row" id="taskCompleted">
                                            <div class="mb-3 col-lg-12 text-center">
                                                <label class="form-label">No data</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane" id="toDo">
                                    <div class="card-body">
                                        <div class="mt-3 row" id="taskToDo">
                                            <div class="mb-3 col-lg-12 text-center">
                                                <label class="form-label">No data</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane" id="files">

                                    <div class="card-body px-0 py-0">
                                        <ul class="conversation-list px-3" data-simplebar="init" style="max-height: 554px">
                                            <div class="simplebar-wrapper" style="margin: 0px -24px;">
                                                <div class="simplebar-height-auto-observer-wrapper">
                                                    <div class="simplebar-height-auto-observer"></div>
                                                </div>
                                                <div class="simplebar-mask" style="">
                                                    <div class="simplebar-offset" style="right: 0px; bottom: 0px;">
                                                        <div class="simplebar-content-wrapper" tabindex="0" role="region" aria-label="scrollable content" style="height: auto; overflow: hidden scroll;">
                                                            <div class="simplebar-content" style="padding: 0px 24px;">
                                                                <div class="row">
                                                                    <div class="mb-3 col-lg-12" id="filesExtra">

                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="simplebar-placeholder" style="width: auto; height: 480px;"></div>
                                            </div>

                                            <div class="simplebar-track simplebar-horizontal" style="visibility: hidden;">
                                                <div class="simplebar-scrollbar" style="width: 0px; display: none;"></div>
                                            </div>
                                            <div class="simplebar-track simplebar-vertical" style="visibility: visible;">
                                                <div class="simplebar-scrollbar" style="height: 313px; transform: translate3d(0px, 0px, 0px); display: block;"></div>
                                            </div>
                                        </ul>
                                    </div>
                                    <div class="border rounded mt-4" id="contenedorSent">
                                        <div class="p-2 bg-light d-flex justify-content-between align-items-center">
                                            <input type="file" id="img" style="display:none;" accept="image/*,.pdf" multiple>
                                            <input type='hidden' id='numeroContenedor' />
                                            <div class="row">
                                                <a onclick='asignarChat()' title='Assign roles' class="btn" id="btnAsignar"><i class="ri-user-line widget-icon rounded-circle bg-info-lighten text-black mb-0 pb-0"></i></a>
                                                <label class="form-label text-center m-0 p-0">Asignar</label>
                                            </div>

                                            <button type="submit" class="btn btn-sm btn-info text-right" onclick="subirFilesExtra()"><i class='ri-attachment-line'></i> Enviar Archivo</button>
                                            <!--button type="submit" class="btn btn-sm btn-success text-right" onclick="subirFilesExtra('G')"><i class='ri-attachment-line'></i> Send to group</!--button-->
                                        </div>
                                    </div>

                                </div>
                                <div class="tab-pane" id="info">
                                    <div class="card-body">
                                        <div class="mt-3 row" id="taskInfo">
                                            <div class="mb-3 col-lg-12 text-center">
                                                <label class="form-label">No data</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane" id="notes">

                                    <div class="card-body px-0 py-0">
                                        <ul class="conversation-list px-3" data-simplebar="init" style="max-height: 554px">
                                            <div class="simplebar-wrapper" style="margin: 0px -24px;">
                                                <div class="simplebar-height-auto-observer-wrapper">
                                                    <div class="simplebar-height-auto-observer"></div>
                                                </div>
                                                <div class="simplebar-mask" style="">
                                                    <div class="simplebar-offset" style="right: 0px; bottom: 0px;">
                                                        <div class="simplebar-content-wrapper" tabindex="0" role="region" aria-label="scrollable content" style="height: auto; overflow: hidden scroll;">
                                                            <div class="simplebar-content" style="padding: 0px 24px;">
                                                                <div class="row">
                                                                    <div class="mb-3 col-lg-12" id="taskNotes">

                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="simplebar-placeholder" style="width: auto; height: 480px;"></div>
                                            </div>

                                            <div class="simplebar-track simplebar-horizontal" style="visibility: hidden;">
                                                <div class="simplebar-scrollbar" style="width: 0px; display: none;"></div>
                                            </div>
                                            <div class="simplebar-track simplebar-vertical" style="visibility: visible;">
                                                <div class="simplebar-scrollbar" style="height: 313px; transform: translate3d(0px, 0px, 0px); display: block;"></div>
                                            </div>
                                        </ul>
                                    </div>
                                    <div class="border rounded mt-4" id="contenedorSent">
                                        <textarea id="mensaje" rows="3" class="form-control border-0 resize-none" placeholder="Comentar..."></textarea>
                                        <div class="p-2 bg-light d-flex justify-content-between align-items-center">
                                            <!-- <button type="submit" class="btn btn-sm btn-success text-right" onclick="guardarMensaje('C')"><i class='uil uil-message me-1'></i>Send to clien</button> -->
                                            <button type="submit" class="btn btn-sm btn-success text-right" onclick="guardarMensaje('G')"><i class='uil uil-message me-1'></i>Enviar al Grupo</button>
                                        </div>
                                    </div>

                                </div>
                                <div class="tab-pane" id="googleMaps">
                                    <div class="card-body">
                                        <div class="mt-3 row" id="taskGoogleMaps">
                                            <div class="mb-3 col-lg-12 text-center">

                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
                <div class="col-lg-12 col-xxl-12 col-sm-12">
                    <div class="card">
                        <div class="card_header bg-light bg-opacity-50">
                            <div class="float-start m-1">
                                <h4 id="#"> <i class="ri-user-location-fill"></i> UBICACIÓN DEL CHOFER </h4>
                            </div>
                        </div>
                        <div class="card-body">
                            <div>
                                <div id="map" style="height:500px;width:100%;"></div>
                            </div>

                        </div> <!-- end card-body -->
                    </div> <!-- end card-->
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-xl-3">
            <div class="row">
                <div class="col-lg-12 colxxl-12 col-sm-12">
                    <div class="card">
                        <div class="card_header bg-light bg-opacity-50">
                            <div class="float-start m-1">
                                <h4 id="customerName"> <i class=" ri-user-line"></i> <!-- Nombre Cliente --> </h4>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="mb-1 border-bottom"><strong> Información de Guía:</strong></p>
                            <p id="customerBooking"><!--California, USA--></p>
                            <p id="customerOrden"><!--California, USA--></p>
                            <p id="customerMotivo"><!--support@coderthemes.com--></p>
                            <p id="customerExportador"><!--+1 456 9595 9594--></p>
                            <p id="customerTipoContenedor"><!--California, USA--></p>
                            <p id="customerFechaEmision"><!--California, USA--></p>
                        </div> <!-- end card-body -->
                    </div> <!-- end card-->
                </div>
                <div class="col-lg-12 colxxl-12 col-sm-12">
                    <div class="card">
                        <div class="card_header bg-light bg-opacity-50">
                            <div class="float-start m-1">
                                <h4 id="customerChofer"> <!-- Nombre Cliente --> </h4>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="mb-1 border-bottom"><strong> Información de Transporte:</strong></p>
                            <p id="customerCarro"><!--California, USA--></p>
                            <p id="customerChasis"><!--California, USA--></p>
                            <p id="customerGenerador"><!--support@coderthemes.com--></p>
                        </div> <!-- end card-body -->
                    </div> <!-- end card-->
                </div>
                <div class="col-lg-12 colxxl-12 col-sm-12">
                    <div class="card">
                        <div class="card_header bg-light bg-opacity-50">
                            <div class="float-start m-1">
                                <h4 id="customerTerminal"> <!-- Nombre Cliente --> </h4>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="mb-1 border-bottom"><strong> Información del Terminal:</strong></p>
                            <p id="customerNaviera"><!--California, USA--></p>
                            <p id="customerBuque"><!--California, USA--></p>
                            <p id="customerViaje"><!--support@coderthemes.com--></p>
                            <p id="customerSelloNaviera"><!--+1 456 9595 9594--></p>
                            <p id="customerSelloPlanta"><!--California, USA--></p>
                        </div> <!-- end card-body -->
                    </div> <!-- end card-->
                </div>
            </div>
        </div>
        <div class="col-xxl-4 col-xl-4 d-none" id="viewVehiculo">
            <div class="card">
                <div class="card-body">
                    <div class="float-start">
                        <h4 id="nombreVehiculo"> <i class=" ri-user-line"></i> <!-- Nombre Cliente --> </h4>
                    </div>
                    <div class="dropdown float-end">
                        <a href="#" class="dropdown-toggle arrow-none card-drop" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="uil-external-link-alt text-info"></i>
                        </a>
                    </div>
                    <div class="mt-5">
                        <p class="mt-4 mb-1"><strong> Información del vehículo:</strong></p>
                        <p id="marcaVehiculo"><i class="uil uil-trademark text-info"></i><!--support@coderthemes.com--></p>
                        <p id="modeloVehiculo"><i class="mdi-lock-pattern text-info"></i><!--+1 456 9595 9594--></p>
                        <p id="capacidadVehiculo"><i class="mdi-weight text-info"></i><!--California, USA--></p>
                    </div>

                    <hr class="">
                </div> <!-- end card-body -->
            </div> <!-- end card-->
        </div>
        <div class="col-xxl-4 col-xl-4 d-none" id="viewChofer">
            <div class="card">
                <div class="card-body">
                    <div class="float-start">
                        <h4 id="nombreChofer"> <i class=" ri-user-line"></i> <!-- Nombre Cliente --> </h4>
                    </div>
                    <div class="dropdown float-end">
                        <a href="#" class="dropdown-toggle arrow-none card-drop" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="uil-external-link-alt text-info"></i>
                        </a>
                    </div>
                    <div class="mt-5">
                        <p class="mt-4 mb-1"><strong> Información del chofer:</strong></p>
                        <p id="choferEmail"><i class="uil uil-at text-info"></i><!--support@coderthemes.com--></p>
                        <p id="choferPhone"><i class=" ri-smartphone-line text-info"></i><!--+1 456 9595 9594--></p>
                        <p id="nombreLicencia"><i class="mdi-card-account-details text-info"></i><!--California, USA--></p>
                    </div>

                    <hr class="">

                </div> <!-- end card-body -->
            </div> <!-- end card-->
        </div>
        <div class="col-xxl-4 col-xl-4 d-none" id="viewRuta">

        </div>
    </div>

</div>
<!-- <script async defer src="https://maps.googleapis.com/maps/api/js?key=AIzaSyAO-o5grVvaS5wwq6CFZ3-VBOMBzSclCEg"></script> -->
<script async defer src="https://maps.googleapis.com/maps/api/js?key=AIzaSyAO-o5grVvaS5wwq6CFZ3-VBOMBzSclCEg"></script>
<script src="../theme/assets/vendor/apexcharts/apexcharts.min.js"></script>
<script src="js/seguimiento_proyecto_v2.js?v28"></script>
<?php
require 'includes/footer.php';
?>

<script>
    function initMap() {

        $.post("../api/example/transteiner/getUbicacionChoferByProyecto", {
            id_proyecto: id_proyecto
        }, function(returnedData) {

            returned = JSON.parse(returnedData)

            if (returned.error == false) {

                console.log(returned.data)
                if (returned.data.length != 0) {
                    var locationA = {
                        lat: parseFloat(returned.data.latitude),
                        lng: parseFloat(returned.data.longitude)
                    };
                    var mapOptions = {
                        center: locationA,
                        zoom: 14
                    };

                    var map = new google.maps.Map(document.getElementById("map"), mapOptions);
                    new google.maps.Marker({
                        position: locationA,
                        map: map,
                        title: 'Ubicación del Chofer - ' + returned.data.direccion
                    });

                } else {
                    var locationA = {
                        lat: -2.21945383652293,
                        lng: -79.93962472097452
                    };
                    var mapOptions = {
                        center: locationA,
                        zoom: 14
                    };

                    var map = new google.maps.Map(document.getElementById("map"), mapOptions);
                    new google.maps.Marker({
                        position: locationA,
                        map: map,
                        title: 'Ubicación del Chofer'
                    });

                }


            }

        })
    }

    // Attach the initMap function to the global window object
    window.initMap = initMap;

    // Ensure the map initializes when the API is loaded
    google.maps.event.addDomListener(window, 'load', initMap);
</script>