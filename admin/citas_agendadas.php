<?php
$menu = "citas";
$sub_menu = "citas_agendadas";
include_once('includes/header.php');
date_default_timezone_set('America/Guayaquil');
$hoy = date('m/d/Y');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Citas Agendadas</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Citas Agendadas</li>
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
                            <h5>Citas Agendadas en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#exampleModalCenter">
                            Agregar Cita 
                            </button>

                        <!-- Modal -->
                            <div class="modal fade" id="exampleModalCenter" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="exampleModalLongTitle">Agregar Nueva Cita</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                    <div class="modal-body">
                                        <div class="form-group">
                                            <label style="font-weight: bolder">Cliente*</label>
                                            <select id="id_cliente" onchange="detectChange(this)" class="select2_demo_1 form-control">
                                            <option value="0">Seleccione un cliente</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label style="font-weight: bolder">Vehiculo*</label>
                                            <select id="id_vehiculo1" class="select2_demo_1 form-control">
                                            <option value="0">Seleccione un Vehiculo</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label style="font-weight: bolder">Taller*</label>
                                            <select id="id_taller"  class="select2_demo_1 form-control">
                                            <option value="0">Seleccione un Taller</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label style="font-weight: bolder">Motivo de la Cita :*</label>
                                            <input class="form-control" type="text" id="motivo" autocomplete="off"   />
                                        </div>
                                        <div class="form-group">
                                            <label style="font-weight: bolder">Tipo Plan*</label>
                                                <select id="id_plan"  class="select2_demo_1 form-control">
                                                <option value="0">Seleccione un Plan</option>
                                                </select>
                                        </div>
                                        <div class="form-group">
                                            <label style="font-weight: bolder">Fecha:*</label>
                                            <input class="form-control" type="date" id="fecha" />
                                        </div>
                                        <div class="form-group">
                                            <label style="font-weight: bolder">Hora:*</label>
                                            <input class="form-control" type="time" id="hora" />
                                        </div>
                                    
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                        <button type="button" onclick="guardarAsistente()" class="btn btn-primary">Guardar Cita</button>
                                    </div>
                                </div>
                            </div>
                        </div>  
                        <br>  
                        <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-citas">
                                    <thead>
                                        <tr>
                                            <th>Codigo Armorcar</th>
                                            <th>Cliente</th>
                                            <th>Taller</th>
                                            <th>Vehículo</th>
                                            <th>Fecha y Hora</th>
                                            <th>Celular</th>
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

<div class="wrapper wrapper-content">
    <div class="row">
        <div class="col-lg-12">
            <div class="row">
                <div class="col-lg-12">
                    <div class="ibox">
                        <div class="ibox-title">
                            <h5>Retiro de vehiculo en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-retiro">
                                    <thead>
                                        <tr>
                                            <th>Cliente</th>
                                            <th>Vehículo</th>
                                            <th>Fecha y Hora</th>
                                            <th>Celular</th>
                                            <th>Dirección</th>
                                            <th style="text-align: center">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-retiro">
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
    </div>
</div>

<div class="modal inmodal" id="addAsistente" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Añadir Asistente</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id_cita" hidden>
                    <label>Asistente*</label>
                        <select id="id_asistente" class="select2_demo_1 form-control">
                        </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnAdd" onclick="addAsistente()" class="btn btn-primary">Añadir</button>
            </div>
        </div>
    </div>
</div>

