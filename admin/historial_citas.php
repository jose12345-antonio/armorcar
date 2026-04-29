<?php
$menu = "citas";
$sub_menu = "historial_citas";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Historial de Citas</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Historial de Citas</li>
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
                            <h5>Historial de Citas por Cliente</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div class="form-group col-md-6">
                            <label style="font-weight: bolder">Cliente*</label>
                                <select onchange = "returnClienteById(this.value)" id="id_cliente" class="select2_demo_1 form-control">
                                    <option value="0">Seleccione un cliente</option>
                                </select>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-citas">
                                    <thead>
                                        <tr>
                                            <th>Cliente</th>
                                            <!-- <th>Taller</th> -->
                                            <th>Vehículo</th>
                                            <th>Fecha y Hora</th>  
                                            <th>Asistente</th>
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

<script>
    
    var table; 

    $(document).ready(function (){
        $(".select2_demo_1").select2({});
        //$("#table-citas").hide();
        $("#espera").hide();
            $.get('../api/v1/clientes/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["clientes"].forEach(function(clientes){
                        $("#id_cliente").append("<option value='" + clientes["id_cliente"] + "'>" + clientes["nombre"] + "</option>");
                });
            }
        }).done(function(){
            table = $('#table-citas').DataTable({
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
        })
        
    });

    function returnClienteById(data){
            $.get('../api/v1/citas/completadasByCliente/', {id_cliente: data}, function(returnedData){
                table.clear().destroy(); 
            if(returnedData["error"] == false){
                returnedData["citas"].forEach(function(citas){
                    if(citas != []){
                        $("#body-citas").append("<tr><td>" + citas["id_cliente"]["nombre"] + "</td>" /* + "<td>" + citas["id_taller"]["nombre"] + "</td>" */
                        + "<td>" + citas["id_vehiculo"]["modelo"] + "</td>" + "<td>" + citas["fecha"] + " " + citas["hora"] + "</td>"
                        + "<td>" + citas["id_asistente"]["nombre"] + "</td>" + "</tr>");
                    } else {
                        $("#body-citas").append("<tr>" + "<td>" + "</td>" + "<td>" + "</td>"
                        + "<td>" + "</td>" + "<td>" + "</td>"
                        + "<td>" + "</td>" + "</tr>");
                    }
                });
            }
        }).done(function(){
            $("#table-citas").show();
            $("#espera").hide();
            table = $('#table-citas').DataTable({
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
        })
        }


</script>

<?php
include_once('includes/footer.php');
?>