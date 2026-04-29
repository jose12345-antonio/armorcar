<?php
$menu = "tecnicos";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Asesores/Técnicos</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Asesores/Técnicos</li>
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
                            <h5>Asesores/Técnicos en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button class="btn btn-block btn-primary" onclick="showAddModal()">Agregar Asesores/Técnicos</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-tecnicos">
                                    <thead>
                                        <tr>
                                            <th>Nombre</th>
                                            <th>Teléfono</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-tecnicos">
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

<div class="modal inmodal" id="addTecnico" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Asesores/Técnicos</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Nombre:*</label>
                    <input class="form-control" type="text" id="nombre" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Teléfono:</label>
                    <input class="form-control" type="number" pattern="/^-?\d+\.?\d*$/" onKeyPress="if(this.value.length==10) return false;" id="telefono" autocomplete="off" />
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardar" onclick="guardarTecnico()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editTecnico" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Modificar Asesor/Técnico</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id_tecnico" hidden>
                    <label style="color: #707275">Nombre:</label>
                    <input class="form-control" type="text" id="nombre_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Teléfono:</label>
                    <input class="form-control" type="number" pattern="/^-?\d+\.?\d*$/" onKeyPress="if(this.value.length==10) return false;" id="telefono_edit" autocomplete="off" />
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditar" onclick="editarTecnico()" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function (){
        
        $("#table-tecnicos").hide();
        
        $.get('../api/v1/tecnicos/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["tecnicos"].forEach(function(tecnicos){
                    $("#body-tecnicos").append("<tr><td>" + tecnicos["nombre"] + "</td><td>" + tecnicos["telefono"] + "</td><td><button onclick='showEditModal(" + tecnicos["id_tecnico"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" + " <button title='Borrar' onclick='deleterecord(\"tecnico\"," + tecnicos["id_tecnico"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td></tr>");
                });
            }
        }).done(function(){
            $("#table-tecnicos").show();
            $("#espera").hide();
            $('#table-tecnicos').DataTable({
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
                buttons: [{extend: 'excel', title: 'Asesores/Técnicos del Sistema'},
                          {extend: 'pdf', title: 'Asesores/Técnicos del Sistema'},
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
        $("#addTecnico").modal('toggle');
    }
    
    function guardarTecnico(){
        let nombre = $("#nombre").val();
        let telefono = $("#telefono").val();
        
        if(nombre == ""){
            SweetAlert("error", "Por favor escriba el nombre del asesor/técnico");
        }else{
            if(telefono == ""){
                SweetAlert("error", "Por favor escriba el telefono del asesor/técnico");
            }else{
                $("#btnGuardar").hide();
                $.post('../api/v1/tecnico/create/', {
                    nombre: nombre,
                    telefono: telefono,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "tecnicos.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnGuardar").show();
                    }
                });
            }
        }
    }
    
    function showEditModal(id_tecnico){
        $("#espera").show();
        $("#table-admins").hide();
        $.get('../api/v1/tecnico/' + id_tecnico, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#nombre_edit").val(returnedData["tecnico"]["nombre"]);
                $("#telefono_edit").val(returnedData["tecnico"]["telefono"]);
            }
        }).done(function(){
            $("#espera").hide();
            $("#table-tecnicos").show();
            $("#editTecnico").modal('toggle');
            $("#id_tecnico").val(id_tecnico);
        })
    }
    
    function editarTecnico(){
        let id_tecnico = $("#id_tecnico").val();
        let nombre = $("#nombre_edit").val();
        let telefono = $("#telefono_edit").val();
        
        if(nombre == ""){
            SweetAlert("error", "Por favor escriba el nombre del asesor/técnico");
        }else{
            if(telefono == ""){
                SweetAlert("error", "Por favor escriba el telefono del asesor/técnico");
            }else{
                $("#btnEditar").hide();
                $.post('../api/v1/tecnico/edit/', {
                    id_tecnico: id_tecnico,
                    nombre: nombre,
                    telefono: telefono,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "tecnicos.php");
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