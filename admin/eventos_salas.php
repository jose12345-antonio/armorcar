<?php
$menu = "eventos_salas";
include_once("includes/header.php");
?>
<div class="row wrapper border-bottom white-bg page-heading">
                <div class="col-lg-10">
                    <h2>Eventos y Salas de Prensa</h2>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <strong>Eventos y Salas de Prensa</strong>
                        </li>
                    </ol>
                </div>
                <div class="col-lg-2">

                </div>
            </div>
        <div class="wrapper wrapper-content animated fadeInRight">
            <div class="row">
                <div class="col-lg-12" id="divContent">
                    <div class="ibox">
                        <div class="ibox-title">
                            <h5 id="tile-title1">Eventos</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button class="btn btn-block btn-primary" onclick="showAddEventoModal()">Agregar Evento</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-eventos">
                                    <thead>
                                        <tr>
                                            <th>Titulo</th>
                                            <th>Descripción</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="eventos">
                                    </tbody>
                                </table>
                            </div>
                            <div class="spiner-example" id="espera1">
                                <div class="sk-spinner sk-spinner-chasing-dots">
                                    <div class="sk-dot1"></div>
                                    <div class="sk-dot2"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="ibox">
                        <div class="ibox-title">
                            <h5 id="tile-title2">Salas de Prensa</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button class="btn btn-block btn-primary" onclick="showAddSalaModal()">Agregar Sala de Prensa</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-salas">
                                    <thead>
                                        <tr>
                                            <th>Titulo</th>
                                            <th>Descripción</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="salas">
                                    </tbody>
                                </table>
                            </div>
                            <div class="spiner-example" id="espera2">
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

