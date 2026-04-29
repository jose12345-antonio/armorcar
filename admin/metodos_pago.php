<?php
$menu = "metodos_pago";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Métodos de Pago</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Métodos de Pago</li>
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
                            <h5>Métodos de Pago en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button style="background-color: #C36D15;" class="btn btn-block btn-primary" onclick="showAddModal()">Agregar Métodos de Pago</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-pagos">
                                    <thead>
                                        <tr>
                                            <th>Nombre</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-pagos">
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

<div class="modal inmodal" id="addPago" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Métodos de Pago</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Nombre:*</label>
                    <input class="form-control" type="text" id="nombre" autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardar" onclick="guardarMetodoPago()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editPagos" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Modificar Métodos de Pago</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id_pagos" hidden>
                    <label style="color: #707275">Nombre:</label>
                    <input class="form-control" type="text" id="nombre_edit" autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditar" onclick="editarMetodosPago()" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function (){
        
        $("#table-pagos").hide();
        
        $.get('../api/v1/metodos_pago/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["pagos"].forEach(function(pagos){
                    $("#body-pagos").append("<tr><td>" + pagos["nombre"] + "</td>" + "<td><button onclick='showEditModal(" + pagos["id_pagos"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" + " <button title='Borrar' onclick='deleterecord(\"metodos_pago\"," + pagos["id_pagos"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td></tr>");
                });
            }
        }).done(function(){
            $("#table-pagos").show();
            $("#espera").hide();
            $('#table-pagos').DataTable({
                ordering: false,
                "language": {
                    "lengthMenu": "Mostrando _MENU_ resultados",
                    "zeroRecords": "No hay resultados para mostrar",
                    "info": "Mostrando pagina _PAGE_ de _PAGES_",
                    "infoEmpty": "No hay resultados",
                    "infoFiltered": "(filtrado de _MAX_ resultados totales)",
                    "search": "Buscar",
                },
                pageLength: 25,
                responsive: true,
                dom: '<"html5buttons"B>lTfgitp',
                buttons: [{extend: 'excel', title: 'Métodos de Pago del Sistema'},
                          {extend: 'pdf', title: 'Métodos de Pago del Sistema'},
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
    
    function showAddModal(){
        $("#addPago").modal('toggle');
    }
    
    function guardarMetodoPago(){
        let nombre = $("#nombre").val();

        
        if(nombre == ""){
            SweetAlert("error", "Por favor escriba el método de pago");
        }else{
                $("#btnGuardar").hide();
                $.post('../api/v1/metodos_pago/create/', {
                    nombre: nombre,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "metodos_pago.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnGuardar").show();
                    }
                });
            }
        }
    
    
    function showEditModal(id_pagos){
        $("#espera").show();
        $("#table-admins").hide();
        $.get('../api/v1/metodos_pago/' + id_pagos, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#nombre_edit").val(returnedData["pagos"]["nombre"]);
            }
        }).done(function(){
            $("#espera").hide();
            $("#table-pagos").show();
            $("#editPagos").modal('toggle');
            $("#id_pagos").val(id_pagos);
        })
    }
    
    function editarMetodosPago(){
        let id_pagos = $("#id_pagos").val();
        let nombre = $("#nombre_edit").val();
        
        if(nombre == ""){
            SweetAlert("error", "Por favor escriba el método de pago");
        }else{
                $("#btnEditar").hide();
                $.post('../api/v1/metodos_pago/edit/', {
                    id_pagos: id_pagos,
                    nombre: nombre,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "metodos_pago.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnEditar").show();
                    }
                });
            }
        }
    
</script>

<?php
include_once('includes/footer.php');
?>