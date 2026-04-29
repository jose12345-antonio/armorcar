<?php
$menu = "usuarios";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Usuarios</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Usuarios</li>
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
                            <h5>Usuarios en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                        <div>
                                <button style="background-color: #C36D15;" class="btn btn-block btn-primary" onclick="showAddModal()">Agregar Usuarios</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-clientes">
                                    <thead>
                                        <tr>
                                            <th>Usuarios</th>
                                            <th>Dirección</th>
                                            <th>Teléfono</th>
                                            <th>Celular</th>
                                            <th>Correo</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-clientes">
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
<div class="modal inmodal" id="addConductores" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Usuarios</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Nombre del Usuario*</label>
                    <input class="form-control" type="text" id="nombre" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Direccion*</label>
                    <input class="form-control" type="text" id="direccion" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Correo:*</label>
                    <input class="form-control" type="text" id="correo" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Telefono:*</label>
                    <input class="form-control" type="text" id="telefono" autocomplete="off">
                </div>
                
                <div class="form-group">
                    <label style="color: #707275">Cedula:</label>
                    <input class="form-control" type="number" id="cedula" autocomplete="off">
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
                    <input class="form-control" type="hidden" id="id_client_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Correo del Usuario:*</label>
                    <input class="form-control" type="text" id="correo_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Direccion del Usuario:*</label>
                    <input class="form-control" type="text" id="direccion_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Telefono del Usuario:*</label>
                    <input class="form-control" type="text" id="telefono_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Celular del Usuario:*</label>
                    <input class="form-control" type="text" id="celular_edit" autocomplete="off">
                </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditar" onclick="editAdmin()" class="btn btn-primary">Modificar</button>
            </div>
        </div>
    </div>
</div>
<script>
    function showAddModal(){
        $("#addConductores").modal('toggle');
    }
    
    function guardarAsistente(){
        let direccion = $("#direccion").val();
        let cedula = $("#cedula").val();
        let nombre = $("#nombre").val();
        let correo = $("#correo").val();
        let clave = $("#clave").val();
        let telefono = $("#telefono").val();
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
                $.post('../api/v1/cliente/create/',{
                    nombre: nombre,
                    correo: correo,
                    clave: clave,
                    direccion: direccion,
                    cedula: cedula,
                    telefono: telefono,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "clientes.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnGuardar").show();
                    }
                });
            }
        }
    }  
    function showEditModal(id_admin){
        $("#espera").show();
        $("#table-clientes").hide();
        $.get('../api/v1/cliente/' + id_admin, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#nombre_edit").val(returnedData["cliente"]["nombre"]);
                $("#id_client_edit").val(returnedData["cliente"]["id_cliente"]);
                $("#correo_edit").val(returnedData["cliente"]["correo"]);
                $("#direccion_edit").val(returnedData["cliente"]["direccion"]);
                $("#telefono_edit").val(returnedData["cliente"]["telefono"]);
                $("#celular_edit").val(returnedData["cliente"]["celular"]);
            }
        }).done(function(){
            $("#espera").hide();
            $("#table-clientes").show();
            $("#editAdmin").modal('toggle');
            $("#id_admin").val(id_admin);
        })
    } 
    function editAdmin(){
        let id_cliente = $("#id_client_edit").val();
        let nombre = $("#nombre_edit").val();
        let correo = $("#correo_edit").val();
        let direccion = $("#direccion_edit").val();
        let telefono = $("#telefono_edit").val();
        let celular = $("#celular_edit").val();
       
        $("#btnEditar").hide();
        
        if(nombre == ""){
            SweetAlert("error", "Por favor llene todos los campos con (*)");
            $("#btnEditar").show();
        }else{
         
                $.post('../api/v1/cliente/edit1/',{
                    id_cliente: id_cliente,
                    nombre: nombre,
                    correo: correo,
                    direccion: direccion,
                    telefono: telefono,
                    celular: celular,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "usuarios.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnEditar").show();
                    }
                });
            
        }
    }
    $(document).ready(function (){
        $.get('../api/v1/clientes/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["clientes"].forEach(function(conductores){
                    $("#body-clientes").append("<tr><td>" + conductores["nombre"] + "</td>" +"<td>" + conductores["direccion"] + "</td>" +"<td>" + conductores["telefono"] + "</td>" + "<td>" + conductores["celular"] +"<td>" + conductores["correo"] + "</td>" + "<td><button onclick='showEditModal(" + conductores["id_cliente"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button> <button title='Borrar' onclick='deleterecord(\"cliente\"," + conductores["id_cliente"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td></tr>");
                });
            }
        }).done(function(){
            $("#table_admins").show();
            $("#espera").hide();
            $('#table-clientes').DataTable({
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
                buttons: [{extend: 'excel', title: 'Clientes del Sistema'},
                          {extend: 'pdf', title: 'Clientes del Sistema'},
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
       /*  $('#table-clientes').DataTable({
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
            buttons: [{extend: 'excel', title: 'Clientes del Sistema'},
                      {extend: 'pdf', title: 'Clientes del Sistema'},
                      {extend: 'print',
                       customize: function (win){
                           $(win.document.body).addClass('white-bg');
                           $(win.document.body).css('font-size', '10px');
                           $(win.document.body).find('table')
                               .addClass('compact')
                               .css('font-size', 'inherit');
                       }
                      }],
            processing: true,
            serverSide: true,
            serverMethod: 'post',
            
            ajax:{
                url: '../api/paginados/paginado_clientes.php',
            },
            columns: [
                {data: 'nombre'},
                {data: 'direccion'},
                {data: 'telefono'},
                {data: 'celular'},
                {data: 'correo'},
                {data: '<button  class="btn btn-info btn-circle btn-md" type="button"><i class="fa fa-pencil"></i></button></a>'},
            ],
        }); */
    });
</script>

<?php
include_once('includes/footer.php');
?>