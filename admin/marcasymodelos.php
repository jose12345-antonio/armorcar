<?php
$menu = "info_sistema";
$sub_menu = "_marcasymodelos";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Información del sistema</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Marcas y modelos</li>
        </ol>
    </div>
</div>

<div class="wrapper wrapper-content">
    <div class="row">
        <div class="col-lg-12">
            <div class="row">
                <div class="col-lg-12">
                    <div class="ibox">
                        <div class="ibox-title">
                            <h5>Marcas y modelos de vehículos</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button style="background-color: #c36d15" class="btn btn-block btn-primary"
                                    onclick="showAddModal()">
                                    Agregar marca o modelo
                                </button>
                            </div>
                            <br />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="row">
                <div class="col-lg-6">
                    <div class="ibox">
                        <div class="ibox-title">
                            <h5>Marcas de vehículos</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="tabla-marcas">
                                    <thead>
                                        <tr>
                                            <th>Marca</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-marcas"></tbody>
                                </table>
                            </div>
                            <div class="spiner-example" id="espera">
                                <div class="sk-spinner sk-spinner-chasing-dots">
                                    <div class="sk-dot1"></div>
                                    <div class="sk-dot2"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="ibox">
                        <div class="ibox-title">
                            <h5>Modelo de vehículos</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="tabla-modelo">
                                    <thead>
                                        <tr>
                                            <th>Modelo</th>
                                            <th>Marca</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-modelos"></tbody>
                                </table>
                            </div>
                            <div class="spiner-example" id="espera_modelo">
                                <div class="sk-spinner sk-spinner-chasing-dots">
                                    <div class="sk-dot1"></div>
                                    <div class="sk-dot2"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="addMarcaModelo" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span><span class="sr-only">Close</span>
                </button>
                <h4 class="modal-title">Agregar Marcas y Modelos</h4>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" id="myTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="marca-tab" data-toggle="tab" data-target="#marca"
                            type="button" role="tab" aria-controls="marca" aria-selected="true">
                            Marca
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="modelo-tab" data-toggle="tab" data-target="#modelo" type="button"
                            role="tab" aria-controls="modelo" aria-selected="false">
                            Modelo
                        </button>
                    </li>
                </ul>
                <div class="tab-content" id="myTabContent">
                    <div class="tab-pane fade show active" <z id="marca" role="tabpanel" aria-labelledby="marca-tab">
                        <div class="form-group" style="padding: 10px;">
                            <label style="color: #707275">Marca:*</label>
                            <input class="form-control" type="text" id="marca_guardar" autocomplete="off" />
                        </div>
                    </div>
                    <div class="tab-pane fade" id="modelo" role="tabpanel" aria-labelledby="modelo-tab">
                        <div class="form-group" style="padding: 10px;">
                            <div class="form-group">
                                <label style="color: #707275">Marca Vehículo:*</label>
                                <select id="marca_vehiculo" class="select2_demo_1 form-control">
                                    <option value="0">Seleccione una marca</option>
                                </select>
                                <!--  <input class="form-control" type="text" id="tipo" autocomplete="off"> -->
                            </div>
                            <label style="color: #707275">Modelo:*</label>
                            <input class="form-control" type="text" id="modelo_guardar" autocomplete="off" />
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">
                    Cerrar
                </button>
                <button type="button" id="btnGuardar" onclick="guardaMarcaModelo()" class="btn btn-primary">
                    Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editMarcaModelo" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span><span class="sr-only">Close</span>
                </button>
                <h4 class="modal-title">Agregar Marcas y Modelos</h4>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" id="myTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="marca-tab" data-toggle="tab" data-target="#marca"
                            type="button" role="tab" aria-controls="marca" aria-selected="true">
                            Marca
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="modelo-tab" data-toggle="tab" data-target="#modelo" type="button"
                            role="tab" aria-controls="modelo" aria-selected="false">
                            Modelo
                        </button>
                    </li>
                </ul>
                <div class="tab-content" id="myTabContent">
                    <div class="tab-pane fade show active" <z id="marca" role="tabpanel" aria-labelledby="marca-tab">
                        <div class="form-group" style="padding: 10px;">
                            <label style="color: #707275">Marca:*</label>
                            <input class="form-control" type="text" id="marca_guardar" autocomplete="off" />
                        </div>
                    </div>
                    <div class="tab-pane fade" id="modelo" role="tabpanel" aria-labelledby="modelo-tab">
                        <div class="form-group" style="padding: 10px;">
                            <div class="form-group">
                                <label style="color: #707275">Marca Vehículo:*</label>
                                <select id="marca_vehiculo" class="select2_demo_1 form-control">
                                    <option value="0">Seleccione una marca</option>
                                </select>
                                <!--  <input class="form-control" type="text" id="tipo" autocomplete="off"> -->
                            </div>
                            <label style="color: #707275">Modelo:*</label>
                            <input class="form-control" type="text" id="modelo_guardar" autocomplete="off" />
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">
                    Cerrar
                </button>
                <button type="button" id="btnGuardar" onclick="editMarcaModelo()" class="btn btn-primary">
                    Guardar
                </button>
            </div>
        </div>
    </div>
