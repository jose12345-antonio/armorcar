<?php
$menu = "citas";
$sub_menu = "calendario";
include_once('includes/header.php');
date_default_timezone_set('America/Guayaquil');
$hoy = date('m/d/Y');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Calendario Citas</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Calendario Citas</li>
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
                        <div class="row">
                            <div class="col-lg-12">
                                <div id="calendario"></div>
                            </div>
                        </div>

                        <!-- Modal -->
                       
                            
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

<div class='modal inmodal modalparent' id='rutamodal' role='dialog' aria-hidden='true'>
        <div class='modal-dialog'>
            <div class='modal-content animated bounceInRight'>
                <div class='modal-header'><button type='button' class='close' data-dismiss='modal'><span aria-hidden='true'>&times;</span><span class='sr-only'>Close</span></button>
                    <h4 class='modal-title' id="rutaHeader"></h4>
                </div>
                <div class='modal-body'>
                    <div class='form-group'>
                        <input id="id_ruta" hidden>
                        <label>Fecha: </label>
                        <div class="input-group date fecha-class">
                            <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                            <input id="rutafecha" type="text" class="form-control" readonly>
                        </div>
                    </div>
                    <div class='form-group'>
                        <label>Hora: </label>
                        <div class="input-group clockpicker">
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-time"></span>
                            </span>
                            <input id="rutahora" readonly  type="text"  class="form-control" value="">
                        </div>
                    </div>
                    <div class='form-group'>
                        <label>Taller: </label>
                        
                        <input id="rutaInspector" readonly type="text" class="form-control" style='width:100%'>
                    </div>
                    <div class='form-group'>
                        <label>Vehiculo: </label>
                        
                        <input id="rutaVehiculo" readonly type="text" class="form-control" style='width:100%'>
                    </div>  
                    <div class='form-group'>
                        <label>Codigo Armorcar: </label>
                        
                        <input id="rutacodigo" readonly type="text" class="form-control" style='width:100%'>
                    </div>  
                    
                   
                </div>
                <div class='modal-footer'>
                    <button type='button' class='btn btn-white' data-dismiss='modal'>Cerrar</button>
                    
                </div>
            </div>
        </div>
    </div>



<script>
    var datos = [];

    function formato(texto){
  return texto.replace(/^(\d{2})-(\d{2})-(\d{4})$/g,'$3-$2-$1');
}

   
    
    $.get('../api/v1/citas/all/', {}, function(returnedData) {
    if (returnedData["error"] == false) {
        returnedData["citas"].forEach(function(ruta){
            var cliente = ruta["id_cliente"]["nombre"]+'\n'+'Codigo Armorcar : '+ruta["id_vehiculo"]["codigo_armorcar"];
            var hora = ruta["hora"];
            var fecha = ruta["fecha"];
            var texto = '2017-01-10';
var salida = formato(fecha);
console.log(salida);
            var estadoColor, textColor;
            var id_ruta = ruta["id_cita"];
            var dateString = '2023-01-10';
            
            var fech=moment(fecha).format('YYYY-DD-MM');
           
            var tag = salida + 'T' + hora;
            
            var data = {
                title: cliente,
                start: tag,
                end: fech,
                textColor: textColor,
                backgroundColor: estadoColor,
                id_ruta: id_ruta,
            }
            datos.push(data);
        });
    } else{
        SweetAlert("error", "Existió un error. Por favor actualice la ventana.");
    }
}).done(function() {
    
    $("#espera").hide();
    
    $("#calendario").fullCalendar({
        defaultView: 'month',
        editable: false,
        droppable: false,
        timeFormat: 'H(:mm)',
        header:{
            left: 'prev, next, today',
            center: 'title',
            right: 'month, agendaWeek, agendaDay',
        },
        editable: false,
        droppable: false,
        events: datos,
         eventClick: function(event, jsEvent, view){
            $.get('../api/v1/cita/' + event.id_ruta, {}, function(returnedData){
                if(returnedData["error"] == false){
                    
                    
                    
                    
                    $("#id_ruta").empty();
                    $("#id_ruta").val(returnedData["cita"]["id_cita"]);
                    $("#rutaHeader").empty();
                    $("#rutaHeader").append(returnedData["cita"]["id_cliente"]["nombre"]);
                    $("#rutafecha").val(returnedData["cita"]["fecha"]);
                    $("#rutafecha").val(returnedData["cita"]["fecha"]);
                    $("#rutahora").val(returnedData["cita"]["hora"]);
                    $("#rutaInspector").val(returnedData["cita"]["id_taller"]["nombre"]);
                    $("#rutaVehiculo").val(returnedData["cita"]["id_vehiculo"]["modelo"]["descripcion"]);
                    $("#rutacodigo").val(returnedData["cita"]["id_vehiculo"]["codigo_armorcar"]);
                    /* $("#rutaCliente").val(returnedData["ruta"]["empresa"]["id_empresa"]);
                    $("#rutaCliente").trigger('change.select2');
                    $("#rutaobservacion").val();
                    $("#rutaobservacion").val(returnedData["ruta"]["observacion"]); */
                    $("#rutamodal").modal('toggle');
                }else{
                    SweetAlert("error", "Hubo un error por favor actualice la ventana");
                }
            }); 
             }
   
    
});   
    
    /* let dia = $("#desde").val().substr(8);
    let mes = $("#desde").val().substr(5, 2);
    let anio = $("#desde").val().substr(0, 4);
    let fechaDesde = dia + "/" + mes + "/" + anio;
    
    let diaHasta = $("#hasta").val().substr(8);
    let mesHasta = $("#hasta").val().substr(5, 2);
    let anioHasta = $("#hasta").val().substr(0, 4);
    let fechaHasta = diaHasta + "/" + mesHasta + "/" + anioHasta; */
        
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