<?php
$menu = "citas";
$sub_menu = "orden_trabajo";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Órdenes de Trabajo</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Órdenes de Trabajo</li>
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
                            <h5>Órdenes de Trabajo en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-orden">
                                    <thead>
                                        <tr>
                                            <th>Fecha Actual</th>
                                            <th>Cliente</th>
                                            <th>Modelo del auto</th>
                                            <th>Asistente</th>
                                            <th>Fecha y Hora de Entrega</th>
                                            <th style="text-align: center">Acciones</th>
                                    </thead>
                                    <tbody id="body-orden">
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

<div class="modal inmodal" id="showOrden" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Orden de Trabajo</h4>
            </div>
            <div class="modal-body" id="data">
            </div>
            <div class="modal-footer">
                <button type="button" id="btnAdd" class="btn btn-primary" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>


<script>

    $(document).ready(function (){
        //$("#table-orden").hide();

        
        $.get('../api/v1/form_ingreso/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["formularios"].forEach(function(form){
                    if (form["imagen_vehiculo"] == "null"){
                        $("#body-orden").append("<tr>" 
                    + "<td>" + form["fecha_actual"] + "</td>"
                    + "<td>" + form["id_cliente"]["nombre"] + "</td>"
                    + "<td>" + form["id_cita"]["id_vehiculo"]["modelo"]["descripcion"] + "</td>"
                    + "<td>" + form["asistente"]["nombre"] + "</td>" 
                    + "<td>" + form["fecha_entrega"] + " " + form["hora_entrega"] + "</td>" 
                    + "<td style='text-align: center'><button onclick='showOrdenModal(" + form["id_form"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-eye'></i></button></a>" 
                    + " " + " <button title='Borrar' onclick='deleterecord(\"form\"," + form["id_form"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td>"
                    + "</tr>");
                    } else {
                        $("#body-orden").append("<tr>" 
                    + "<td>" + form["fecha_actual"] + "</td>"
                    + "<td>" + form["id_cliente"]["nombre"] + "</td>"
                    + "<td>" + form["id_cita"]["id_vehiculo"]["modelo"] + "</td>"
                    + "<td>" + form["asistente"]["nombre"] + "</td>" 
                    + "<td>" + form["fecha_entrega"] + " " + form["hora_entrega"] + "</td>" 
                    + "<td style='text-align: center'><button onclick='showOrdenModal(" + form["id_form"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-eye'></i></button></a>" 
                    + " " + "<a href='../api/upload/images/app/diagnostico_vehiculos/" + form["imagen_vehiculo"] +"' target='_blank'><button class='btn btn-white btn-md' type='button'><i class='fa fa-download' style='color: black'> VER ARCHIVO</i></a>"
                    + " " + " <button title='Borrar' onclick='deleterecord(\"form\"," + form["id_form"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td>"
                    + "</tr>");
                    }
                });
            }
        }).done(function(){
            $("#table-orden").show();
            $("#espera").hide();
            $('#table-orden').DataTable({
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
                buttons: [{extend: 'excel', title: 'Orden de Trabajo del Sistema'},
                          {extend: 'pdf', title: 'Orden de Trabajo  del Sistema'},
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
    
    function showOrdenModal(id_form){
        $("#id_form").val(id_form);
        $("#showOrden").modal('toggle');
        $.get('../api/v1/form/' + id_form, {}, function(returnedData){
                    var cita_registrada;
                    var prueba_ruta;
                    var lavada_especial;
                    var servicio_movilidad;
                    var tel_oficina;
                    var telefono;
                    var cono;
                    var motor;
                    var kilometraje;
                    var precio_mantenimiento;
                    var observaciones;
                    var precio_motor;
                    var precio_aceite;
                    var problemas_clientes;
                    var antena;
                    var encendedor;
                    var llanta;
                    var radio;
                    var moquetas;
                    var gata;
                    var plumas;
                    var espejo;
                    var herman;
                    var vidrio;
                    var extinguidor;
                    var triangulos;
                    var llaves;
                    var seguro;
                    var cd;
                    var botiquin;
                    var signos  ;
                    var tapacubos;
                    var tapagas;
                    var combustible;
                    var abc;
                    var cambioAceite;
                    if (returnedData["form"]["cita_registrada"] == "true"){
                        cita_registrada = "SI";
                    } else {
                        cita_registrada = "NO";
                    }
                    if (returnedData["form"]["prueba_ruta"] == "true"){
                        prueba_ruta = "SI";
                    } else {
                        prueba_ruta = "NO";
                    }
                    if (returnedData["form"]["lavada_especial"] == "true"){
                        lavada_especial = "SI";
                    } else {
                        lavada_especial = "NO";
                    }
                    if (returnedData["form"]["servicio_movilidad"] == "true"){
                        servicio_movilidad = "SI";
                    } else {
                        servicio_movilidad = "NO";
                    }
                    if (returnedData["form"]["antena"] == "true"){
                        antena = "SI";
                    } else {
                        antena = "NO";
                    }
                    if (returnedData["form"]["encendedor"] == "true"){
                        encendedor = "SI";
                    } else {
                        encendedor = "NO";
                    }
                    if (returnedData["form"]["llanta"] == "true"){
                        llanta = "SI";
                    } else {
                        llanta = "NO";
                    }
                    if (returnedData["form"]["radio"] == "true"){
                        radio = "SI";
                    } else {
                        radio = "NO";
                    }
                    if (returnedData["form"]["moquetas"] == "true"){
                        moquetas = "SI";
                    } else {
                        moquetas = "NO";
                    }
                    if (returnedData["form"]["gata"] == "true"){
                        gata = "SI";
                    } else {
                        gata = "NO";
                    }
                    if (returnedData["form"]["plumas"] == "true"){
                        plumas = "SI";
                    } else {
                        plumas = "NO";
                    }
                    if (returnedData["form"]["espejo"] == "true"){
                        espejo = "SI";
                    } else {
                        espejo = "NO";
                    }
                    if (returnedData["form"]["herman"] == "true"){
                        herman = "SI";
                    } else {
                        herman = "NO";
                    }
                    if (returnedData["form"]["vidrio_electrico"] == "true"){
                        vidrio = "SI";
                    } else {
                        vidrio = "NO";
                    }
                    if (returnedData["form"]["extinguidor"] == "true"){
                        extinguidor = "SI";
                    } else {
                        extinguidor = "NO";
                    }
                    if (returnedData["form"]["triangulos"] == "true"){
                        triangulos = "SI";
                    } else {
                        triangulos = "NO";
                    }
                    if (returnedData["form"]["llaves_ruedas"] == "true"){
                        llaves = "SI";
                    } else {
                        llaves = "NO";
                    }
                    if (returnedData["form"]["seguro_aros"] == "true"){
                        seguro = "SI";
                    } else {
                        seguro = "NO";
                    }
                    if (returnedData["form"]["cd"] == "true"){
                        cd = "SI";
                    } else {
                        cd = "NO";
                    }
                    if (returnedData["form"]["botiquin"] == "true"){
                        botiquin = "SI";
                    } else {
                        botiquin = "NO";
                    }
                    if (returnedData["form"]["signos"] == "true"){
                        signos = "SI";
                    } else {
                        signos = "NO";
                    }
                    if (returnedData["form"]["tapacubos"] == "true"){
                        tapacubos = "SI";
                    } else {
                        tapacubos = "NO";
                    }
                    if (returnedData["form"]["tapagas"] == "true"){
                        tapagas = "SI";
                    } else {
                        tapagas = "NO";
                    }
                    if (returnedData["form"]["abc_motor"] == "true"){
                        abc = "SI";
                    } else {
                        abc = "NO";
                    }
                    if (returnedData["form"]["cambio_aceite"] == "true"){
                        cambioAceite = "SI";
                    } else {
                        cambioAceite = "NO";
                    }
                    if (returnedData["form"]["id_cliente"]["telefono"] == ""){
                        telefono = "N/A";
                    } else {
                        telefono = returnedData["form"]["id_cliente"]["telefono"];
                    }
                    if (returnedData["form"]["numero_cono"] == ""){
                        cono = "N/A";
                    } else {
                        cono = returnedData["form"]["numero_cono"];
                    }
                    if (returnedData["form"]["telefono_oficina"] == ""){
                        tel_oficina = "N/A";
                    } else {
                        tel_oficina = returnedData["form"]["telefono_oficina"];
                    }
                    if (returnedData["form"]["motor"] == ""){
                        motor = "N/A";
                    } else {
                        motor = returnedData["form"]["motor"];
                    }
                    if (returnedData["form"]["kilometraje"] == ""){
                        kilometraje = "N/A";
                    } else {
                        kilometraje = returnedData["form"]["kilometraje"];
                    }
                    if (returnedData["form"]["motor"] == ""){
                        motor = "N/A";
                    } else {
                        motor = returnedData["form"]["motor"];
                    }
                    if (returnedData["form"]["combustible"] == "null"){
                        combustible = 0;
                    } else {
                        combustible = returnedData["form"]["combustible"];
                    }
                    if (returnedData["form"]["precio_mantenimiento"] == ""){
                        precio_mantenimiento = 0;
                    } else {
                        precio_mantenimiento = returnedData["form"]["precio_mantenimiento"];
                    }
                    if (returnedData["form"]["observaciones"] == ""){
                        observaciones = "N/A";
                    } else {
                        observaciones = returnedData["form"]["observaciones"];
                    }
                    if (returnedData["form"]["abc_precio"] == ""){
                        precio_motor = 0;
                    } else {
                        precio_motor = returnedData["form"]["abc_precio"];
                    }
                    if (returnedData["form"]["precio_cambio_aceite"] == ""){
                        precio_aceite = 0;
                    } else {
                        precio_aceite = returnedData["form"]["precio_cambio_aceite"];
                    }
                    if (returnedData["form"]["problemas_clientes"] == ""){
                        problemas_clientes = "N/A";
                    } else {
                        problemas_clientes = returnedData["form"]["problemas_clientes"];
                    }
                    $("#data").empty();
                    $("#data").append(
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>¿Tiene cita registrada?: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + cita_registrada + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>¿Requiere una prueba de ruta?: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + prueba_ruta + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>¿Requiere una lavada especial?: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + lavada_especial + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>¿Requiere servicio de movilidad?: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + servicio_movilidad + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Método de Pago: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + returnedData["form"]["metodo_pago"]["nombre"] + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Número de Cono: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + cono + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Dirección: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + returnedData["form"]["id_cliente"]["direccion"] + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Teléfono Oficina: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + tel_oficina + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Teléfono Casa: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + telefono + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Teléfono Celular: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + returnedData["form"]["id_cliente"]["celular"] + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Correo Electrónico: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + returnedData["form"]["id_cliente"]["correo"] + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Modelo del Vehículo: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + returnedData["form"]["id_cita"]["id_vehiculo"]["modelo"] + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Chasis del Vehículo: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + returnedData["form"]["id_cita"]["id_vehiculo"]["chasis"] + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Motor del Vehículo: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + motor + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Kilometraje del Vehículo: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + kilometraje + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Color del Vehículo: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + returnedData["form"]["id_cita"]["id_vehiculo"]["color"] + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Placa del Vehículo: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + returnedData["form"]["id_cita"]["id_vehiculo"]["placa"] + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Fecha de Venta: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + returnedData["form"]["fecha_venta"] + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Precio de Mantenimiento: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + "$" + precio_mantenimiento + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Observaciones: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + observaciones + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Antena: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + antena + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Encendedor: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + encendedor + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Llantas: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + llanta + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Radio: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + radio + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Moquetas: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + moquetas + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Gata: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + gata + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Plumas: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + plumas + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Espejo: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + espejo + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Herman.: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + herman + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Vidrio Eléctrico: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + vidrio + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Extinguidor: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + extinguidor + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Triángulos: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + triangulos + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Llaves de Ruedas: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + llaves + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Seguro de Aros: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + seguro + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>CD: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + cd + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Botiquín: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + botiquin + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Signos: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + signos + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Tapacubos: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + tapacubos + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Tapagas: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + tapagas + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Combustible (%): </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + combustible*100 + "%" + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>ABC del Motor: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + abc + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Precio del Motor: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + "$" + precio_motor + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Cambio de Aceite: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>"  + cambioAceite + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Precio del Cambio de Aceite: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<span>" + "$" + precio_aceite + "</span>" + 
                            "</div>" +
                        "</div>" +
                        "<div class='row'>" +
                            "<div class='col-6'>" +
                                "<label style='font-weight: bolder'>Problemas denunciados por el cliente: </label>" +
                            "</div>" +
                            "<div class='col-6'>" +
                                "<textarea rows='6' readonly>" + problemas_clientes + "</textarea>" + 
                            "</div>" +
                        "</div>"
                        
                    )
        })
    }

</script>

<?php
include_once('includes/footer.php');
?>