<?php
$menu = "info_sistema";
$sub_menu = "_talleres";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Talleres</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Talleres</li>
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
                            <h5>Talleres en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button style="background-color: #C36D15;" class="btn btn-block btn-primary" onclick="showAddModal()">Agregar Taller</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-talleres">
                                    <thead>
                                        <tr>
                                            <th>Taller</th>
                                            <th>Dirección</th>
                                            <th>Teléfono</th>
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
                <h4 class="modal-title">Agregar Taller</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Nombre:*</label>
                    <input class="form-control" type="text" id="nombre" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Dirección:*</label>
                    <input class="form-control" type="text" id="direccion" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Teléfono:</label>
                    <input class="form-control" type="number" pattern="/^-?\d+\.?\d*$/" onKeyPress="if(this.value.length==10) return false;" id="telefono" autocomplete="off" />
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
                <h4 class="modal-title">Modificar Taller</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id_taller" hidden>
                    <label style="color: #707275">Nombre:</label>
                    <input class="form-control" type="text" id="nombre_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Dirección:</label>
                    <input class="form-control" type="text" id="direccion_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Teléfono:</label>
                    <input class="form-control" type="number" pattern="/^-?\d+\.?\d*$/" onKeyPress="if(this.value.length==10) return false;" id="telefono_edit" autocomplete="off" />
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
        
        $.get('../api/v1/talleres/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["talleres"].forEach(function(taller){
                    $("#body-talleres").append("<tr><td>" + taller["nombre"] + "</td><td>" + taller["direccion"] + "</td><td>" + taller["telefono"] + "</td><td><button onclick='showEditModal(" + taller["id_taller"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" + " <button title='Borrar' onclick='deleterecord(\"taller\"," + taller["id_taller"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td></tr>");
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
        let telefono = $("#telefono").val();
        
        if(nombre == ""){
            SweetAlert("error", "Por favor escriba el nombre del taller");
        }else{
            if(direccion == ""){
                SweetAlert("error", "Por favor escriba la dirección del taller");
            }else{
                $("#btnGuardar").hide();
                $.post('../api/v1/taller/create/', {
                    nombre: nombre,
                    direccion: direccion,
                    telefono: telefono,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "talleres.php");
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
        $.get('../api/v1/taller/' + id_taller, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#nombre_edit").val(returnedData["taller"]["nombre"]);
                $("#direccion_edit").val(returnedData["taller"]["direccion"]);
                $("#telefono_edit").val(returnedData["taller"]["telefono"]);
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
        let telefono = $("#telefono_edit").val();
        
        if(nombre == ""){
            SweetAlert("error", "Por favor escriba el nombre del taller");
        }else{
            if(direccion == ""){
                SweetAlert("error", "Por favor escriba la dirección del taller");
            }else{
                $("#btnEditar").hide();
                $.post('../api/v1/taller/edit/', {
                    id_taller: id_taller,
                    nombre: nombre,
                    direccion: direccion,
                    telefono: telefono,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "talleres.php");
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