<div class="modal inmodal" id="addEvento" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Evento</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Titulo del Evento:*</label>
                    <input class="form-control" type="text" id="titulo" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Descripción:*</label>
                    <textarea class="form-control" type="text" id="descripcion" autocomplete="off" rows="10"></textarea>
                </div>
                <div class="form-group">
                    <label style="color: #707275">Imagen promocional:</label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input id="uploadimage" type="file" name="uploadedfile" class="custom-file-input">
                            <label class="custom-file-label">Escoger Imagen</label>
                        </div>
                     </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardarEvento" onclick="guardarEvento()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editEvento" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Modificar Evento</h4>
            </div>
            <div class="modal-body">
                <input id="id_evento" hidden />
                <div class="form-group">
                    <label style="color: #707275">Titulo del Evento:*</label>
                    <input class="form-control" type="text" id="titulo_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Descripción:*</label>
                    <textarea class="form-control" type="text" id="descripcion_edit" autocomplete="off" rows="10"></textarea>
                </div>
                <div class="form-group">
                    <label style="color: #707275">Imagen promocional:</label>
                    <br>
                    <img id="evento_img" style="max-width: 400px; max-height: 400px">
                    <label style="color: #707275">Cambiar Imagen:</label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input id="uploadimage_edit" type="file" name="uploadedfile_edit" class="custom-file-input">
                            <label class="custom-file-label">Escoger Imagen</label>
                        </div>
                     </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditarEvento" onclick="editarEvento()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="addSala" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Sala de Prensa</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Titulo del Sala:*</label>
                    <input class="form-control" type="text" id="titulo_sala" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Descripción:*</label>
                    <textarea class="form-control" type="text" id="descripcion_sala" autocomplete="off" rows="10"></textarea>
                </div>
                <div class="form-group">
                    <label style="color: #707275">Imagen promocional:</label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input id="uploadimagesala" type="file" name="uploadedfilesala" class="custom-file-input">
                            <label class="custom-file-label">Escoger Imagen</label>
                        </div>
                     </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardarSala" onclick="guardarSala()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editSala" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Modificar Sala de Prensa</h4>
            </div>
            <div class="modal-body">
                <input id="id_sala" hidden />
                <div class="form-group">
                    <label style="color: #707275">Titulo del Sala:*</label>
                    <input class="form-control" type="text" id="titulo_sala_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Descripción:*</label>
                    <textarea class="form-control" type="text" id="descripcion_sala_edit" autocomplete="off" rows="10"></textarea>
                </div>
                <div class="form-group">
                    <label style="color: #707275">Imagen promocional:</label>
                    <br>
                    <img id="sala_img" style="max-width: 400px; max-height: 400px">
                    <label style="color: #707275">Cambiar Imagen:</label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input id="uploadimagesalaedit" type="file" name="uploadedfilesalaedit" class="custom-file-input">
                            <label class="custom-file-label">Escoger Imagen</label>
                        </div>
                     </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditSala" onclick="editarSala()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function(){
       bsCustomFileInput.init();
    });
    
    $.get('../api/v1/eventos/all/',{}, function(returnedData){
        if(returnedData["error"] == false){
            returnedData["eventos"].forEach(function(evento){
                $("#eventos").append("<tr><td>" + evento["titulo"] + "</td><td>" + evento["parrafo"] + "</td><td><button onclick='showEditEventoModal(" + evento["id"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" + " <button title='Borrar' onclick='deleterecord(\"evento_sala\"," + evento["id"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button></td></tr>");
            })
        }
    }).done(function(){
        $("#espera1").hide();
        
        $("#table-eventos").DataTable({
            "language": {
                "lengthMenu": "Mostrando _MENU_ resultados",
                "zeroRecords": "No hay resultados para mostrar",
                "info": "Mostrando pagina _PAGE_ de _PAGES_ de _MAX_ registros",
                "infoEmpty": "No hay resultados",
                "infoFiltered": "(filtrado de _MAX_ resultados totales)",
                "search": "Buscar",
            },
            pageLength: 25,
            responsive: true,
            dom: '<"html5buttons"B>lTfgitp',
            buttons: [{extend: 'excel', title: 'Eventos registrados'},
                      {extend: 'pdf', title: 'Eventos registrados'},
                      {extend: 'print',
                       customize: function (win){
                           $(win.document.body).addClass('white-bg');
                           $(win.document.body).css('font-size', '10px');
                           $(win.document.body).find('table')
                               .addClass('compact')
                               .css('font-size', 'inherit');
                       }
                      }]
            });;
    });
    
    $.get('../api/v1/salas/all/',{}, function(returnedData){
        if(returnedData["error"] == false){
            returnedData["salas"].forEach(function(sala){
                $("#salas").append("<tr><td>" + sala["titulo"] + "</td><td>" + sala["parrafo"] + "</td><td><button onclick='showEditSalaModal(" + sala["id"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" + " <button title='Borrar' onclick='deleterecord(\"evento_sala\"," + sala["id"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button></td></tr>");
            });
        }
    }).done(function(){
        $("#espera2").hide();
        
        $("#table-salas").DataTable({
            "language": {
                "lengthMenu": "Mostrando _MENU_ resultados",
                "zeroRecords": "No hay resultados para mostrar",
                "info": "Mostrando pagina _PAGE_ de _PAGES_ de _MAX_ registros",
                "infoEmpty": "No hay resultados",
                "infoFiltered": "(filtrado de _MAX_ resultados totales)",
                "search": "Buscar",
            },
            pageLength: 25,
            responsive: true,
            dom: '<"html5buttons"B>lTfgitp',
            buttons: [{extend: 'excel', title: 'Salas de prensa registradas'},
                      {extend: 'pdf', title: 'Salas de prensa registradas'},
                      {extend: 'print',
                       customize: function (win){
                           $(win.document.body).addClass('white-bg');
                           $(win.document.body).css('font-size', '10px');
                           $(win.document.body).find('table')
                               .addClass('compact')
                               .css('font-size', 'inherit');
                       }
                      }]
            });;
    });
    
    function showAddEventoModal(){
        $("#addEvento").modal('toggle');
    }
    
    function showAddSalaModal(){
        $("#addSala").modal('toggle');
    }
    
    function guardarEvento(){
        let titulo = $("#titulo").val();
        let descripcion = $("#descripcion").val();
        var file = $("#uploadimage").get(0).files[0];
        let tipo = "E";
        $("#btnGuardarEvento").hide();
        
        if(titulo != "" && descripcion != "" && file != undefined){
            var formData = new FormData();
            formData.append('uploadedfile', file);
            $.ajax({
                type: 'POST',
                data: formData,
                url: '../api/upload/images/admin/upload_imagen_eventos.php',
                cache: false,
                contentType: false,
                processData: false,
                success: function(returnedImagen){
                    if(returnedImagen["response"] == "success"){
                        $.post('../api/v1/eventos_salas/create/',{
                            imagen: returnedImagen["data"],
                            titulo: titulo,
                            tipo: tipo,
                            parrafo: descripcion,
                        }, function(returnedData){
                            if(returnedData["error"] == false){
                                SweetAlert("url_success", returnedData["msg"], "eventos_salas.php");
                            }else{
                                SweetAlert("error", returnedData["msg"]);
                            }
                        })
                    }
                }
            })
        }else{
            if(titulo != "" && descripcion != ""){
                $.post('../api/v1/eventos_salas/create/',{
                    titulo: titulo,
                    tipo: tipo,
                    parrafo: descripcion,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "eventos_salas.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnGuardarEvento").show();
                    }
                });
            }else{
                SweetAlert("error", "Por favor llene todos los campos con (*)");
                $("#btnGuardarEvento").show();
            }
        }
    }
    
    function guardarSala(){
        let titulo = $("#titulo_sala").val();
        let descripcion = $("#descripcion_sala").val();
        var file = $("#uploadimagesala").get(0).files[0];
        let tipo = "S";
        $("#btnGuardarSala").hide();
        
        if(titulo != "" && descripcion != "" && file != undefined){
            var formData = new FormData();
            formData.append('uploadedfilesala', file);
            $.ajax({
                type: 'POST',
                data: formData,
                url: '../api/upload/images/admin/upload_imagen_salas.php',
                cache: false,
                contentType: false,
                processData: false,
                success: function(returnedImagen){
                    if(returnedImagen["response"] == "success"){
                        $.post('../api/v1/eventos_salas/create/',{
                            imagen: returnedImagen["data"],
                            titulo: titulo,
                            tipo: tipo,
                            parrafo: descripcion,
                        }, function(returnedData){
                            if(returnedData["error"] == false){
                                SweetAlert("url_success", returnedData["msg"], "eventos_salas.php");
                            }else{
                                SweetAlert("error", returnedData["msg"]);
                                $("#btnGuardarSala").show();
                            }
                        })
                    }
                }
            })
        }else{
            if(titulo != "" && descripcion != ""){
                $.post('../api/v1/eventos_salas/create/',{
                    titulo: titulo,
                    tipo: tipo,
                    parrafo: descripcion,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "eventos_salas.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnGuardarSala").show();
                    }
                });
            }else{
                SweetAlert("error", "Por favor llene todos los campos con (*)");
                $("#btnGuardarSala").show();
            }
        }
    }
    
    function showEditEventoModal(id){
        $("#editEvento").modal('toggle');
        $.get('../api/v1/evento_sala/' + id,{}, function(returnedData){
            if(returnedData["error"] == false){
                $("#titulo_edit").val(returnedData["info"]["titulo"]);
                $("#descripcion_edit").val(returnedData["info"]["parrafo"]);
                $("#evento_img").attr("src", "../api/upload/images/admin/" + returnedData["info"]["web"]);
                $("#id_evento").val(returnedData["info"]["id"]);
            }
        });
    }
    
    function showEditSalaModal(id){
        $("#editSala").modal('toggle');
        $.get('../api/v1/evento_sala/' + id,{}, function(returnedData){
            if(returnedData["error"] == false){
                $("#titulo_sala_edit").val(returnedData["info"]["titulo"]);
                $("#descripcion_sala_edit").val(returnedData["info"]["parrafo"]);
                $("#sala_img").attr("src", "../api/upload/images/admin/" + returnedData["info"]["web"]);
                $("#id_sala").val(returnedData["info"]["id"]);
            }
        });
    }
    
    function editarEvento(){
        let titulo = $("#titulo_edit").val();
        let descripcion = $("#descripcion_edit").val();
        var file = $("#uploadimage_edit").get(0).files[0];
        let tipo = "E";
        let id = $("#id_evento").val();
        $("#btnEditarEvento").hide();
        
        if(titulo != "" && descripcion != "" && file != undefined){
            var formData = new FormData();
            formData.append('uploadedfile_edit', file);
            $.ajax({
                type: 'POST',
                data: formData,
                url: '../api/upload/images/admin/upload_edit_evento.php',
                cache: false,
                contentType: false,
                processData: false,
                success: function(returnedImagen){
                    if(returnedImagen["response"] == "success"){
                        $.post('../api/v1/evento_sala/edit/',{
                            imagen: returnedImagen["data"],
                            titulo: titulo,
                            tipo: tipo,
                            parrafo: descripcion,
                            id: id,
                        }, function(returnedData){
                            if(returnedData["error"] == false){
                                SweetAlert("url_success", returnedData["msg"], "eventos_salas.php");
                            }else{
                                SweetAlert("error", returnedData["msg"]);
                                $("#btnEditarEvento").show();
                            }
                        })
                    }
                }
            })
        }else{
            if(titulo != "" && descripcion != ""){
                $.post('../api/v1/evento_sala/edit/',{
                    titulo: titulo,
                    tipo: tipo,
                    parrafo: descripcion,
                    id: id,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "eventos_salas.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnEditarEvento").show();
                    }
                });
            }else{
                SweetAlert("error", "Por favor llene todos los campos con (*)");
                $("#btnEditarEvento").show();
            }
        }
    }
    
    function editarSala(){
        let titulo = $("#titulo_sala_edit").val();
        let descripcion = $("#descripcion_sala_edit").val();
        var file = $("#uploadimagesalaedit").get(0).files[0];
        let tipo = "S";
        let id = $("#id_sala").val();
        $("#btnEditSala").hide();
        
        if(titulo != "" && descripcion != "" && file != undefined){
            var formData = new FormData();
            formData.append('uploadedfilesalaedit', file);
            $.ajax({
                type: 'POST',
                data: formData,
                url: '../api/upload/images/admin/upload_edit_sala.php',
                cache: false,
                contentType: false,
                processData: false,
                success: function(returnedImagen){
                    if(returnedImagen["response"] == "success"){
                        $.post('../api/v1/evento_sala/edit/',{
                            imagen: returnedImagen["data"],
                            titulo: titulo,
                            tipo: tipo,
                            parrafo: descripcion,
                            id: id,
                        }, function(returnedData){
                            if(returnedData["error"] == false){
                                SweetAlert("url_success", returnedData["msg"], "eventos_salas.php");
                            }else{
                                SweetAlert("error", returnedData["msg"]);
                                $("#btnEditSala").show();
                            }
                        })
                    }
                }
            })
        }else{
            if(titulo != "" && descripcion != ""){
                $.post('../api/v1/evento_sala/edit/',{
                    titulo: titulo,
                    tipo: tipo,
                    parrafo: descripcion,
                    id: id,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "eventos_salas.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnEditSala").show();
                    }
                });
            }else{
                SweetAlert("error", "Por favor llene todos los campos con (*)");
                $("#btnEditSala").show();
            }
        }
    }
</script>
<?php
include_once("includes/footer.php");
?>