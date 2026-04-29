<?php
$menu = "talleres";
$sub_menu = "mantenimientos";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Planes de Mantenimiento</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Planes de Mantenimiento</li>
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
                            <h5>Administrar Planes de Mantenimiento en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <!-- <div>
                                <button class="btn btn-block btn-primary" onclick="showAddModal()">Agregar Planes de Mantenimiento</button>
                            </div> -->
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-mantenimiento">
                                    <thead>
                                        <tr>
                                            <th>Plan de Mantenimiento</th>
                                            <th>Descripción</th>
                                            <th>Estimación de Tiempo</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-mantenimiento">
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

<div class="modal inmodal" id="addPlan" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Planes de Mantenimiento</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Plan de Mantenimiento:*</label>
                    <input class="form-control" type="text" id="nombre" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Características:*</label>
                    <textarea class="form-control" type="text" id="caracteristicas"></textarea>
                </div>
                <div class="form-group">
                    <label style="color: #707275">Duración:*</label>
                    <input class="form-control" type="text" id="tiempo" autocomplete="off">
                </div>
                <div class="form-group">
                    <div class="input-group">
                        <div class="custom-file">
                            <input id="uploadimage" type="file" accept="image/png, image/jpeg" name="uploadedfile" class="custom-file-input">
                            <label class="custom-file-label" for="inputGroupFile01">Escoger Imagen</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardar" onclick="guardarPlan()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editPlan" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Modificar Planes de Mantenimiento</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                <input id="id_plan" hidden>
                    <label style="color: #707275">Plan de Mantenimiento:*</label>
                    <input class="form-control" type="text" id="nombre_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Características:*</label>
                    <textarea class="form-control" type="text" id="caracteristicas_edit"></textarea>
                </div>
                <div class="form-group">
                    <label style="color: #707275">Duración:*</label>
                    <input class="form-control" type="text" id="tiempo_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Imagen actual:</label>
                    <br>
                    <img id="evento_img" style="max-width: 400px; max-height: 400px">
                    <br><br>
                    <div class="input-group">
                        <div class="custom-file">
                            <input id="uploadimageB" type="file" name="uploadedfileB" class="custom-file-input">
                            <label class="custom-file-label" for="inputGroupFile01">Cambiar Imagen</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditar" onclick="editarPlan()" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function (){

        bsCustomFileInput.init();
        $("#table-mantenimiento").hide();
        
        $.get('../api/v1/mantenimientos/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["mantenimientos"].forEach(function(mantenimientos){
                    $("#body-mantenimiento").append("<tr><td>" + mantenimientos["nombre"] + "</td>"
                    + "<td>" + mantenimientos["caracteristicas"] + "</td>"
                    + "<td>" + mantenimientos["tiempo"] + "</td>"
                    + "<td><button onclick='showEditModal(" + mantenimientos["id_plan"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" /* + " <button title='Borrar' onclick='deleterecord(\"mantenimiento\"," + mantenimientos["id_plan"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" */ + "</td>" + "</tr>");
                });
            }
        }).done(function(){
            $("#table-mantenimiento").show();
            $("#espera").hide();
            $('#table-mantenimiento').DataTable({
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
                buttons: [{extend: 'excel', title: 'Planes de Mantenimiento del Sistema'},
                          {extend: 'pdf', title: 'Planes de Mantenimiento del Sistema'},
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
        $("#addPlan").modal('toggle');
    }
    
    function guardarPlan(){
        let nombre = $("#nombre").val();
        let caracteristicas = $("#caracteristicas").val();
        let tiempo = $("#tiempo").val();
        var file = $("#uploadimage").get(0).files[0];
        
        if(nombre != "" && file != undefined){
            var formData = new FormData();
            formData.append('uploadedfile', file);
            $.ajax({
                type: 'POST',
                data: formData,
                url: '../api/upload/images/app/upload_plan_mantenimiento.php',
                cache: false,
                contentType: false,
                processData: false,
                success: function(returnedImagen){
                    if(returnedImagen["response"] == "success"){
                        $.post('../api/v1/mantenimientos/create/',{
                            imagen: returnedImagen["data"],
                            nombre: nombre,
                            caracteristicas: caracteristicas,
                            tiempo: tiempo,
                        }, function(returnedData){
                            if(returnedData["error"] == false){
                                SweetAlert("url_success", returnedData["msg"], "mantenimientos.php");
                            }else{
                                SweetAlert("error", returnedData["msg"]);
                            }
                        })
                    }
                }
            })
        } else {
            SweetAlert("error", "Debe ingresar un plan y subir una imagen para continuar.");
        }
    }
    
    
    function showEditModal(id_plan){
        $("#espera").show();
        $("#table-admins").hide();
        $.get('../api/v1/mantenimientos/' + id_plan, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#nombre_edit").val(returnedData["mantenimientos"]["nombre"]);
                $("#caracteristicas_edit").val(returnedData["mantenimientos"]["caracteristicas"]);
                $("#tiempo_edit").val(returnedData["mantenimientos"]["tiempo"]);
                $("#evento_img").attr("src", "../api/upload/images/app/" + returnedData["mantenimientos"]["web"]);
            }
        }).done(function(){
            $("#espera").hide();
            $("#table-mantenimiento").show();
            $("#editPlan").modal('toggle');
            $("#id_plan").val(id_plan);
        })
    }
    
    function editarPlan(){
        let id_plan = $("#id_plan").val();
        let nombre = $("#nombre_edit").val();
        let caracteristicas = $("#caracteristicas_edit").val();
        let tiempo = $("#tiempo_edit").val();
        var file_edit = $("#uploadimageB").get(0).files[0];
        
        if(nombre != ""){
            if(file_edit != undefined){
                var formData = new FormData();
                formData.append('uploadedfileB', file_edit);
                $.ajax({
                    type: 'POST',
                    data: formData,
                    url: '../api/upload/images/app/update_plan_mantenimiento.php',
                    cache: false,
                    contentType: false,
                    processData: false,
                    success: function(returnedImagen){
                        if(returnedImagen["response"] == "success"){
                            $.post('../api/v1/mantenimientos/edit/',{
                                id_plan: id_plan,
                                imagen: returnedImagen["data"],
                                nombre: nombre,
                                caracteristicas: caracteristicas,
                                tiempo: tiempo,
                            }, function(returnedData){
                                if(returnedData["error"] == false){
                                    SweetAlert("url_success", returnedData["msg"], "mantenimientos.php");
                                    btnEditar.ladda('stop');
                                }else{
                                    SweetAlert("error", returnedData["msg"]);
                                    btnEditar.ladda('stop');
                                }
                            })
                        }
                    }
                })
            } else {
                $.post('../api/v1/mantenimientos/edit/',{
                    id_plan: id_plan,
                    imagen: "NA",
                    nombre: nombre,
                    caracteristicas: caracteristicas,
                    tiempo: tiempo,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "mantenimientos.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                    }
                })
            }
        }else{
            SweetAlert("error", "Debe ingresar un plan y subir una imagen para continuar.");
            }
        }
    
</script>

<?php
include_once('includes/footer.php');
?>