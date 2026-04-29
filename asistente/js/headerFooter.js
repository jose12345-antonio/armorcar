$(document).ready(function() {
    
});
  const colorPicker = document.querySelector('#color-picker');

colorPicker.addEventListener('change', (event) => {
    const colorPicker = document.querySelector('#color-picker');
    const color = colorPicker.value;
  
    // Convertir la cadena RGB en un código hexadecimal de seis dígitos
    const r = parseInt(color.substring(1, 3), 16);
    const g = parseInt(color.substring(3, 5), 16);
    const b = parseInt(color.substring(5, 7), 16);
    const hex = `#${r.toString(16).padStart(2, '0')}${g.toString(16).padStart(2, '0')}${b.toString(16).padStart(2, '0')}`;
    //editColor
    $('#editColor').val(hex);
    //alert(`El color seleccionado es: ${hex}`);
  console.log(`El nuevo color seleccionado es ${event.target.value}`);
});
  function mostrarColor() {
    
  }
$(document).ready(function() {

    $.get('../api/example2/bluenergy/getCorreoCuerpo', {}, function (returnedData) {
        proyecto=JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            //console.log(proyecto['data']);
            proyecto['data'].forEach(function (info) {  
                //correos.push({id_correo: info["id_correo"], name: info["description"]});
                $('#addMailStart').append("<option value='"+info["id_correo"]+"'>"+info["description"]+"</option>"); 
                $('#addMailFinish').append("<option value='"+info["id_correo"]+"'>"+info["description"]+"</option>"); 
                $('#addMailFailed').append("<option value='"+info["id_correo"]+"'>"+info["description"]+"</option>"); 
                
            });

         }
    }); 
   
    $.get('../api/example2/bluenergy/obtenerHeaderFooter', function(returnedData) {
        returned=JSON.parse(returnedData);
        if (returned["error"] == false) {

            if(returned["data"].length != 0){
                $('#add').hide();
                console.log(returned["data"]);
                returned["data"].forEach(function(data) {

                    $("#cuerpoImagen").attr("src",data["imagen"]);
                    $("#editImagen").attr("src",data["imagen"]); //imagen del modal
                    $("#Image_hidden").attr("src",data["imagen"]); //imagen del modal
                    $("#btnView").attr("href",data["imagen"]); //direccion del boton veiw
                    $("#btnDownload").attr("src",data["imagen"]);//direccion del boton download

                    $("#cuerpoTitulo").text("");
                    $("#cuerpoTitulo").append(data["header"]);
                    $("#editHeader").val(data["header"]);
                    $("#Image_hidden").val(data["imagen"]);
                    //color-picker
                    $("#cuerpoColor").text("");
                    $("#cuerpoColor").append("Color baner:<br><input type='color' name='colorPicker' value='"+data["color"]+"' disabled>");
                    let color=data["color"];
                    //$("#editColor").val(data["color"]);color-picker
                    $("#color-picker").val(color);
                    $("#editFooter").val(data["footer"]);
                    $("#btnSave").append(`
                        <a class="btn btn-primary3" onclick="editCuerpo(${data["id_contenedor"]})">Edit</a>
                    `);
                });
                $.getScript('https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.18/summernote-bs4.min.js', function () 
    {
        
                    $('#editFooter').summernote(
                        {
                            height: 400, // Establece la altura del campo de texto
                        }
                    );
                    

                    /*
                    $('#editFooter').summernote({

                        fontSizes: ['8', '9', '10', '11', '12', '13', '14', '15', '16', '18', '20', '22' , '24', '28', '32', '36', '40', '48'],
                        followingToolbar: false,
                        dialogsInBody: true,
                        toolbar:[
                            ['style', ['bold', 'italic', 'underline', 'clear']],
                            ['font', ['strikethrough', 'superscript', 'subscript']],
                            ['fontsize', ['fontsize']],
                            ['color', ['color']],
                            ['para', ['ul', 'ol', 'paragraph']],
                            ['height', ['height']]
                        ]
                    });
                    */

                }); 

            }else{
                $('#cuerpo').hide();
            }

        }
    });

    $.get('../api/example2/bluenergy/obtenerCorreoControl', function(returnedData) {
        returned=JSON.parse(returnedData);
            
        if (returned["error"] == false) {

            returned["data"].forEach(function(data) {
                if(data["name"] == 'DEAL'){
                    $('#addMailStart').val(data["id_correo"]);
                }else if(data["name"] == 'FINISH'){
                    $('#addMailFinish').val(data["id_correo"]);
                }else if(data["name"] == 'F_INSPECTION'){
                    $('#addMailFailed').val(data["id_correo"]);
                }
            });
  
        }
    });
                 
});




