<?php
$menu = "noticias_promociones";
include_once("includes/header.php");
?>
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>Noticias y promociones</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <strong>Noticias promociones</strong>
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
                    <h5 id="tile-title1">Noticias y promociones</h5>
                    <div class="ibox-tools">
                        <a class="collapse-link">
                            <i class="fa fa-chevron-up"></i>
                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    <div>
                        <button class="btn btn-block btn-primary" onclick="showAddNoticiaModal()">Agregar nuevo</button>
                    </div>
                    <br>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover" id="table-eventos">
                            <thead>
                                <tr>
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
        </div>
    </div>
</div>

<div class="modal inmodal" id="addNoticia" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar nuevo</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Descripción:</label>
                    <textarea class="form-control" type="text" id="descripcion" autocomplete="off" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label style="color: #707275">Imagen promocional:</label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input id="uploadimage" type="file" name="uploadedfile" class="custom-file-input" accept="image/png, image/gif, image/jpeg, image/jpg">
                            <label class="custom-file-label">Escoger archivo</label>
                        </div>
                     </div>
                </div>
                <div class="form-group">
                    <label style="color: #707275">Imagen miniatura (circular):</label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input id="uploadimage-mini" type="file" name="uploadedfile-mini" class="custom-file-input" accept="image/png, image/gif, image/jpeg, image/jpg">
                            <label class="custom-file-label">Escoger archivo</label>
                        </div>
                     </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardarEvento" onclick="guardarNoticia()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editNoticia" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Modificar Noticia</h4>
            </div>
            <div class="modal-body">
                <input id="id_noticia" hidden />
                <div class="form-group">
                    <label style="color: #707275">Descripción:</label>
                    <textarea class="form-control" type="text" id="descripcion_edit" autocomplete="off" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <input id="filename" name="filename" hidden>
                    <label class="mt-3" style="color: #707275">Cambiar imagen:</label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input id="uploadimage_edit" type="file" name="uploadedfile_edit" class="custom-file-input" onchange="changeImg('uploadimage_edit', 'noticia_img')">
                            <label id="image-label-custom" class="custom-file-label">Escoger Imagen</label>
                        </div>
                    </div>
                    <br>
                    <img id="noticia_img" style="max-width: 440px; max-height: 350px">
                </div>
                <hr>
                <div class="form-group">
                    <input id="filename_mini" name="filename_mini" hidden>
                    <label class="mt-3" style="color: #707275">Cambiar imagen miniatura (circular):</label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input id="uploadimage_mini_edit" type="file" name="uploadedfile_mini_edit" class="custom-file-input" onchange="changeImg('uploadimage_mini_edit', 'noticia_img_mini')">
                            <label id="image-mini-label-custom" class="custom-file-label">Escoger Imagen miniatura</label>
                        </div>
                    </div>
                    <br>
                    <img id="noticia_img_mini" style="max-width: 440px; max-height: 350px">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditarNoticia" onclick="editarNoticia()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function(){
        bsCustomFileInput.init();

        $("#editNoticia").on("hidden.bs.modal", function(){
            const image = document.getElementById('noticia_img')
            image.src = ""

            const imageMini = document.getElementById('noticia_img_mini')
            imageMini.src = ""

            const fileImage = document.getElementById('uploadimage_edit')
            fileImage.value = null

            const fileImageMini = document.getElementById('uploadimage_mini_edit')
            fileImageMini.value = null

            const imageLabelCustom = document.getElementById('image-label-custom')
            imageLabelCustom.innerText = 'Escoger imagen'

            const imageMiniLabelCustom = document.getElementById('image-mini-label-custom')
            imageMiniLabelCustom.innerText = 'Escoger imagen miniatura'
        })
    });

    function changeImg(fileInputId, imgId){
        const inputImg = document.getElementById(fileInputId)
        const file = inputImg.files[0];

        const img = document.getElementById(imgId)

        if(file != null) img.src = URL.createObjectURL(file)
        else img.src = ""
    }
    
    $.get('../api/v1/noticias/all/',{}, function(returnedData){
        if(returnedData["error"] == false){
            returnedData["files"].forEach(function(data){
                $("#eventos").append(
                    "<tr>"+
                        "<td>" + data["descripcion"] + "</td>"+
                        "<td>" +
                            "<button onclick='showEditNoticiaModal(" + data["id_noticia_promocion"] + ")' class='btn btn-info btn-circle btn-md' type='button'>"+
                                "<i class='fa fa-pencil'></i>"+
                            "</button>" + 
                            "<button title='Borrar' onclick='deleterecord(\"noticia\"," + data["id_noticia_promocion"] + ")' class='btn btn-primary btn-circle btn-md' type='button'>"+
                                "<i class='fa fa-trash'></i>"+
                            "</button>"+
                        "</td>"+
                    "</tr>"
                );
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
            buttons: [
                {extend: 'excel', title: 'Eventos registrados'},
                {extend: 'pdf', title: 'Eventos registrados'},
                {extend: 'print', customize: function (win){
                        $(win.document.body).addClass('white-bg');
                        $(win.document.body).css('font-size', '10px');
                        $(win.document.body).find('table')
                            .addClass('compact')
                            .css('font-size', 'inherit');
                    }
                }
            ]
        });
    });
    
    function showAddNoticiaModal(){
        $("#addNoticia").modal('toggle');
    }
    
    function guardarNoticia(){
        let descripcion = $("#descripcion").val();
        var file = $("#uploadimage").get(0).files[0];
        var fileMini = $("#uploadimage-mini").get(0).files[0];
        const button = document.getElementById('btnGuardarEvento')
        
        if(descripcion != "" && file != undefined && fileMini != undefined){
            button.disabled = true
            var formData = new FormData();
            formData.append('uploadedfile', file);
            formData.append('uploadedfile-mini', fileMini);
            $.ajax({
                type: 'POST',
                data: formData,
                url: '../api/upload/images/admin/new_upload_file_noticia.php',
                cache: false,
                contentType: false,
                processData: false,
                success: function(returnedImagen){
                    if(returnedImagen["response"] == "success"){
                        $.post('../api/v1/create_noticia',{
                            descripcion: descripcion,
                            image: returnedImagen["data"]['image'],
                            imageMini: returnedImagen["data"]['imageMini'],
                        }, function(returnedData){
                            if(returnedData["status"] == 'success'){
                                SweetAlert("url_success", returnedData["msg"], "noticias_promociones.php");
                            }else{
                                SweetAlert("error", returnedData["msg"]);
                            }
                        })
                    }
                    button.disabled = false
                }
            })
        } else {
            SweetAlert("error", "Debe completar todos los campos");
        }
    }
    
    function showEditNoticiaModal(id){
        $("#editNoticia").modal('toggle');
        $.get('../api/v1/noticia/' + id,{}, function(returnedData){
            if(returnedData["error"] == false){
                $("#id_noticia").val(returnedData["data"]["id_noticia_promocion"]);
                $("#descripcion_edit").val(returnedData["data"]["descripcion"]);
                $("#noticia_img").attr("src", returnedData["data"]["url_file"]);
                $("#filename").val(returnedData["data"]["filename"]);

                if(returnedData["data"]["url_file_mini"] != null)
                    $("#noticia_img_mini").attr("src", returnedData["data"]["url_file_mini"]);

                $("#filename_mini").val(returnedData["data"]["filename_mini"]);
            }
        });
    }
    
    function editarNoticia(){
        let descripcion = $("#descripcion_edit").val();
        var image = $("#uploadimage_edit").get(0).files[0];
        var imageMini = $("#uploadimage_mini_edit").get(0).files[0];

        let id = $("#id_noticia").val();
        const button = document.getElementById('btnEditarNoticia')
        
        if(descripcion != "" && image != undefined || imageMini != undefined){
            button.disabled = false
            var formData = new FormData();
            formData.append('uploadedfile_edit', image);
            formData.append('uploadedfile_mini_edit', imageMini);
            $.ajax({
                type: 'POST',
                data: formData,
                url: '../api/upload/images/admin/new_upload_edit_noticia.php',
                cache: false,
                contentType: false,
                processData: false,
                success: function(returnedImagen){
                    if(returnedImagen["status"] == "success"){
                        $.post('../api/v1/edit_noticia',{
                            id: id,
                            descripcion: descripcion,
                            image: returnedImagen["image"],
                            imageMini: returnedImagen["imageMini"],
                        }, function(returnedData){
                            console.log(returnedData);
                            if(returnedData["status"] == 'success'){
                                SweetAlert("url_success", returnedData["msg"], "noticias_promociones.php");
                            }else{
                                SweetAlert("error", returnedData["msg"]);
                            }
                        })
                    }
                }
            })
        } else if(descripcion != ""){
            button.disabled = true
            $.post('../api/v1/edit_noticia',{
                id: id,
                descripcion: descripcion,
                image: '',
                imageMini: ''
            }).done((data) => {
                button.disabled = false
                if(data["status"] == 'success'){
                    SweetAlert("url_success", data["msg"], "noticias_promociones.php");
                }else{
                    SweetAlert("error", data["msg"]);
                }
            })
        } else {
            SweetAlert("error", "Dede completar todos los campos");
        }
    }

</script>
<?php
include_once("includes/footer.php");
?>