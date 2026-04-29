<?php
$menu = "feriados";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Feriados</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Feriados</li>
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
                            <h5>Feriados en el sistema</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button style="background-color: #C36D15;" class="btn btn-block btn-primary" onclick="showAddModal()">Agregar Feriado</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-feriados">
                                    <thead>
                                        <tr>
                                            <th>Descripción</th>
                                            <th>Fecha</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-feriados">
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

<div class="modal inmodal" id="addModal" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Feriado</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Descripcion:</label>
                    <input class="form-control" type="text" id="desc" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Fecha:</label>
                    <input class="form-control" type="date" id="holiday-date" autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardar" onclick="createHoliday()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editModal" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span><span class="sr-only">Close</span>
                </button>
                <h4 class="modal-title">Editar Feriado</h4>
            </div>
            <div class="modal-body">
                <input id="id-holiday" type="text" hidden>
                <div class="form-group">
                    <label style="color: #707275">Descripción:</label>
                    <input class="form-control" type="text" id="desc-edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Fecha:</label>
                    <input class="form-control" type="text" id="holiday-edit" autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditar" onclick="editHoliday()" class="btn btn-primary">Modificar</button>
            </div>
        </div>
    </div>
</div>

<script> 
    document.addEventListener('DOMContentLoaded', function(){
        $("#espera").hide();
        $("#table_admins").hide();

        $.get('../api/v1/feriados/all/').done(function(returnedData){
            if(returnedData["error"] == false){
                returnedData["data"].forEach(function(data){
                    $("#body-feriados").append(
                        `
                        <tr>
                            <td>${data["description"]}</td>
                            <td>${data["date"]}</td>
                            <td>
                                <button onclick="showEditModal(${data["id_holiday"]})" class="btn btn-info btn-circle btn-md">
                                    <i class='fa fa-pencil'></i>
                                </button>
                                <button title="Borrar" onclick="deleteHoliday(${data["id_holiday"]})" class="btn btn-primary btn-circle btn-md">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        `
                    );
                });
            }
            $("#table_admins").show();
            $("#espera").hide();
            $('#table-feriados').DataTable({
                "language": {
                    "lengthMenu": "Mostrando _MENU_ resultados",
                    "zeroRecords": "No hay resultados para mostrar",
                    "infoEmpty": "No hay resultados",
                    "infoFiltered": "(filtrado de _MAX_ resultados totales)",
                    "search": "Buscar",
                },
                order: [[1, 'asc']],
                pageLength: 25,
                responsive: true,
                dom: '<"html5buttons"B>lTfgitp',
                buttons: [
                    {extend: 'excel', title: 'Feriados'},
                    {extend: 'pdf', title: 'Feriados'},
                    {extend: 'print',
                        customize: function (win){
                            $(win.document.body).addClass('white-bg');
                            $(win.document.body).css('font-size', '10px');
                            $(win.document.body).find('table').addClass('compact').css('font-size', 'inherit');
                        }
                    }
                ]
            });
        });
    })

    function showAddModal(){
        $("#addModal").modal('toggle');
    }

    function createHoliday(){
        let date = document.getElementById('holiday-date').value
        let desc = document.getElementById('desc').value

        if(date == ""){
            SweetAlert("error", "Ingrese una fecha");
        } else {
            $.post('../api/v1/feriados/create/',{
                date: date,
                description: desc
            }).done(data => {
                if(data["error"] == false){
                    SweetAlert("url_success", data["msg"], "feriados.php");
                } else {
                    SweetAlert("error", data["msg"]);
                }
            })  
        }
    }
    
    function showEditModal(idHoliday){
        $("#editModal").modal('show');
        $.get('../api/v1/feriados/' + idHoliday).done(function(returnedData){
            console.log(returnedData["data"]["date"]);
            if(returnedData["error"] == false){
                $("#desc-edit").val(returnedData["data"]["description"]);
                $("#holiday-edit").val(returnedData["data"]["date"]);
                $("#id-holiday").val(returnedData["data"]["id_holiday"])
            }
        })
    }

    function editHoliday(){
        let date = document.getElementById('holiday-edit').value
        let desc = document.getElementById('desc-edit').value
        let id = document.getElementById('id-holiday').value

        if(date == "" && id != ""){
            SweetAlert("error", "Ingrese una fecha");
        } else {
            $.post('../api/v1/feriados/edit/',{
                id_holiday: id,
                date: date,
                description: desc
            }).done(data => {
                if(data["error"] == false){
                    SweetAlert("url_success", data["msg"], "feriados.php");
                } else {
                    SweetAlert("error", data["msg"]);
                }
            })  
        }
    }

    function deleteHoliday(idHoliday){
        swal({
            title: "MG",
            text: "El registro se va a eliminar para siempre. ¿Está seguro que desea continuar?",
            type: "warning",
            showCancelButton: true,
            confirmButtonColor: "#f5921e",
            confirmButtonText: "Sí",
            cancelButtonText: 'No',
            closeOnConfirm: false
        }, function () {
            $.get('../api/v1/feriados/delete/' + idHoliday).done(function(returnedData){
                if (returnedData["error"] == false){
                    SweetAlert("url_success", returnedData["msg"], "feriados.php");
                } else{
                    SweetAlert("error", returnedData["msg"]);
                }
            })
        });
        
    }

</script>

<?php
include_once('includes/footer.php');
?>