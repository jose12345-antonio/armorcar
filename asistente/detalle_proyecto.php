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
                        <li class="breadcrumb-item"><a href="./trackers.php">ARMORCAR</a></li>
                        <li class="breadcrumb-item active"><a href="javascript: void(0);">Seguimiento de proyecto</a></li>
                        <!-- <li class="breadcrumb-item active">CRM</li> -->
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <!-- end page title -->
    <div class="row">
        <div class="col-xxl-8 col-lg-8 col-md-8 col-sm-12">
            <div class="card">
                <div class="card-header bg-light p-1">
                    <div class="row">
                        <div class="col-lg-12 d-flex justify-content-between align-items-center">
                            <h4 class="page-title"><i class="ri-suitcase-line me-1"></i>Seguimiento de proyecto</h4>
                            <div class="">
                                <div id="estadoC">
                                    <div id="estado" class="badge bg-secondary text-light p-1">En proceso</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body p-1">
                    <div class="row justify-content-center">
                        <div class="" style="overflow-x: overlay; height: 215px;">
                            <div class="row justify-content-center">
                                <div class="col-lg-12 col-md-12 col-sm-12 d-flex justify-content-center">
                                    <div class="px-3" style="overflow-x: overlay; height: 215px;">
                                        <div class="horizontal-steps mt-2 pb-2" id="tooltip-container">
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
        </div>
        <div class="col-xxl-4 col-lg-4 col-md-4 col-sm-12 p-0">
            <div class="card">
                <div class="card-header p-1 bg-light">
                    <h4>Progreso del Proyecto</h4>
                </div>
                <div class="card-body p-1">
                    <div class="text-center d-flex justify-content-center align-items-center">
                        <div id="progressList">

                        </div>

                    </div>
                    <div class="row mt-2">
                        <div class="col-6 mb-2 border-end">
                            <div class="text-center">
                                <h4 id="tareasPendientes"></h4>
                                <p class="text-muted mb-0 h6">
                                    <i class="mdi mdi-circle text-primary"></i> Tareas Pendientes

                                </p>
                            </div>
                        </div>
                        <div class="col-6 mb-2">
                            <div class="text-center">
                                <h4 id="TareasCompletadas"></h4>
                                <p class="fw-semibold text-muted mb-0 h6">
                                    <i class="mdi mdi-circle text-success"></i> Tareas Completadas
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row g-2">

        <!-- Cliente -->
        <div class="col-lg-4 col-md-4">
            <div class="card w-100">
                <div class="card_header bg-light py-1 d-flex align-items-center justify-content-between">
                    <div class="m-1">
                        <h5 id="customerName" class="mb-0">
                            <i class="ri-user-line me-1"></i> Cliente
                        </h5>
                    </div>
                    <div class="px-2 py-1 rounded bg-light border">
                        <h6 id="customerOrden" class="mb-0 text-dark"></h6>
                    </div>
                </div>

                <div class="card-body py-1">
                    <p class="mb-0 border-bottom small">
                        <strong><i class="ri-file-list-3-line me-1"></i> Información del cliente</strong>
                    </p>


                    <p id="customerExportador" class="mb-0 small"></p>
                    <p id="customerTipoContenedor" class="mb-0 small"></p>
                    <p id="customerFechaEmision" class="mb-0 small d-none"></p>
                    <hr class="my-1">
                    <p class="border-bottom mb-0 small">
                        <strong><i class="ri-file-list-3-line me-1"></i> Información de la cita</strong>
                    </p>
                    <p id="customerBooking" class="mb-0 small"></p>
                    <p id="customerMotivo" class="mb-0 small"></p>
                </div>
            </div>
        </div>

        <!-- Vehículo -->
        <div class="col-lg-4 col-md-4">
            <div class="card w-100">
                <div class="card_header bg-light py-1">
                    <div class="m-1">
                        <h5 id="vehiculoTitle" class="mb-0">
                            <i class="ri-truck-line me-1"></i> Vehículo
                        </h5>
                    </div>
                </div>

                <div class="card-body py-1">
                    <p class="mb-0 border-bottom small">
                        <strong><i class="ri-car-line me-1"></i> Información del vehículo</strong>
                    </p>

                    <p id="vehiculoMarca" class="mb-0 small"></p>
                    <p id="vehiculoModelo" class="mb-0 small"></p>
                    <p id="vehiculoPlaca" class="mb-0 small"></p>
                    <p id="vehiculoChasis" class="mb-0 small"></p>
                    <p id="vehiculoColor" class="mb-0 small"></p>
                </div>
            </div>
        </div>

        <!-- Taller / Plan -->
        <div class="col-lg-4 col-md-4">
            <div class="card w-100">
                <div class="card_header bg-light py-1">
                    <div class="m-1">
                        <h5 id="tallerPlanTitle" class="mb-0">
                            <i class="ri-tools-line me-1"></i> Taller / Plan
                        </h5>
                    </div>
                </div>

                <div class="card-body py-1">
                    <p class="mb-0 border-bottom small">
                        <strong><i class="ri-settings-3-line me-1"></i> Información del taller y plan</strong>
                    </p>

                    <p id="tallerNombre" class="mb-0 small"></p>
                    <p id="tallerDireccion" class="mb-0 small"></p>
                    <p id="tallerTelefono" class="mb-0 small"></p>

                    <hr class="my-1">

                    <p id="planNombre" class="mb-0 small"></p>
                    <p id="planCaracteristicas" class="mb-0 small d-none"></p>
                    <p id="planTiempo" class="mb-0 small d-none"></p>
                </div>
            </div>
        </div>

    </div>
    <div class="row">
        <div class="col-xxl-12 col-xl-12">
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
            </div>
        </div>
    </div>

</div>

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


<div class="modal fade" id="modalFormularioRegistrado" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="modalFormularioTitle">Formulario registrado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button> 
            </div> 

            <div class="modal-body" id="modalFormularioBody">
                <div class="text-center py-4">
                    <div class="spinner-border" role="status"></div>
                    <div class="mt-2">Cargando...</div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>

        </div>
    </div>
</div>

<script src="../theme/assets/vendor/apexcharts/apexcharts.min.js"></script>
<script src="js/seguimiento_proyecto_v2.js?v=<?php echo time(); ?>"></script>
<?php
require 'includes/footer.php';
?>
