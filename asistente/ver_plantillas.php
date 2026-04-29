<?php
require 'includes/header.php';
?>

<style>
    /* Columna Comentario (4ta columna -> index 3 en DataTables) */
    .col-comentario {
        width: 35% !important;
        max-width: 35% !important;
        white-space: normal !important;
        /* ✅ permite salto de línea */
        word-break: break-word;
        /* ✅ corta palabras largas */
    }

    /* Columna Comentario (4ta columna -> index 3 en DataTables) */
    .col-nombre {
        width: 35% !important;
        max-width: 35% !important;
        white-space: normal !important;
        /* ✅ permite salto de línea */
        word-break: break-word;
        /* ✅ corta palabras largas */
    }
</style>
<div class="content">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="">ARMORCAR</a></li>
                        <li class="breadcrumb-item active">Plantillas</li>
                    </ol>
                </div>
                <h4 class="page-title">Plantillas</h4>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-light py-2">
            <a href="crear_plantilla.php"><button class="btn btn-primary" type='button'>Crear Plantilla</button></a>
        </div>
        <div class="card-body px-2">
            <div class="row">
                <div class="col-lg-12">
                    <div class="tab-content">
                        <div class="tab-pane preview-tab-pane active">
                            <div class="table-responsive">
                                <!-- <div class="row" id="divespera">
                                    <button class="btn btn-primary" type="button" disabled="">
                                        <span class="spinner-border spinner-border-sm"></span>
                                        Cargando...
                                    </button>
                                </div> -->

                                <table class="table table-centered w-100 dt-responsive nowrap" id="templateDatatable">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="align-middle">Nombre plantilla</th>
                                            <th class="text-center align-middle">Defecto</th>
                                            <th class="text-center align-middle">Número de hitos</th>
                                            <th class="align-middle">Comentario</th>
                                            <th class="text-center align-middle">Fecha de actualización</th>
                                            <th class="text-center align-middle">Estado</th>
                                            <th class="text-center align-middle">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="Producto-data">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="js/ver_plantillas.js?v=0.0.4"></script>
<?php
require 'includes/footer.php';
?>