<?php
$menu = "admins";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Administradores</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Administradores</li>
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
                            <h5>Administradores en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button style="background-color: #C36D15;" class="btn btn-block btn-primary" onclick="showAddModal()">Agregar Administrador</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-admins">
                                    <thead>
                                        <tr>
                                            <th>Administrador</th>
                                            <th>Correo</th>
                                            <th>Inicia Sesión</th>
                                            <th>Responsable</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-admins">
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

<div class="modal inmodal" id="addAdmin" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Administrador</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Nombre del Usuario:*</label>
                    <input class="form-control" type="text" id="nombre" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Correo del Usuario:*</label>
                    <input class="form-control" type="email" id="correo" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Contraseña:*</label>
                    <input class="form-control" type="password" id="clave" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Confirmar Contraseña:*</label>
                    <input class="form-control" type="password" id="clave2" autocomplete="off">
                </div>
                <div class="form-group"><label><input id="sesion_create" type="checkbox" value=""> Puede iniciar sesión </label></div>
                <div class="form-group"><label><input id="responsable" type="checkbox" value=""> ¿Es responsable de citas? </label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardar" onclick="guardarAdmin()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editAdmin" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Editar Administrador</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id_admin" hidden>
                    <label style="color: #707275">Modificar Nombre del Usuario:</label>
                    <input class="form-control" type="text" id="nombre_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Correo del Usuario:*</label>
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
                <div class="form-group"><label><input type="checkbox" value="" id="sesion_edit"> Puede iniciar sesión </label></div>
                <div class="form-group"><label><input id="responsable_edit" type="checkbox" value=""> ¿Es responsable de citas? </label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditar" onclick="editAdmin()" class="btn btn-primary">Modificar</button>
            </div>
        </div>
    </div>
</div>

<script> 
    $(document).ready(function (){
        $("#espera").hide();
        $("#table_admins").hide();
        
        $.get('../api/v1/admin/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["administradores"].forEach(function(admin){
                    let sesion;
                    if(admin["sesion"] == "true"){
                        sesion = "SI";
                    }else{
                        sesion = "NO";
                    }
                    let responsable;
                    if(admin["responsable"] == "true"){
                        responsable = "SI";
                    }else{
                        responsable = "NO";
                    }
                    $("#body-admins").append("<tr><td>" + admin["usuario"] + "</td>" + "<td>" + admin["correo"] + "</td><td>" + sesion + "</td>" + "<td>" + responsable + "</td>" + "<td><button onclick='showEditModal(" + admin["id_admin"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" + " <button title='Borrar' onclick='deleterecord(\"admin\"," + admin["id_admin"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td></tr>");
                });
            }
        }).done(function(){
            $("#table_admins").show();
            $("#espera").hide();
            $('#table-admins').DataTable({
                "language": {
                    "lengthMenu": "Mostrando _MENU_ resultados",
                    "zeroRecords": "No hay resultados para mostrar",
                    //"info": "Mostrando pagina _PAGE_ de _PAGES_",
                    "infoEmpty": "No hay resultados",
                    "infoFiltered": "(filtrado de _MAX_ resultados totales)",
                    "search": "Buscar",
                },
                pageLength: 25,
                responsive: true,
                dom: '<"html5buttons"B>lTfgitp',
                buttons: [{extend: 'excel', title: 'Administradores del Sistema'},
                          {extend: 'pdf', title: 'Administradores del Sistema'},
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
        $("#addAdmin").modal('toggle');
    }
    
    function showEditModal(id_admin){
        $("#espera").show();
        $("#table_admins").hide();
        $.get('../api/v1/admin/' + id_admin, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#nombre_edit").val(returnedData["administrador"]["usuario"]);
                $("#correo_edit").val(returnedData["administrador"]["correo"]);
                if(returnedData["administrador"]["sesion"] == "true"){
                    $("#sesion_edit").prop("checked", true);
                }else{
                    $("#sesion_edit").prop("checked", false);
                }
                if(returnedData["administrador"]["responsable"] == "true"){
                    $("#responsable_edit").prop("checked", true);
                }else{
                    $("#responsable_edit").prop("checked", false);
                }
            }
        }).done(function(){
            $("#espera").hide();
            $("#table_admins").show();
            $("#editAdmin").modal('toggle');
            $("#id_admin").val(id_admin);
        })
    }
    
    function guardarAdmin(){

        let nombre = $("#nombre").val();
        let correo = $("#correo").val();
        let clave = $("#clave").val();
        let claveConfirmar = $("#clave2").val();
        let checkbox = $("#sesion_create").is(":checked");
        let checkbox1 = $("#responsable").is(":checked");
        $("#btnGuardar").hide();
        
        if(nombre == "" || clave == "" || claveConfirmar == ""){
            SweetAlert("error", "Por favor llene todos los campos");
            $("#btnGuardar").show();
        }else{
            if(clave != claveConfirmar){
                SweetAlert("warning", "Las contraseñas ingresadas no coinciden");
                $("#btnGuardar").show();
            }else{
                $.post('../api/v1/admin/create/',{
                    usuario: nombre,
                    correo: correo,
                    clave: clave,
                    sesion: checkbox,
                    responsable: checkbox1,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "admins.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnGuardar").show();
                    }
                });
            }
        }
    }
    
    function editAdmin(){
        let id_admin = $("#id_admin").val();
        let nombre = $("#nombre_edit").val();
        let correo = $("#correo_edit").val();
        let clave = $("#clave_edit").val();
        let claveConfirmar = $("#clave2_edit").val();
        let checkbox = $("#sesion_edit").is(":checked");
        let checkbox1 = $("#responsable_edit").is(":checked");
        $("#btnEditar").hide();
        
        if(nombre == ""){
            SweetAlert("error", "Por favor llene todos los campos con (*)");
            $("#btnEditar").show();
        }else{
            if(clave != claveConfirmar){
                SweetAlert("warning", "Las contraseñas ingresadas no coinciden");
                $("#btnEditar").show();
            }else{
                $.post('../api/v1/admin/edit/',{
                    id_admin: id_admin,
                    usuario: nombre,
                    correo: correo,
                    clave: clave,
                    sesion: checkbox,
                    responsable: checkbox1,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "admins.php");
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