function addBase(){
    
    $("#modalAdd").text("");
    $("#modalAdd").append(`
        <button id="modalAbrir" type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bs-example-modal-lg2" data-bs-whatever="@mdo" style="display:none;">Open modal for @mdo</button>
        <!--  Modal content for the Large example -->
        <div class="modal fade" id="bs-example-modal-lg2" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="myLargeModalLabel">Register Email body</h4>
                        <button id="modalClose" type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body row">
                        <div class="mb-3 col-md-6">
                            <label for="inputEmail4" class="form-label">Imagen</label>
                            <input type="file" class="form-control" id="imagenHeader" placeholder="Name region">
                        </div>
                        <div class="mb-3 col-md-6">
                            <label for="inputEmail4" class="form-label">Color(Hexadecimal*)</label>
                            <input type="text" class="form-control" id="color" placeholder="Hexadecimal" name="nameRegion" pattern="[A-Za-z0-9]{1,15}">
                        </div>
                        <div class="mb-3 col-md-12">
                            <label for="inputEmail4" class="form-label">Title</label>
                            <input type="text" class="form-control" id="title" placeholder="Title of the email" name="nameRegion">
                        </div>
                        <div class="write-mdg-box mb-3">
                            <label class="form-label">Footer</label>
                            <textarea id="footer" data-toggle="maxlength" class="form-control" rows="13" placeholder="Add the footer of the email."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a  class="btn btn-primary3" onclick="guardarContenedor()">Save</a>
                    </div>
                </div>
            </div>
        </div>
    `);
    $("#modalAbrir").click();
}


function guardarContenedor(){
    
    var color  = $("#color").val();
    var title  = $("#title").val();
    var footer = $("#footer").val();
    if(color == ''){
        SweetAlert("warning", "There are empty fields!!");
    }else if(color.length > 6){
        SweetAlert("warning", "Only hexadecimals are accepted");
    }else if(title == ''){
        SweetAlert("warning", "There are empty fields!!");
    }else if(footer == ''){
        SweetAlert("warning", "There are empty fields!!");
    }else if($("#imagenHeader").val() == ''){
        SweetAlert("warning", "There are empty fields!!");
    }else{

        const $inputArchivos = document.querySelector("#imagenHeader")
        const archivosParaSubir = $inputArchivos.files
        if (!archivosParaSubir || !archivosParaSubir.length) {
            return;
        }
        for(var i=0; i<archivosParaSubir.length; i++){
            var fileSize = Math.round((archivosParaSubir[i].size / 1024));
            if (fileSize >= 2*1024) {
                SweetAlert("warning", "File too Big, please select a file less than 2mb.");
                return false;
            }
        }
        const formData = new FormData();
        for (const archivo of archivosParaSubir) {
            formData.append("archivos[]", archivo);
        }
    
        
        $.ajax({
            type: 'POST',
            data: formData,
            url: 'cargar_imagenes.php',
            cache: false,
            contentType: false,
            processData: false,
            success: function(returnedImagen){
                if(returnedImagen["response"] == "success"){
                    console.log(returnedImagen["data"]);
                    $.post('../api/example2/bluenergy/addContenedor', {
                        imagen: returnedImagen["data"][0],
                        color:  color,
                        title:  title,
                        footer: footer,
                    } , function(returnedData){
                        proyecto=JSON.parse(returnedData);
                        
                        if(proyecto["error"] == false){ 
                            window.location.reload();
                        }else{
                            SweetAlert("error", proyecto["msg"]); 
                        }

                    });

                }else{
                    SweetAlert("error", "La imagen no es valida ingresa otra.");
                }
            }
        })
        
    }

}


