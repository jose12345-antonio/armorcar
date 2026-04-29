<?php
$menu = "contactanos";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Contáctanos</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Contáctanos</li>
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
                            <h5>Administrar Contactos en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button style="background-color: #C36D15;" class="btn btn-block btn-primary" onclick="showAddModal()">Agregar Contactos</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-contactos">
                                    <thead>
                                        <tr>
                                            <th>Correo</th>
                                            <th>Teléfono</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-contactos">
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

<div class="modal inmodal" id="addContactos" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Contactos</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Correo:*</label>
                    <input class="form-control" type="email" id="correo" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Teléfono:*</label>
                    <input class="form-control" type="text" id="telefono" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Mensaje:</label>
                    <textarea class="form-control" id="mensaje"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardar" onclick="guardarContacto()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editContactos" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Modificar Contactos</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id_contacto" hidden>
                    <label style="color: #707275">Correo:</label>
                    <input class="form-control" type="email" id="correo_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Teléfono:*</label>
                    <input class="form-control" type="text" id="telefono_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Mensaje:</label>
                    <textarea class="form-control" id="mensaje_edit"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditar" onclick="editarContacto()" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function (){
        
        $("#table-pagos").hide();
        
        $.get('../api/v1/contactos/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["contactos"].forEach(function(contactos){
                    $("#body-contactos").append("<tr><td>" + contactos["correo"] + "</td>"
                    + "<td>" + contactos["telefono"] + "</td>"
                    + "<td><button onclick='showEditModal(" + contactos["id_contacto"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" + " <button title='Borrar' onclick='deleterecord(\"contacto\"," + contactos["id_contacto"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td></tr>");
                });
            }
        }).done(function(){
            $("#table-contactos").show();
            $("#espera").hide();
            $('#table-contactos').DataTable({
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
                buttons: [{extend: 'excel', title: 'Contactos del Sistema'},
                          {extend: 'pdf', title: 'Contactos del Sistema'},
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
        $("#addContactos").modal('toggle');
    }
    
    function guardarContacto(){
        let correo = $("#correo").val();
        let telefono = $("#telefono").val();
        let mensaje = $("#mensaje").val();
        
        if(correo == "" || telefono == ""){
            SweetAlert("error", "Por favor, llene todos los campos");
        }else{
                $("#btnGuardar").hide();
                $.post('../api/v1/contactos/create/', {
                    correo: correo,
                    telefono: telefono,
                    mensaje: mensaje,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "contactanos.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnGuardar").show();
                    }
                });
            }
        }
    
    
    function showEditModal(id_contacto){
        $("#espera").show();
        $("#table-admins").hide();
        $.get('../api/v1/contactos/' + id_contacto, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#correo_edit").val(returnedData["contactos"]["correo"]);
                $("#telefono_edit").val(returnedData["contactos"]["telefono"]);
            }
        }).done(function(){
            $("#espera").hide();
            $("#table-contactos").show();
            $("#editContactos").modal('toggle');
            $("#id_contacto").val(id_contacto);
        })
    }
    
    function editarContacto(){
        let id_contacto = $("#id_contacto").val();
        let correo = $("#correo_edit").val();
        let telefono = $("#telefono_edit").val();
        let mensaje = $("#mensaje_edit").val();
        
        if(correo == "" || telefono == ""){
            SweetAlert("error", "Por favor, llene todos los campos");
        }else{
                $("#btnEditar").hide();
                $.post('../api/v1/contactos/edit/', {
                    id_contacto: id_contacto,
                    correo: correo,
                    telefono: telefono,
                    mensaje: mensaje,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "contactanos.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnEditar").show();
                    }
                });
            }
        }
    
</script>

<?php
include_once('includes/footer.php');
?>