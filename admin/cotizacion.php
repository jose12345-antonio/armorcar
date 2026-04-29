<?php
$menu = "cotizaciones";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Cotizaciones</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Cotizaciones de Vehículos</li>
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
                            <h5>Administrar Cotizaciones de Vehículos en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-cotizacion">
                                    <thead>
                                        <tr>
                                            <th>Nombre del Cliente</th>
                                            <th>Número de Celular</th>
                                            <th>Modelo del Vehículo</th>
                                            <th>Comentarios</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-cotizacion">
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


<script>
    $(document).ready(function (){

        $("#table-cotizacion").hide();
        
        $.get('../api/v1/cotizaciones/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["cotizaciones"].forEach(function(cotizacion){
                    $("#body-cotizacion").append("<tr><td>" + cotizacion["cliente"]["nombre"] + "</td><td>" + cotizacion["cliente"]["celular"] + "</td><td>" + cotizacion["modelo"] + "</td><td>" + cotizacion["mensaje"] + "</td></tr>");
                });
            }
        }).done(function(){
            $("#table-cotizacion").show();
            $("#espera").hide();
            $('#table-cotizacion').DataTable({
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
    
</script>

<?php
include_once('includes/footer.php');
?>