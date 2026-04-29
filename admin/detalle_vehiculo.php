<?php
$menu = "detalle_vehiculo";
include_once("includes/header.php");
?>
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>Esquema de Detalles del Vehículo</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <strong>Esquema de Detalles del Vehículo</strong>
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
                    <h5 id="tile-title1">Esquema de Detalles del Vehículo</h5>
                    <div class="ibox-tools">
                        <a class="collapse-link">
                            <i class="fa fa-chevron-up"></i>
                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    <div>
                        <button class="btn btn-block btn-primary" onclick="showImagenModal()">Cambiar Imagen Esquemática</button>
                    </div>
                    <br>
                    <div class="row">
                        <div class="col-lg-12" id="detalles">
                        </div>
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

<div class="modal inmodal" id="addImagen" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Cambiar Imagen Esquemática</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Imagen esquema:</label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input id="uploadimage" type="file" name="uploadedfile" class="custom-file-input">
                            <label class="custom-file-label">Escoger Imagen (Recomendado: 555x640)</label>
                        </div>
                     </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardar" onclick="guardarImagen()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function(){
       bsCustomFileInput.init();
    });
    
    $.get('../api/v1/detalle/all/',{}, function(returnedData){
        if(returnedData["error"] == false){
            returnedData["detalle"].forEach(function(details){
                $("#detalles").append("<center><img height='640' width='555' src='../api/upload/images/admin/" + details["imagen"] + "'/></center>");
            })
        }
    }).done(function(){
        $("#espera1").hide();
    });
    
    function showImagenModal(){
        $("#addImagen").modal('toggle');
    }
    
    function guardarImagen(){
        var file = $("#uploadimage").get(0).files[0];
        $("#btnGuardar").hide();
        
        if(file != undefined){
            var formData = new FormData();
            formData.append('uploadedfile', file);
            $.ajax({
                type: 'POST',
                data: formData,
                url: '../api/upload/images/admin/upload_detalles.php',
                cache: false,
                contentType: false,
                processData: false,
                success: function(returnedImagen){
                    if(returnedImagen["response"] == "success"){
                        $.post('../api/v1/detalle/edit/',{
                            imagen: returnedImagen["data"],
                        }, function(returnedData){
                            if(returnedData["error"] == false){
                                SweetAlert("url_success", returnedData["msg"], "detalle_vehiculo.php");
                            }else{
                                SweetAlert("error", returnedData["msg"]);
                                $("#btnGuardar").show();
                            }
                        })
                    }
                }
            })
        }else{
            SweetAlert("error", "Debe seleccionar una imagen");
            $("#btnGuardar").show();
        }
    }
</script>
<?php
include_once("includes/footer.php");
?>