<script>
    function guardarAsistente(){
        let id_cliente = $("#id_cliente").val();
        let taller = $("#id_taller").val();
        let vehiculo = $("#id_vehiculo1").val();
        let fecha = $("#fecha").val();
        let hora = $("#hora").val();
        let motivo_cita = $("#motivo").val();
        let id_plan = $("#id_plan").val();

        $("#btnGuardar").hide();
        $.post('../api/v1/citas/create/',{
                    id_cliente: id_cliente,
                    taller: taller,
                    vehiculo: vehiculo,
                    fecha: fecha,
                    hora: hora,
                    motivo_cita: motivo_cita,
                    id_plan: id_plan,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "citas_agendadas.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        
                    }
                });
        
    } 
 function detectChange(selectOS) {
    console.log(selectOS.value)
    var id_cliente=selectOS.value;
    $.get("../api/v1/selectvehiculo/"+ id_cliente, {}, function (returnedData) {
      if (returnedData["error"] == false) {
        clientesVehiculos = returnedData["vehiculo"];
        $("#id_vehiculo1").empty();
        returnedData["vehiculo"].forEach(function (clientes) {
            
            if (clientes["agendado"]=='1') {
                console.log("entro");
                $("#id_vehiculo1").append(
                "<option value='" +
                clientes["id_vehiculo"] +
                "' disabled>" +
                clientes["modelo"]["descripcion"] +
                "</option>"
            );
            }else{
                $("#id_vehiculo1").append(
                "<option value='" +
                clientes["id_vehiculo"] +
                "'>" +
                clientes["modelo"]["descripcion"] +
                "</option>"
            );
            }
            
        });
      }
    });

}
    $('.clockpicker').clockpicker({
        placement: 'bottom',
    });
    
    $('#data_1 .input-group.date').datepicker({
        todayBtn: "linked",
        keyboardNavigation: false,
        forceParse: false,
        calendarWeeks: true,
        autoclose: true
    });

    $(document).ready(function (){
        $.get("../api/v1/clientes/all/", {}, function (returnedData) {
      if (returnedData["error"] == false) {
        clientesVehiculos = returnedData["clientes"];
        returnedData["clientes"].forEach(function (clientes) {
          $("#id_cliente").append(
            "<option value='" +
            clientes["id_cliente"] +
            "'>" +
            clientes["nombre"] +
            "</option>"
          );
        });
      }
    });
    $.get("../api/v1/talleres/all/", {}, function (returnedData) {
      if (returnedData["error"] == false) {
        clientesVehiculos = returnedData["talleres"];
        returnedData["talleres"].forEach(function (clientes) {
            
            $("#id_taller").append(
            "<option value='" +
            clientes["nombre"] +
            "'>" +
            clientes["nombre"] +
            "</option>"
          );
        });
      }
    });
    $.get("../api/v1/mantenimientos/all/", {}, function (returnedData) {
      if (returnedData["error"] == false) {
        clientesVehiculos = returnedData["mantenimientos"];
        returnedData["mantenimientos"].forEach(function (clientes) {
         
            $("#id_plan").append(
            "<option value='" +
            clientes["id_plan"] +
            "'>" +
            clientes["nombre"] +
            "</option>"
          );
        });
      }
    });
        $(".select2_demo_1").select2({});
        $("#table-citas").hide();
        $("#table-retiro").hide();
        
        $.get('../api/v1/citas/all/', {}, function(returnedData){
            console.log('Estas son las citas: ', returnedData);
            if(returnedData["error"] == false){
                returnedData["citas"].forEach(function(citas){
                    if (citas["id_taller"] == 3){
                        if (citas["id_asistente"] == 3){
                            $("#body-retiro").append(
                                "<tr>"+
                                    "<td>" + citas["id_vehiculo"]["codigo_armorcar"] + "</td>" + 
                                    "<td>" + citas["id_cliente"]["nombre"] + "</td>" + 
                                    "<td>" + citas["id_vehiculo"]["modelo"]["descripcion"] + "</td>" +
                                    "<td>" + citas["fecha"] + "\n" + citas["hora"] + "</td>" + 
                                    "<td>" + citas["id_cliente"]["celular"]+ "</td>" +
                                    "<td>" + citas["direccion"] + "</td> " +
                                    "<td style='text-align: center'>" +
                                        "<button onclick='showAsistenteModal(" + citas["id_cita"] + ")' class='btn btn-info btn-circle btn-md' type='button' title='Asignar Asistente'>"+
                                            "<i class='fa fa-plus'></i>"+
                                        "</button>"+
                                    "</td>" +
                                "</tr>"
                            );
                        } else{
                            var agendado = "Agendado";
                            $("#body-retiro").append(
                                "<tr>"+
                                "<td>" + citas["id_vehiculo"]["codigo_armorcar"] + "</td>" + 
                                    "<td>" + citas["id_cliente"]["nombre"] + "</td>" + 
                                    "<td>" + citas["id_vehiculo"]["modelo"]["descripcion"] + "</td>" + 
                                    "<td>" + citas["fecha"] + "\n" + citas["hora"] + "</td>" + 
                                    "<td>" + citas["id_cliente"]["celular"]+ "</td>" +
                                    "<td>" + citas["direccion"] + "</td>"+
                                    "<td style='text-align: center'>"+
                                        "<button onclick='showAsistenteModal(" + citas["id_cita"] + ")' class='btn btn-info btn-lg' type='button' title='Asignar Asistente'>" + agendado + "</button>"+
                                    "</td>"+
                                "</tr>"
                            );
                        }   
                    } else {
                        if (citas["id_asistente"] == 3){
                            $("#body-citas").append(
                                "<tr>"+
                                "<td>" + citas["id_vehiculo"]["codigo_armorcar"] + "</td>" + 
                                    "<td>" + citas["id_cliente"]["nombre"] + "</td>" + 
                                    "<td>" + citas["id_taller"]["nombre"] + "</td>" +
                                    "<td>" + citas["id_vehiculo"]["modelo"]["descripcion"] + "</td>" + 
                                    "<td>" + citas["fecha"] + "\n" + citas["hora"] + "</td>" +
                                    "<td>" + citas["id_cliente"]["celular"]+ "</td>" + 
                                    "<td>" + 
                                        "<button onclick='showAsistenteModal(" + citas["id_cita"] + ")' class='btn btn-info btn-circle btn-md' type='button' title='Asignar Asistente'>"+
                                            "<i class='fa fa-plus'></i>"+
                                        "</button>"+
                                    "</td>" +
                                "</tr>"
                            );
                        } else {
                            var agendado = "Agendado";
                            $("#body-citas").append(
                                "<tr>"+
                                "<td>" + citas["id_vehiculo"]["codigo_armorcar"] + "</td>" + 
                                    "<td>" + citas["id_cliente"]["nombre"] + "</td>" + 
                                    "<td>" + citas["id_taller"]["nombre"] + "</td>" +
                                    "<td>" + citas["id_vehiculo"]["modelo"]["descripcion"] + "</td>" + 
                                    "<td>" + citas["fecha"] + "\n" + citas["hora"] + "</td>" +
                                    "<td>" + citas["id_cliente"]["celular"]+ "</td>" + 
                                    "<td>" + "<button onclick='showAsistenteModal(" + citas["id_cita"] + ")' class='btn btn-info btn-lg' type='button' title='Asignar Asistente'>" + agendado +  "</button>" +
                                    "</td>" +
                                "</tr>"
                            );
                        }              
                    }
                });
            }
        }).done(function(){
            $("#table-citas").show();
            $("#table-retiro").show();
            $("#espera").hide();
            $("#espera1").hide();
            $('#table-citas').DataTable({
                ordering: false,
                "language": {
                    "lengthMenu": "Mostrando _MENU_ resultados",
                    "zeroRecords": "No hay resultados para mostrar",
                    "infoEmpty": "No hay resultados",
                    "infoFiltered": "(filtrado de _MAX_ resultados totales)",
                    "search": "Buscar",
                },
                pageLength: 25,
                responsive: true,
                dom: '<"html5buttons"B>lTfgitp',
                buttons: [
                    {extend: 'excel', title: 'Citas Agendadas del Sistema'},
                    {extend: 'pdf', title: 'Citas Agendadas del Sistema'},
                    {extend: 'print',
                        customize: function (win){
                            $(win.document.body).addClass('white-bg');
                            $(win.document.body).css('font-size', '10px');
                            $(win.document.body).find('table').addClass('compact').css('font-size', 'inherit');
                        }
                    }
                ],
            });
            $('#table-retiro').DataTable({
                ordering: false,
                "language": {
                    "lengthMenu": "Mostrando _MENU_ resultados",
                    "zeroRecords": "No hay resultados para mostrar",
                    "infoEmpty": "No hay resultados",
                    "infoFiltered": "(filtrado de _MAX_ resultados totales)",
                    "search": "Buscar",
                },
                pageLength: 25,
                responsive: true,
                dom: '<"html5buttons"B>lTfgitp',
                buttons: [
                    {extend: 'excel', title: 'Retiro de Vehículos'},
                    {extend: 'pdf', title: 'Retiro de Vehículos'},
                    {extend: 'print',
                        customize: function (win){
                            $(win.document.body).addClass('white-bg');
                            $(win.document.body).css('font-size', '10px');
                            $(win.document.body).find('table').addClass('compact').css('font-size', 'inherit');
                        }
                    }
                ],
            });
        })
    });
    
    function showAsistenteModal(id_cita){
        $("#id_cita").val(id_cita);
        $("#addAsistente").modal('toggle');
    }
    
    function showReagendarModal(id_cita){
        $("#id_cita2").val(id_cita);
        $("#reagendar").modal('toggle');
    }
    
    $.get('../api/v1/asistentes/all/', {}, function(returnedData){
		if(returnedData["error"] == false){
			returnedData["asistentes"].forEach(function(asistentes){
                $("#id_asistente").append("<option value='" + asistentes["id_asistente"] + "'>" + asistentes["nombre"] + "</option>");
			})
		}else{
			SweetAlert("error", returnedData["msg"]);
		}
	}).done($(function(){
        $(".select2_demo_1").select2({
                theme: 'bootstrap4',
			    width: '100%',
			    placeholder: "Seleccione el asistente",
                allowClear: true,
			    });
		    }));

    function addAsistente(){

    let id_cita = $("#id_cita").val();
    console.log(id_cita);
    let id_asistente = $("#id_asistente").val();
    $("#btnAdd").hide();

    if(id_asistente == ""){
    SweetAlert("error", "Por favor, llene todos los campos");
    $("#btnAdd").show();
    }else{
        $.post('../api/v1/citas/edit/',{
            id_cita: id_cita,
            id_asistente: id_asistente,
        }, function(returnedData){
            if(returnedData["error"] == false){
                SweetAlert("url_success", returnedData["msg"], "citas_agendadas.php");
            }else{
                SweetAlert("error", returnedData["msg"]);
                $("#btnAdd").show();
            }
        });
    }
}
    
    function reagendar(){
        $("#btnReagendar").hide();
        let id_cita = $("#id_cita2").val();
        let hora = $("#hora").val();
        let fecha = $("#fecha").val();
        let dia = fecha.substr(3, 2);
        let mes = fecha.substr(0,2);
        let anio = fecha.substr(6,4);
        let fecha_format = anio + "-" + mes + "-" + dia;
        console.log('id_cita = ' + id_cita + 'hora = ' + hora + ' fecha = ' + fecha_format);
        if(hora != "" && fecha != ""){
            $.post('../api/v1/cita/reagendar/',{
                id_cita: id_cita,
                hora: hora,
                fecha: fecha_format,
            }, function(returnedData){
                if(returnedData["error"] == false){
                    SweetAlert("url_success", returnedData["msg"], "citas_agendadas.php");
                }else{
                    SweetAlert("error", returnedData["msg"]);
                    $("#btnReagendar").show();
                }
            });
        }else{
            SweetAlert("error", "Debe llenar todos los campos");
        }
    }

</script>

<?php
include_once('includes/footer.php');
?>