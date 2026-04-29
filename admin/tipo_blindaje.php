<?php
$menu = "info_sistema";
$sub_menu = "_nivelblindaje";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Blindajes</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Niveles Blindajes</li>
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
                            <h5>Blindajes en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button style="background-color: #C36D15;" class="btn btn-block btn-primary" onclick="showAddModal()">Agregar Blindaje</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-talleres">
                                    <thead>
                                        <tr>
                                            <th>Nivel de Blindaje</th>
                                            <th>Descripcion</th>                                            
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-talleres">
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

<div class="modal inmodal" id="addTaller" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Blindaje</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Nombre:*</label>
                    <input class="form-control" type="text" id="nombre" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Descripcion:*</label>
                    <input class="form-control" type="text" id="direccion" autocomplete="off">
                </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardar" onclick="guardarTaller()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editTaller" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Modificar Blindaje</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id_taller" hidden>
                    <label style="color: #707275">Nombre:</label>
                    <input class="form-control" type="text" id="nombre_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Descipcion:</label>
                    <input class="form-control" type="text" id="direccion_edit" autocomplete="off">
                </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditar" onclick="editarTaller()" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function (){
        
        $("#table-talleres").hide();
        
        $.get('../api/v1/blindaje/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["niveles_blindaje"].forEach(function(taller){
                    $("#body-talleres").append("<tr><td>" + taller["tipo_blindaje"] + "</td><td>" + taller["descripcion"] + "</td><td><button onclick='showEditModal(" + taller["id_blindaje"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" + " <button title='Borrar' onclick='deleterecord(\"blindaje\"," + taller["id_blindaje"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td></tr>");
                });
            }
        }).done(function(){
            $("#table-talleres").show();
            $("#espera").hide();
            $('#table-talleres').DataTable({
                ordering: false,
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
                buttons: [{extend: 'excel', title: 'Talleres del Sistema'},
                          {extend: 'pdf', title: 'Talleres del Sistema'},
                          {extend: 'print',
                           customize: function (win){
                               $(win.document.body).addClass('white-bg');
                               $(win.document.body).css('font-size', '10px');
                               $(win.document.body).find('table')
                                   .addClass('compact')
                                   .css('font-size', 'inherit');
                           }
                          }],
            });
        })
    });
    
    function showAddModal(){
        $("#addTaller").modal('toggle');
    }
    
    function guardarTaller(){
        let nombre = $("#nombre").val();
        let direccion = $("#direccion").val();
        
        
        if(nombre == ""){
            SweetAlert("error", "Por favor escriba el Nivel del Blindaje");
        }else{
            if(direccion == ""){
                SweetAlert("error", "Por favor escriba la descripcion del Blindaje");
            }else{
                $("#btnGuardar").hide();
                $.post('../api/v1/blindaje/create/', {
                    nombre: nombre,
                    direccion: direccion,

                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "tipo_blindaje.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnGuardar").show();
                    }
                });
            }
        }
    }
    
    function showEditModal(id_taller){
        $("#espera").show();
        $("#table-admins").hide();
        $.get('../api/v1/blindaje/' + id_taller, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#nombre_edit").val(returnedData["taller"]["tipo_blindaje"]);
                $("#direccion_edit").val(returnedData["taller"]["descripcion"]);

            }
        }).done(function(){
            $("#espera").hide();
            $("#table-talleres").show();
            $("#editTaller").modal('toggle');
            $("#id_taller").val(id_taller);
        })
    }
    
    function editarTaller(){
        let id_taller = $("#id_taller").val();
        let nombre = $("#nombre_edit").val();
        let direccion = $("#direccion_edit").val();
      
        
        if(nombre == ""){
            SweetAlert("error", "Por favor escriba el nombre del Blindaje");
        }else{
            if(direccion == ""){
                SweetAlert("error", "Por favor escriba la descripcion del blindaje");
            }else{
                $("#btnEditar").hide();
                $.post('../api/v1/blindaje/edit/', {
                    id_taller: id_taller,
                    nombre: nombre,
                    direccion: direccion,

                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "tipo_blindaje.php");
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