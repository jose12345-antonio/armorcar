<?php
$menu = "terminos";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Términos y Condiciones</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Términos y Condiciones en el Sistema</li>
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
                            <h5>Administrar Términos y Condiciones en el Sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-terminos">
                                    <thead>
                                        <tr>
                                            <th>Comentarios</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-terminos">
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

<div class="modal inmodal" id="editEstado" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Modificar Términos y Condiciones</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id" hidden>
                    <label>Descripción</label>
                    <textarea class="form-control" id="descripcion"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" onclick="editEstado()" class="btn btn-primary">Modificar</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function (){

        $("#table-terminos").hide();
        
        $.get('../api/v1/terminos/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["terminos"].forEach(function(terminos){
                    $("#body-terminos").append("<tr><td>" + terminos["descripcion"] + "</td>" + "<td><button title='Cambiar nombre' onclick='showEstadoModal(" + terminos["id"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a></td>" + "</tr>");
                });
            }
        }).done(function(){
            $("#table-terminos").show();
            $("#espera").hide();
            $('#table-terminos').DataTable({
                ordering: false,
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
                buttons: [{extend: 'excel', title: 'Cotizaciones'},
                          {extend: 'pdf', title: 'Cotizaciones'},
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
    
    function showEstadoModal(id){
        $("#id").val(id);
        $.get('../api/v1/terminos/' + id, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#descripcion").val(returnedData["terminos"]["descripcion"]);
            }
        })
        $("#editEstado").modal('toggle');
    }

    function editEstado(){
        let id = $("#id").val();
        let descripcion = $("#descripcion").val();

        $.post('../api/v1/terminos/edit/',{
            id: id,
            descripcion: descripcion,
        }, function(returnedData){
            if(returnedData["error"] == false){
                SweetAlert("url_success", returnedData["msg"], "terminos_condiciones.php");
            }else{
                SweetAlert("error", returnedData["msg"]);
                $("#btnAdd").show();
            }
        });
}


</script>

<?php
include_once('includes/footer.php');
?>