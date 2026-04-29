<?php
$menu = "clientes";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Clientes</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Clientes</li>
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
                            <h5>Administrar Clientes</h5>
                            <div class="ibox-tools">
                                <a class="collapse-link" href="">
                                    <i class="fa fa-chevron-up"></i>
                                </a>
                            </div>
                        </div>
                        <div class="ibox-content">
                            <div>
                                <button style="background-color: #C36D15;" class="btn btn-block btn-primary" onclick="showAddModal()">Agregar Clientes</button>
                            </div>
                            <br>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover" id="table-companias">
                                    <thead>
                                        <tr>
                                            <th>Nombre</th>
                                            <th>Ruc o Cédula</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="body-companias">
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

<div class="modal inmodal" id="addCompania" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Agregar Clientes</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label style="color: #707275">Nombre:*</label>
                    <input class="form-control" type="text" id="nombre" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Ruc o cédula:*</label>
                    <input class="form-control" type="text" id="ruc" autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnGuardar" onclick="guardarCompania()" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal inmodal" id="editCompania" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content animated fadeIn">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">Modificar Clientes</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="id_compania" hidden>
                    <label style="color: #707275">Nombre:</label>
                    <input class="form-control" type="email" id="nombre_edit" autocomplete="off">
                </div>
                <div class="form-group">
                    <label style="color: #707275">Ruc o cédula:*</label>
                    <input class="form-control" type="text" id="ruc_edit" autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Cerrar</button>
                <button type="button" id="btnEditar" onclick="editarCompania()" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function (){
        
        $("#table-companias").hide();
        
        $.get('../api/v1/companias/all/', {}, function(returnedData){
            if(returnedData["error"] == false){
                returnedData["companias"].forEach(function(compania){
                    $("#body-companias").append("<tr><td>" + compania["nombre"] + "</td>"
                    + "<td>" + compania["ruc"] + "</td>"
                    + "<td><button onclick='showEditModal(" + compania["id_compania"] + ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" + " <button title='Borrar' onclick='deleterecord(\"compania\"," + compania["id_compania"] + ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td></tr>");
                });
            }
        }).done(function(){
            $("#table-companias").show();
            $("#espera").hide();
            $('#table-companias').DataTable({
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
                buttons: [{extend: 'excel', title: 'Companias del Sistema'},
                          {extend: 'pdf', title: 'Companias del Sistema'},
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
        $("#addCompania").modal('toggle');
    }
    
    function guardarCompania(){
        let nombre = $("#nombre").val();
        let ruc = $("#ruc").val();
        
        if(nombre == "" || ruc == ""){
            SweetAlert("error", "Por favor, llene todos los campos");
        }else{
                $("#btnGuardar").hide();
                $.post('../api/v1/compania/create/', {
                    nombre: nombre,
                    ruc: ruc,
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "companias.php");
                    }else{
                        SweetAlert("error", returnedData["msg"]);
                        $("#btnGuardar").show();
                    }
                });
            }
        }
    
    
    function showEditModal(id_compania){
        $("#espera").show();
        $("#table-companias").hide();
        $.get('../api/v1/companias/' + id_compania, {}, function(returnedData){
            if(returnedData["error"] == false){
                $("#nombre_edit").val(returnedData["companias"]["nombre"]);
                $("#ruc_edit").val(returnedData["companias"]["ruc"]);
            }
        }).done(function(){
            $("#espera").hide();
            $("#table-companias").show();
            $("#editCompania").modal('toggle');
            $("#id_compania").val(id_compania);
        })
    }
    
    function editarCompania(){
        let id_compania = $("#id_compania").val();
        let nombre = $("#nombre_edit").val();
        let ruc = $("#ruc_edit").val();

        
        if(nombre == "" || ruc == ""){
            SweetAlert("error", "Por favor, llene todos los campos");
        }else{
                $("#btnEditar").hide();
                $.post('../api/v1/companias/edit/', {
                    id_compania: id_compania,
                    nombre: nombre,
                    ruc: ruc
                }, function(returnedData){
                    if(returnedData["error"] == false){
                        SweetAlert("url_success", returnedData["msg"], "companias.php");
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