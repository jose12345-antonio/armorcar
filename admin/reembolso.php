<?php
$menu = "reembolso";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Reembolso</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Reembolso Paymentez</li>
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
                            <h5>Administrar Reembolsos en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-reembolso">
                                    <thead>
                                        <tr>
                                            <th>Nombre del Cliente</th>
                                            <th>Modelo del Vehículo</th>
                                            <th>ID de Transaccion</th>
                                            <th>Monto Cancelado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-reembolso">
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

<div class="modal inmodal" id="addReembolso" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Generar Reembolso</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id_pago" hidden>
                    <label style="color: #707275">ID Transaccion:</label>
                    <input class="form-control" type="text" id="id_transaccion" autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditar" onclick="reembolso()" class="btn btn-primary">Generar</button>
            </div>
        </div>
    </div>
</div>
<script>
    $(document).ready(function (){

        $("#table-reembolso").hide();
        
        $.get('../api/v1/reembolso/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["reembolso"].forEach(function(reembolso){
                    $("#body-reembolso").append("<tr><td>" + reembolso["cita"]["id_cliente"]["nombre"] 
                    + "</td><td>" + reembolso["cita"]["id_vehiculo"]["modelo"] 
                    + "</td><td>" + reembolso["id_transaccion"] 
                    + "</td><td>" + reembolso["monto"] + "</td>" + "<td>" 
                    + " <button onclick='showModal(" + reembolso["id_pago"] + ")' class='btn btn-primary btn-md' type='button' title='Asignar Reembolso'><i class='fa fa-money'></i> Reembolsar</button>" + "</td></tr>");
                });
            }
        }).done(function(){
            $("#table-reembolso").show();
            $("#espera").hide();
            $('#table-reembolso').DataTable({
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
                buttons: [{extend: 'excel', title: 'Reembolsos'},
                          {extend: 'pdf', title: 'Reembolsos Paymentez'},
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

    function showModal(id_pago){
        $("#espera").show();
        $.get('../api/v1/reembolso/' + id_pago, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#id_transaccion").val(returnedData["reembolso"]["id_transaccion"]);
            }
        }).done(function(){
            $("#espera").hide();
            $("#table-reembolso").show();
            $("#addReembolso").modal('toggle');
            $("#id_pago").val(id_pago);
        })
    }

    /* function inforecord(table, id) {
    swal({
        title: "Audi",
        text: "El registro se va a remover de la bandeja de entrada. ¿Está seguro que desea continuar?",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#f5921e",
        confirmButtonText: "Sí",
        cancelButtonText: 'No',
        closeOnConfirm: false
    }, function () {
        $.post('../api/v1/' + table + '/delete/', {
            id_cotizacion: id
        }, function (returnedData) {
            if (returnedData["error"] == false){
				SweetAlert("url_success", returnedData["msg"]);
				location.reload();
			}
            else{
				SweetAlert("url_success", returnedData["msg"]);
				location.reload();
			}
        });
    });
} */

function reembolso() {
    let id_pago = $("#id_pago").val();
	let id_transaccion = $("#id_transaccion").val();
	$.ajax({
		url: '../api/v1/refund.php',
		dataType: "json",
		cache: false,
		beforeSend: function () {
			//var spinnerDiv = document.getElementById("spinnerCarga");
			//spinnerDiv.style.display = "block";
		},
		complete: function () {
			//var spinnerDiv = document.getElementById("spinnerCarga");
			//spinnerDiv.style.display = "none";
		},
		data: {
			'TRANSACTION_ID': id_transaccion
		},
		type: 'POST',
		success: function (php_response) {	
			console.log(php_response);
            if(php_response["status"] == "success"){
                /* SweetAlert("url_success", "Su solicitud se ha procesado con éxito", "reembolso.php"); */
                $.post('../api/v1/pago/reembolso/', {
                    id_pago: id_pago,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "reembolso.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                    }
                });
            }
		},
		error: function () {
			mssg("error en la comunicación con el servidor");
		}
	});
}
    
</script>

<?php
include_once('includes/footer.php');
?>