</div>



<script>
    $(document).ready(function () {
        $("#table-talleres").hide();

        $.get("../api/v1/marca_vehiculo/all/", {}, function (returnedData) {
            if (returnedData["error"] == false) {
                returnedData["marcas"].forEach(function (marca) {
                    $("#marca_vehiculo").append(
                        "<option value='" +
                        marca["id"] +
                        "'>" +
                        marca["descripcion"] +
                        "</option>"
                    );
                    $("#body-marcas").append(
                        "<tr><td>" +
                        marca["descripcion"] +
                        "</td><td><button onclick='showEditModal(" +
                        marca["id"] +
                        ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" +
                        " <button title='Borrar' onclick='deleterecord(\"marca_vehiculo\"," +
                        marca["id"] +
                        ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" +
                        "</td></tr>"
                    );
                });
                $("#marca_vehiculo").children().first().remove();
            }
        }).done(function () {
            $("#table-talleres").show();
            $("#espera").hide();
            $("#tabla-marcas").DataTable({
                ordering: false,
                language: {
                    lengthMenu: "Mostrando _MENU_ resultados",
                    zeroRecords: "No hay resultados para mostrar",
                    info: "Mostrando pagina _PAGE_ de _PAGES_",
                    infoEmpty: "No hay resultados",
                    infoFiltered: "(filtrado de _MAX_ resultados totales)",
                    search: "Buscar",
                },
                pageLength: 25,
                responsive: true,
                dom: '<"html5buttons"B>lTfgitp',
                buttons: [
                    { extend: "excel", title: "Marcas" },
                    { extend: "pdf", title: "Marcas" },
                    {
                        extend: "print",
                        customize: function (win) {
                            $(win.document.body).addClass("white-bg");
                            $(win.document.body).css("font-size", "10px");
                            $(win.document.body)
                                .find("table")
                                .addClass("compact")
                                .css("font-size", "inherit");
                        },
                    },
                ],
            });
        });

        $.get("../api/v1/modelo_vehiculo/all/", {}, function (returnedData) {
            if (returnedData["error"] == false) {
                returnedData["modelos"].forEach(function (modelo) {
                    $("#body-modelos").append(
                        "<tr><td>" +
                        modelo["descripcion"] +
                        "</td><td>" +
                        modelo["marca"]["descripcion"] +
                        "</td><td><button onclick='showEditModal(" +
                        modelo["id"] +
                        ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" +
                        " <button title='Borrar' onclick='deleterecord(\"modelo_vehiculo\"," +
                        modelo["id"] +
                        ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" +
                        "</td></tr>"
                    );
                });
            }
        }).done(function () {
            $("#table-talleres").show();
            $("#espera_modelo").hide();
            $("#tabla-modelos").DataTable({
                ordering: false,
                language: {
                    lengthMenu: "Mostrando _MENU_ resultados",
                    zeroRecords: "No hay resultados para mostrar",
                    info: "Mostrando pagina _PAGE_ de _PAGES_",
                    infoEmpty: "No hay resultados",
                    infoFiltered: "(filtrado de _MAX_ resultados totales)",
                    search: "Buscar",
                },
                pageLength: 25,
                responsive: true,
                dom: '<"html5buttons"B>lTfgitp',
                buttons: [
                    { extend: "excel", title: "Modelos" },
                    { extend: "pdf", title: "Modelos" },
                    {
                        extend: "print",
                        customize: function (win) {
                            $(win.document.body).addClass("white-bg");
                            $(win.document.body).css("font-size", "10px");
                            $(win.document.body)
                                .find("table")
                                .addClass("compact")
                                .css("font-size", "inherit");
                        },
                    },
                ],
            });
        });
    });

    function showAddModal() {
        $("#addMarcaModelo").modal("toggle");
    }

    function guardaMarcaModelo() {
        let marca = $("#marca_guardar").val();
        let modelo = $("#modelo_guardar").val();
        let marca_vehiculo = $("#marca_vehiculo").val();
        if ($("#marca-tab").hasClass("active")) {
            if (marca == "") {
                SweetAlert("error", "Por favor ingrese una marca para guardar");
            } else {
                $("#btnGuardar").hide();
                $.post(
                    "../api/v1/marca_vehiculo/create",
                    {
                        marca: marca,
                    },
                    function (returnedData) {
                        if (returnedData["error"] == false) {
                            SweetAlert(
                                "url_success",
                                returnedData["msg"],
                                "marcasymodelos.php"
                            );
                        } else {
                            SweetAlert("error", returnedData["msg"]);
                            $("#btnGuardar").show();
                        }
                    }
                );
            }
        } else {
            if (modelo == "") {
                SweetAlert("error", "Por favor ingrese un modelo para guardar");
            } else {
                $("#btnGuardar").hide();
                $.post(
                    "../api/v1/modelo_vehiculo/create",
                    {
                        modelo: modelo,
                        marca: marca_vehiculo
                    },
                    function (returnedData) {
                        if (returnedData["error"] == false) {
                            SweetAlert(
                                "url_success",
                                returnedData["msg"],
                                "marcasymodelos.php"
                            );
                        } else {
                            SweetAlert("error", returnedData["msg"]);
                            $("#btnGuardar").show();
                        }
                    }
                );
            }
        }
    }

    function showEditModal(id_taller) {
        $("#espera").show();
        $("#table-admins").hide();
        $.get("../api/v1/blindaje/" + id_taller, {}, function (returnedData) {
            if (returnedData["error"] == false) {
                $("#nombre_edit").val(returnedData["taller"]["tipo_blindaje"]);
                $("#direccion_edit").val(returnedData["taller"]["descripcion"]);
            }
        }).done(function () {
            $("#espera").hide();
            $("#table-talleres").show();
            $("#editTaller").modal("toggle");
            $("#id_taller").val(id_taller);
        });
    }

    function editarTaller() {
        let id_taller = $("#id_taller").val();
        let nombre = $("#nombre_edit").val();
        let direccion = $("#direccion_edit").val();

        if (nombre == "") {
            SweetAlert("error", "Por favor escriba el nombre del Blindaje");
        } else {
            if (direccion == "") {
                SweetAlert("error", "Por favor escriba la descripcion del blindaje");
            } else {
                $("#btnEditar").hide();
                $.post(
                    "../api/v1/blindaje/edit/",
                    {
                        id_taller: id_taller,
                        nombre: nombre,
                        direccion: direccion,
                    },
                    function (returnedData) {
                        if (returnedData["error"] == false) {
                            SweetAlert(
                                "url_success",
                                returnedData["msg"],
                                "tipo_blindaje.php"
                            );
                        } else {
                            SweetAlert("error", returnedData["msg"]);
                            $("#btnEditar").show();
                        }
                    }
                );
            }
        }
    }
</script>

<?php
include_once('includes/footer.php');
?>