function btnEdit(){
    $("#editImagenInput").show();
    $("#contendoreBtn").hide();
}


function editCuerpo(id_contenedor){
    var image_old =  $('#Image_hidden').val();
    const inputFile = document.getElementById('editImagenInput');
    if (inputFile.files.length === 0) {
        console.log(id_contenedor);        
        console.log(image_old);
        swal({
            title: "Test",
            text: "Are you sure update?",
            type: "warning",
            showCancelButton: true,
            confirmButtonColor: "#27b394",
            confirmButtonText: "Yes",
            cancelButtonText: 'No',
            closeOnConfirm: false
        }, function () {
            var editColor = $("#editColor").val();
            var editHeader = $("#editHeader").val();
            var editFooter = $("#editFooter").val();
            var imagen = $('#Image_hidden').val();
           
           
                $.post('../api/example_4/bluenergy/updateEmails1', {
                    editColor : editColor,
                    editHeader : editHeader,
                    editFooter : editFooter,
                    imagen : imagen,
                    id_contenedor : id_contenedor,
                    
                }, function(returnedData) {
                    returned=JSON.parse(returnedData);
                    if (returned["error"] == false) {
                        SweetAlert("url_success", returned["msg"], "headerFooter.php");
                    }
                });
            
        });
 
    } else {
        swal({
            title: "Test",
            text: "Are you sure update?",
            type: "warning",
            showCancelButton: true,
            confirmButtonColor: "#27b394",
            confirmButtonText: "Yes",
            cancelButtonText: 'No',
            closeOnConfirm: false
        }, function () {
            var editColor = $("#editColor").val();
            var editHeader = $("#editHeader").val();
            var editFooter = $("#editFooter").val();
            var imagen = $('#editImagenInput').val();
            var file = $("#editImagenInput").get(0).files[0];
            var formData = new FormData();
            formData.append('ImageEditImput', file);

            $.ajax({
                type: 'POST',
                data: formData,
                url: '../admin/upload_banners_prueba.php',
                cache: false,
                contentType: false,
                processData: false,
                success: function(returnedImagen){
                    if(returnedImagen["response"] == "success"){
                        $.post('../api/example_4/bluenergy/updateEmails1', {
                            editColor : editColor,
                            editHeader : editHeader,
                            editFooter : editFooter,
                            imagen: returnedImagen["data"],
                            id_contenedor : id_contenedor,
                            
                        }, function(returnedData) {
                            returned=JSON.parse(returnedData);
                            if (returned["error"] == false) {
                                SweetAlert("url_success", returned["msg"], "headerFooter.php");
                            }
                        });


                       /*  $.post('../api/v1/banners/create/',{
                           
                            titulo: nombre,
                            tipo: tipo,
                        }, function(returnedData){
                            if(returnedData["error"] == false){
                                SweetAlert("url_success", returnedData["msg"], "banners.php");
                                btnGuardar.ladda('stop');
                            }else{
                                SweetAlert("error", returnedData["msg"]);
                                btnGuardar.ladda('stop');
                            }
                        }) */
                    }
                }
            })           
        });
  
}

}


function addCorreoProces(valor, id_control){
    var id_correo =  $('#'+valor).val();

    $.post('../api/example2/bluenergy/updateControl', {
        id_correo:   id_correo,
        id_control:  id_control,
    } , function(returnedData){
        proyecto=JSON.parse(returnedData);
        
        if(proyecto["error"] == false){ 
            //window.location.reload();
            toastr.success("Updated data");
        }else{
            SweetAlert("error", proyecto["msg"]); 
        }

    });

}
