<?php
$menu = "citas";
$sub_menu = "citas_estados";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Citas Estados</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Citas Estados</li>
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
                            <h5>Estados de las citas</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-estados">
                                    <thead>
                                        <tr>
                                            <th># Paso</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-estados">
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
                <h4 class="modal-title">Modificar Estado</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id_estado" hidden>
                    <label>Nombre Estado</label>
                    <input class="form-control" id="nombre" />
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
        $(".select2_demo_1").select2({});
        $("#table-citas").hide();
        $("#table-retiro").hide();
        
        $.get('../api/v1/estados/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                let i = 0;
                returnedData["estados"].forEach(function(estado){
                    i++;
                    $("#body-estados").append("<tr><td>" + i + "</td><td>" + estado["nombre"] + "</td><td><button title='Cambiar nombre' onclick='showEstadoModal(" + estado["id_estado"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a></td></tr>");
                });
            }
        }).done(function(){
            $("#table-citas").show();
            $("#table-retiro").show();
            $("#espera").hide();
            $("#espera1").hide();
            $('#table-citas').DataTable({
                ordering: true,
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
                buttons: [{extend: 'excel', title: 'Citas Agendadas del Sistema'},
                          {extend: 'pdf', title: 'Citas Agendadas del Sistema'},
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
            $('#table-retiro').DataTable({
                ordering: false,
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
                buttons: [{extend: 'excel', title: 'Retiro de Vehículos'},
                          {extend: 'pdf', title: 'Retiro de Vehículos'},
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
    
    function showEstadoModal(id_estado){
        $("#id_estado").val(id_estado);
        $.get('../api/v1/estado/' + id_estado, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#nombre").val(returnedData["estado"]["nombre"]);
            }
        })
        $("#editEstado").modal('toggle');
    }

    function editEstado(){
        let id_estado = $("#id_estado").val();
        let nombre = $("#nombre").val();

        $.post('../api/v1/estado/edit/',{
            id_estado: id_estado,
            nombre: nombre,
        }, function(returnedData){
            if(returnedData["error"] == false){
                SweetAlert("url_success", returnedData["msg"], "citas_estados.php");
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