<?php
$menu = "conductores";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Conductores</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Conductores</li>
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
                            <h5>Conductores en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button class="btn btn-block btn-primary" onclick="showAddModal()">Agregar Conductores</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-conductores">
                                    <thead>
                                        <tr>
                                            <th>Nombre</th>
                                            <th>Correo</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-conductores">
                                    </tbody>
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
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="addConductores" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Conductores</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Nombre del Conductor*</label>
                    <input class="form-control" type="text" id="nombre" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Correo:*</label>
                    <input class="form-control" type="text" id="correo" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Contraseña:*</label>
                    <input class="form-control" type="password" id="clave" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Confirmar Contraseña:*</label>
                    <input class="form-control" type="password" id="clave2" autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardar" onclick="guardarAsistente()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editConductores" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Editar Conductores</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id_conductor" hidden>
                    <label style="color: #707275">Modificar Nombre del Conductor:</label>
                    <input class="form-control" type="text" id="nombre_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Correo:*</label>
                    <input class="form-control" type="text" id="correo_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Modificar Contraseña:</label>
                    <input class="form-control" type="password" id="clave_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Confirmar Contraseña:</label>
                    <input class="form-control" type="password" id="clave2_edit" autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditar" onclick="editAsistente()" class="btn btn-primary">Modificar</button>
            </div>
        </div>
    </div>
</div>

<script>
    
    $(document).ready(function (){
        $("#espera").hide();
        $("#table_admins").hide();
        
        $.get('../api/v1/conductores/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["conductores"].forEach(function(conductores){
                    $("#body-conductores").append("<tr><td>" + conductores["nombre"] + "</td>" + "<td>" + conductores["correo"] + "</td>" + "<td><button onclick='showEditModal(" + conductores["id_conductor"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" + " <button title='Borrar' onclick='deleterecord(\"conductor\"," + conductores["id_conductor"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td></tr>");
                });
            }
        }).done(function(){
            $("#table_admins").show();
            $("#espera").hide();
            $('#table-conductores').DataTable({
                "language": {
                    "lengthMenu": "Mostrando _MENU_ resultados",
                    "zeroRecords": "No hay resultados para mostrar",
                    "info": "Mostrando pagina _PAGE_ de _PAGES_",
                    "infoEmpty": "No hay resultados",
                    "infoFiltered": "(filtrado de _MAX_ resultados totales)",
                    "search": "Buscar",
                },
                pageLength: 25,
                responsive: true,
                dom: '<"html5buttons"B>lTfgitp',
                buttons: [{extend: 'excel', title: 'Asistentes del Sistema'},
                          {extend: 'pdf', title: 'Asistentes del Sistema'},
                          {extend: 'print',
                           customize: function (win){
                               $(win.document.body).addClass('white-bg');
                               $(win.document.body).css('font-size', '10px');
                               $(win.document.body).find('table')
                                   .addClass('compact')
                                   .css('font-size', 'inherit');
                           }
                          }]
            });
        });
    });
    
    function showAddModal(){
        $("#addConductores").modal('toggle');
    }
    
    function showEditModal(id_conductor){
        $("#espera").show();
        $("#table_admins").hide();
        $.get('../api/v1/conductor/' + id_conductor, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#nombre_edit").val(returnedData["conductores"]["nombre"]);
                $("#correo_edit").val(returnedData["conductores"]["correo"]);
            }
        }).done(function(){
            $("#espera").hide();
            $("#table_admins").show();
            $("#editConductores").modal('toggle');
            $("#id_conductor").val(id_conductor);
        })
    }
    
    function guardarAsistente(){

        let nombre = $("#nombre").val();
        let correo = $("#correo").val();
        let clave = $("#clave").val();
        let claveConfirmar = $("#clave2").val();
        $("#btnGuardar").hide();
        
        if(nombre == "" || correo == "" || clave == "" || claveConfirmar == ""){
            SweetAlert("error", "Por favor llene todos los campos");
            $("#btnGuardar").show();
        }else{
            if(clave != claveConfirmar){
                SweetAlert("warning", "Las contraseñas ingresadas no coinciden");
                $("#btnGuardar").show();
            }else{
                $.post('../api/v1/conductores/create/',{
                    nombre: nombre,
                    correo: correo,
                    clave: clave,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "conductores.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnGuardar").show();
                    }
                });
            }
        }
    }
    
    function editAsistente(){
        let id_conductor = $("#id_conductor").val();
        let nombre = $("#nombre_edit").val();
        let correo = $("#correo_edit").val();
        let clave = $("#clave_edit").val();
        let claveConfirmar = $("#clave2_edit").val();
        $("#btnEditar").hide();
        
        if(nombre == "" || correo == "" || clave == "" || claveConfirmar == ""){
            SweetAlert("error", "Por favor llene todos los campos");
            $("#btnEditar").show();
        }else{
            if(clave != claveConfirmar){
                SweetAlert("warning", "Las contraseñas ingresadas no coinciden");
                $("#btnEditar").show();
            }else{
                $.post('../api/v1/conductor/edit/',{
                    id_conductor: id_conductor,
                    nombre: nombre,
                    correo: correo,
                    clave: clave,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "conductores.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnEditar").show();
                    }
                });
            }
        }
    }
</script>

<?php
include_once('includes/footer.php');
?>