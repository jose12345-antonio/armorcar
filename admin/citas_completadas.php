<?php
$menu = "citas";
$sub_menu = "citas_completadas";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Citas Completadas</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Citas Completadas</li>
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
                            <h5>Citas Completadas en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-citas">
                                    <thead>
                                        <tr>
                                            <th>Cliente</th>
                                            <!-- <th>Taller</th> -->
                                            <th>Vehículo</th>
                                            <th>Fecha y Hora</th>  
                                            <th style="text-align: center">Cronología</th>
                                            <th style="text-align: center">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-citas">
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

<div class="modal inmodal" id="showTimeLine" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">TimeLine Citas</h4>
            </div>
            <div class="modal-body">
                <div id="vertical-timeline" class='vertical-container dark-timeline center-orientation'>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>

    $(document).ready(function (){
        $("#table-citas").hide();
        
        $.get('../api/v1/citas/completadas/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["citas"].forEach(function(citas){
                        $("#body-citas").append("<tr><td>" + citas["id_cliente"]["nombre"] + "</td>" /* + "<td>" + citas["id_taller"]["nombre"] + "</td>" */
                        + "<td>" + citas["id_vehiculo"]["modelo"] + "</td>" + "<td>" + citas["fecha"] + " " + citas["hora"] + "</td>"
                        + "<td style='text-align: center'><button onclick='showTimeLineModal(" + citas["id_cita"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-eye'></i></button></a>" + "</td>"
                        + "<td style='text-align: center'>" + " <button title='Borrar' onclick='deleterecord(\"cita\"," + citas["id_cita"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td>"
                        + "</tr>");
                });
            }
        }).done(function(){
            $("#table-citas").show();
            $("#espera").hide();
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
                buttons: [{extend: 'excel', title: 'Citas Completadas del Sistema'},
                          {extend: 'pdf', title: 'Citas Completadas del Sistema'},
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
    
    function showTimeLineModal(id_cita){
        $("#id_cita").val(id_cita);
        $("#showTimeLine").modal('toggle');
        
        $.get('../api/v1/timelineCita/' + id_cita, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#vertical-timeline").empty();
                returnedData["timeline"].forEach(function(timeline) {
                    $("#vertical-timeline").append(
                        "<div class='vertical-timeline-block'>" +
                            "<div class='vertical-timeline-icon navy-bg'>" +
                                    "<i class='fa fa-check'></i>" +
                            "</div>" +
                            "<div class='vertical-timeline-content'>" +
                                "<h2 style='font-weight: bolder'>" + timeline["status"]["nombre"] + "</h2>" +
                                    "<p>" + timeline["actividad"] + "</p>" +
                                "<span class='vertical-date' style='font-size: 12'>" +
                                timeline["fecha"] + "<br/>" +
                                    "<h4 style='color: red'>" + timeline["hora"] + "</h4>" +
                                "</span>" +
                            "</div>" +
                        "</div>")
                })
            }   
        })
    }


</script>

<?php
include_once('includes/footer.php');
?>