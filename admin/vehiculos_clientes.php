<?php
$menu = "vehiculos";
include_once('includes/header.php');
?>

<div class="row border-bottom white-bg page-heading">
  <div class="col-lg-12">
    <h2>Vehiculos</h2>
    <ol class="breadcrumb">
      <li class="breadcrumb-item active">Vehiculos</li>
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
              <h5>Asignar Vehiculos</h5>
              <div class="ibox-tools">
                <a class="collapse-link" href="">
                  <i class="fa fa-chevron-up"></i>
                </a>
              </div>
            </div>
            <div class="ibox-content">
              <div>
                <button style="background-color: #c36d15" class="btn btn-block btn-primary" onclick="showAddModal()">
                  Asignar Vehiculos
                </button>
              </div>
              <br />
              <div class="table-responsive">
                <table class="table table-striped table-bordered table-hover" id="table-vehiculos1">
                  <thead>
                    <tr>
                      <th>Código Armorcar</th>
                      <th>Fecha de entrega</th>
                      <th>Garantía (meses)</th>
                      <th>Placa del Vehiculo</th>
                      <th>Chasis</th>
                      <th>Marca</th>
                      <th>Modelo</th>
                      <th>Año</th>
                      <th>Color</th>
                      <th>Nivel de blindaje</th>
                      <th>Tonalidad de Lamina</th>
                      <th>Acciones</th>
                    </tr>
                  </thead>
                  <tbody id="body-vehiculos1"></tbody>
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

<div class="modal inmodal" id="addVehiculo" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content animated fadeIn">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">
          <span aria-hidden="true">&times;</span><span class="sr-only">Close</span>
        </button>
        <h4 class="modal-title">Agregar Vehiculos</h4>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label style="font-weight: bolder">Usuario*</label>
          <select id="id_cliente" class="select2_demo_1 form-control">
            <option value="0">Seleccione un Usuario</option>
          </select>
        </div>
        <div class="form-group">
          <label style="color: #707275">Código Armorcar:*</label>
          <input class="form-control" type="text" id="codigo_armorcar" autocomplete="off" />
        </div>
        <div class="form-group">
          <label style="color: #707275">Fecha de entrega:</label>
          <input class="form-control" type="date" id="fecha_entregado" autocomplete="off" />
        </div>
        <div class="form-group">
          <label style="color: #707275">Garantía:*</label>
          <input class="form-control" type="text" id="garantia" autocomplete="off" />
        </div>
        <div class="form-group">
          <label style="color: #707275">Placa del Vehiculo:*</label>
          <input class="form-control" type="text" id="placa" autocomplete="off" />
        </div>
        <div class="form-group">
          <label style="color: #707275">Chasis del Vehiculo:*</label>
          <input class="form-control" type="text" id="chasis" autocomplete="off" />
        </div>

        <div class="form-group">
          <label style="color: #707275">Marca Vehículo:*</label>
          <select id="marca_vehiculo" class="select2_demo_1 form-control">
            <option value="0">Seleccione una marca</option>
          </select>
          <!--  <input class="form-control" type="text" id="tipo" autocomplete="off"> -->
        </div>

        <div class="form-group">
          <label style="color: #707275">Modelo Vehículo:*</label>
          <select id="modelo_vehiculo" class="select2_demo_1 form-control">
            <option value="0">Seleccione un modelo</option>
          </select>
          <!--  <input class="form-control" type="text" id="tipo" autocomplete="off"> -->
        </div>

        <div class="form-group">
          <label style="color: #707275">Cliente:</label>
          <select id="companias_vehiculo" class="select2_demo_1 form-control">
            <option value="0">Sin compañía</option>
          </select>
          <!--  <input class="form-control" type="text" id="tipo" autocomplete="off"> -->
        </div>
        <div class="form-group">
          <label style="color: #707275">Año del Vehiculo:*</label>
          <input class="form-control" type="number" id="anio" autocomplete="off" />
        </div>
        <div class="form-group">
          <label style="color: #707275">Color del Vehiculo:*</label>
          <input class="form-control" type="text" id="color" autocomplete="off" />
        </div>
        <div class="form-group">
          <label style="color: #707275">Nivel de Blindaje:*</label>
          <select id="nivel_blindaje" class="select2_demo_1 form-control">
            <option value="0">Seleccione un nivel de blindaje</option>
          </select>
          <!--  <input class="form-control" type="text" id="tipo" autocomplete="off"> -->
        </div>
        <div class="form-group">
          <label style="color: #707275">Tonalidad de Lamina:*</label>
          <input class="form-control" type="text" id="tonalidad" autocomplete="off" />
        </div>

        <div class="form-group">
          <label style="color: #707275">Imagen:</label>
          <div class="input-group">
            <div class="custom-file">
              <input id="uploadimage" type="file" name="uploadedfile" class="custom-file-input"
                accept="image/png, image/gif, image/jpeg, image/jpg">
              <label class="custom-file-label">Escoger archivo</label>
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-white" data-dismiss="modal">
          Cerrar
        </button>
        <button type="button" id="btnGuardar" onclick="guardarVehiculo()" class="btn btn-primary">
          Guardar
        </button>
      </div>
    </div>
  </div>
</div>

<div class="modal inmodal" id="editConductores" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content animated fadeIn">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">
          <span aria-hidden="true">&times;</span><span class="sr-only">Close</span>
        </button>
        <h4 class="modal-title">Editar Vehículo</h4>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <input type="hidden" id="id_vehiculo">
          <input type="hidden" id="foto_vehiculo_e">
          <label style="font-weight: bolder">Usuario*</label>
          <select id="id_cliente_e" class="select2_demo_1 form-control">
            <option value="0">Seleccione un cliente</option>
          </select>
        </div>
        <div class="form-group">
          <label style="color: #707275">Código Armorcar:*</label>
          <input class="form-control" type="text" id="codigo_armorcar_e" autocomplete="off" disabled />
        </div>
        <div class="form-group">
          <label style="color: #707275">Fecha de entrega:</label>
          <input class="form-control" type="date" id="fecha_entregado_e" autocomplete="off" />
        </div>
        <div class="form-group">
          <label style="color: #707275">Garantía:*</label>
          <input class="form-control" type="text" id="garantia_e" autocomplete="off" />
        </div>
        <div class="form-group">
          <label style="color: #707275">Placa del Vehiculo:*</label>
          <input class="form-control" type="text" id="placa_e" autocomplete="off" disabled />
        </div>
        <div class="form-group">
          <label style="color: #707275">Chasis del Vehiculo:*</label>
          <input class="form-control" type="text" id="chasis_e" autocomplete="off" />
        </div>

        <div class="form-group">
          <label style="color: #707275">Marca Vehículo:*</label>
          <select id="marca_vehiculo_e" class="select2_demo_1 form-control">
            <option value="0">Seleccione una marca</option>
          </select>
          <!--  <input class="form-control" type="text" id="tipo" autocomplete="off"> -->
        </div>

        <div class="form-group">
          <label style="color: #707275">Modelo Vehículo:*</label>
          <select id="modelo_vehiculo_e" class="select2_demo_1 form-control">
            <option value="0">Seleccione un modelo</option>
          </select>
          <!--  <input class="form-control" type="text" id="tipo" autocomplete="off"> -->
        </div>

        <div class="form-group">
          <label style="color: #707275">Cliente:</label>
          <select id="companias_vehiculo_e" class="select2_demo_1 form-control">
            <option value="0">Sin compañía</option>
          </select>
          <!--  <input class="form-control" type="text" id="tipo" autocomplete="off"> -->
        </div>
        <div class="form-group">
          <label style="color: #707275">Año del Vehiculo:*</label>
          <input class="form-control" type="number" id="anio_e" autocomplete="off" />
        </div>
        <div class="form-group">
          <label style="color: #707275">Color del Vehiculo:*</label>
          <input class="form-control" type="text" id="color_e" autocomplete="off" />
        </div>
        <div class="form-group">
          <label style="color: #707275">Nivel de Blindaje:*</label>
          <select id="nivel_blindaje_e" class="select2_demo_1 form-control">
            <option value="0">Seleccione un nivel de blindaje</option>
          </select>
          <!--  <input class="form-control" type="text" id="tipo" autocomplete="off"> -->
        </div>
        <div class="form-group">
          <label style="color: #707275">Tonalidad de Lamina:*</label>
          <input class="form-control" type="text" id="tonalidad_e" autocomplete="off" />
        </div>

        <div class="form-group">
          <label style="color: #707275">Imagen:</label>
          <div class="input-group">
            <div class="custom-file">
              <input id="uploadimage_e" type="file" name="uploadedfile_e" class="custom-file-input"
                accept="image/png, image/gif, image/jpeg, image/jpg">
              <label class="custom-file-label">Escoger archivo</label>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-white" data-dismiss="modal">
          Cerrar
        </button>
        <button type="button" id="btnEditar" onclick="editVehiculo()" class="btn btn-primary">
          Modificar
        </button>
      </div>
    </div>
  </div>
</div>

<script>
  var marcasVehiculos = [];
  var companiasVehiculos = [];
  var blindajesVehiculos = [];
  var clientesVehiculos = [];


  $(document).ready(function () {


    function cargaMarcas() {
      $.get("../api/v1/marca_vehiculo/all/", {}, function (returnedData) {
        if (returnedData["error"] == false) {
          marcasVehiculos = returnedData["marcas"];
          returnedData["marcas"].forEach(function (marca) {
            $("#marca_vehiculo").append(
              "<option value='" +
              marca["id"] +
              "'>" +
              marca["descripcion"] +
              "</option>"
            );
          });
        }
        $("#marca_vehiculo").children().first().remove();
        CargaModelo();
      });
    }
    cargaMarcas();
    $("#espera").hide();
    $("#table_admins").hide();

    $("#marca_vehiculo").on("change", function () {
      CargaModelo();
    });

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
    $.get("../api/v1/blindaje/all/", {}, function (returnedData) {
      if (returnedData["error"] == false) {
        blindajesVehiculos = returnedData["niveles_blindaje"];
        returnedData["niveles_blindaje"].forEach(function (blindaje) {
          $("#nivel_blindaje").append(
            "<option value='" +
            blindaje["id_blindaje"] +
            "'>" +
            blindaje["tipo_blindaje"] +
            "</option>"
          );
        });
      }
    });



    $.get("../api/v1/companias/all/", {}, function (returnedData) {
      if (returnedData["error"] == false) {
        companiasVehiculos = returnedData["companias"];
        returnedData["companias"].forEach(function (compania) {
          $("#companias_vehiculo").append(
            "<option value='" +
            compania["id_compania"] +
            "'>" +
            compania["nombre"] + ": " + compania["ruc"] +
            "</option>"
          );
        });
      }
    });

    function CargaModelo() {

      $("#modelo_vehiculo").children().remove();
      $.get(
        "../api/v1/modelo_vehiculo/",
        { marca: $("#marca_vehiculo option:selected").val() },
        function (returnedData) {
          if (returnedData["error"] == false) {
            if (returnedData["modelos"].length > 0) {
              returnedData["modelos"].forEach(function (modelo) {
                $("#modelo_vehiculo").append(
                  "<option value='" +
                  modelo["id"] +
                  "'>" +
                  modelo["descripcion"] +
                  "</option>"
                );
              });
            } else {
              $("#modelo_vehiculo").append(
                "<option value='0'>No hay modelos para esta marca</option>"
              );
            }
          }
        }
      );
    }

    $.get("../api/v1/vehiculos/all/", {}, function (returnedData) {
      if (returnedData["error"] == false) {
        returnedData["vehiculos"].forEach(function (vehiculo) {
          $("#body-vehiculos1").append(
            "<tr><td>" +
            vehiculo["codigo_armorcar"] +
            "</td>" +
            "<td>" +
            vehiculo["fecha_entrega"] +
            "</td>" +
            "<td>" +
            vehiculo["garantia"] +
            "</td>" +
            "<td>" +
            vehiculo["placa"] +
            "</td>" +
            "<td>" +
            vehiculo["chasis"] +
            "</td>" +
            "<td>" +
            vehiculo["marca"]["descripcion"] +
            "</td>" +
            "<td>" +
            vehiculo["modelo"]["descripcion"] +
            "</td>" +
            "<td>" +
            vehiculo["anio"] +
            "</td>" +
            "<td>" +
            vehiculo["color"] +
            "</td>" +
            "<td>" +
            vehiculo["nivel_blindaje"]["descripcion"] +
            "</td>" +
            "<td>" +
            vehiculo["tonalidad"] +
            "</td>" +
            "<td><button onclick='showEditModal(" +
            vehiculo["id_vehiculo"] +
            ")' class='btn btn-info btn-circle btn-md' type='button'><i class='fa fa-pencil'></i></button></a>" +
            " <button title='Borrar' onclick='deleterecord(\"vehiculo\"," +
            vehiculo["id_vehiculo"] +
            ")' class='btn btn-primary btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" +
            "</td></tr>"
          );
        });
      }
    }).done(function () {
      $("#table_admins").show();
      $("#espera").hide();
      $("#table-vehiculos1").DataTable({
        language: {
          lengthMenu: "Mostrando _MENU_ resultados",
          zeroRecords: "No hay resultados para mostrar",
          info: "Mostrando pagina _PAGE_ de _PAGES_",
          infoEmpty: "No hay resultados",
          infoFiltered: "(filtrado de _MAX_ resultados totales)",
          search: "Buscar",
        },
        pageLength: 25,
        responsive: true,
        dom: '<"html5buttons"B>lTfgitp',
        buttons: [
          { extend: "excel", title: "Vehículos" },
          { extend: "pdf", title: "Vehículos" },
          {
            extend: "print",
            customize: function (win) {
              $(win.document.body).addClass("white-bg");
              $(win.document.body).css("font-size", "10px");
              $(win.document.body)
                .find("table")
                .addClass("compact")
                .css("font-size", "inherit");
            },
          },
        ],
      });
    });

  });

  function showAddModal() {
    $("#addVehiculo").modal("toggle");
  }

  function CargaModelo(id_marca, id_modelo) {
    $.get(
      "../api/v1/modelo_vehiculo/",
      { marca: id_marca },
      function (returnedData) {
        if (returnedData["error"] == false) {
          if (returnedData["modelos"].length > 0) {
            returnedData["modelos"].forEach(function (modelo) {
              $("#modelo_vehiculo_e").append(
                "<option value='" +
                modelo["id"] +
                "'>" +
                modelo["descripcion"] +
                "</option>"
              );
            });
            console.log(id_modelo);
            console.log($("#modelo_vehiculo_e"));
            $("#modelo_vehiculo_e").val(id_modelo);
          } else {
            $("#modelo_vehiculo").append(
              "<option value='0'>No hay modelos para esta marca</option>"
            );
          }
        }
      }
    );
  }

  function showEditModal(id_vehiculo) {
    //cargaMarcas();
    $("#espera").show();
    $("#table_admins").hide();
    $.get("../api/v1/vehiculos/" + id_vehiculo, {}, function (returnedData) {

      console.log(returnedData["vehiculo"]);
      if (returnedData["error"] == false) {
        marcasVehiculos.forEach(function (marca) { $("#marca_vehiculo_e").append("<option value='" + marca["id"] + "'>" + marca["descripcion"] + "</option>"); });
        blindajesVehiculos.forEach(function (blindaje) { $("#nivel_blindaje_e").append("<option value='" + blindaje["id_blindaje"] + "'>" + blindaje["tipo_blindaje"] + "</option>"); });
        companiasVehiculos.forEach(function (compania) { $("#companias_vehiculo_e").append("<option value='" + compania["id_compania"] + "'>" + compania["nombre"] + ": " + compania["ruc"] + "</option>"); });
        clientesVehiculos.forEach(function (clientes) { $("#id_cliente_e").append("<option value='" + clientes["id_cliente"] + "'>" + clientes["nombre"] + "</option>"); });
        CargaModelo(returnedData["vehiculo"]["marca"]["id"], returnedData["vehiculo"]["modelo"]["id"]);
        $("#id_cliente_e").val(returnedData["vehiculo"]["cliente"]["id_cliente"]);
        $("#codigo_armorcar_e").val(returnedData["vehiculo"]["codigo_armorcar"]);
        $("#fecha_entregado_e").val(returnedData["vehiculo"]["fecha_entrega"]);
        $("#garantia_e").val(returnedData["vehiculo"]["garantia"]);
        $("#placa_e").val(returnedData["vehiculo"]["placa"]);
        $("#chasis_e").val(returnedData["vehiculo"]["chasis"]);
        $("#marca_vehiculo_e").val(returnedData["vehiculo"]["marca"]["id"]);
        $("#anio_e").val(returnedData["vehiculo"]["anio"]);
        $("#color_e").val(returnedData["vehiculo"]["color"]);
        $("#nivel_blindaje_e").val(returnedData["vehiculo"]["nivel_blindaje"]["id"]);
        $("#tonalidad_e").val(returnedData["vehiculo"]["tonalidad"]);
        $("#foto_vehiculo_e").val(returnedData["vehiculo"]["foto"]);
        $("#companias_vehiculo_e").val(returnedData["vehiculo"]["compania"]["id_compania"]);
      }
    }).done(function () {
      $("#espera").hide();
      $("#table_admins").show();
      $("#editConductores").modal("toggle");
      $("#id_vehiculo").val(id_vehiculo);
    });
  }

  function guardarVehiculo() {

    var file = $("#uploadimage").get(0).files[0];
    let cliente = $("#id_cliente").val();
    let codigo_armorcar = $("#codigo_armorcar").val();
    let fecha_entregado = $("#fecha_entregado").val();
    let garantia = $("#garantia").val();
    let placa = $("#placa").val();
    let chasis = $("#chasis").val();
    let marca_vehiculo = $("#marca_vehiculo").val();
    let compania_vehiculo = $("#companias_vehiculo").val();
    let modelo_vehiculo = $("#modelo_vehiculo").val();
    let anio = $("#anio").val();
    let color = $("#color").val();
    let tonalidad = $("#tonalidad").val();
    let nivel_blindaje = $("#nivel_blindaje").val();
    $("#btnGuardar").hide();

    let arreglodatos = [
      cliente,
      codigo_armorcar,
      fecha_entregado,
      garantia,
      placa,
      chasis,
      marca_vehiculo,
      modelo_vehiculo,
      compania_vehiculo,
      anio,
      color,
      tonalidad,
      nivel_blindaje,
    ];
    //console.log(arreglodatos);
    if (
      cliente == "" ||
      codigo_armorcar == "" ||
      fecha_entregado == "" ||
      garantia == "" ||
      placa == "" ||
      modelo_vehiculo == "" ||
      anio == "" ||
      color == "" ||
      tonalidad == "" ||
      nivel_blindaje == ""
    ) {
      SweetAlert("error", "Por favor llene todos los campos");
      $("#btnGuardar").show();
    } else {


      var formData = new FormData();
      formData.append('uploadedfile', file);



      $.ajax({
        type: 'POST',
        data: formData,
        url: '../api/upload/images/admin/new_upload_file_vehiculo.php',
        cache: false,
        contentType: false,
        processData: false,
        success: function (returnedImagen) {

          if (returnedImagen["response"] == "success") {


            $.post(
              "../api/v1/vehiculos1/create/",
              {
                cliente: cliente,
                imagen_vehiculo: returnedImagen["data"]['image'],
                codigo_armorcar: codigo_armorcar,
                fecha_entregado: fecha_entregado,
                garantia: garantia,
                placa: placa,
                chasis: chasis,
                marca_vehiculo: marca_vehiculo,
                compania_vehiculo: compania_vehiculo,
                modelo_vehiculo: modelo_vehiculo,
                anio: anio,
                color: color,
                tonalidad: tonalidad,
                nivel_blindaje: nivel_blindaje,
              },
              function (returnedData) {
                if (returnedData["error"] == false) {
                  SweetAlert(
                    "url_success",
                    returnedData["msg"],
                    "vehiculos_clientes.php"
                  );
                } else {
                  SweetAlert("error", returnedData["msg"]);
                  $("#btnGuardar").show();
                }
              }
            );



          } else {
            SweetAlert("error", returnedImagen["msg"]);
          }
          //button.disabled = false
        }

      })
    }
  }

  function editVehiculo() {

    var file = $("#uploadimage_e").get(0).files[0];
    let cliente = $("#id_cliente_e").val();
    let codigo_armorcar = $("#codigo_armorcar_e").val();
    let fecha_entregado = $("#fecha_entregado_e").val();
    let garantia = $("#garantia_e").val();
    let placa = $("#placa_e").val();
    let chasis = $("#chasis_e").val();
    let marca_vehiculo = $("#marca_vehiculo_e").val();
    let compania_vehiculo = $("#companias_vehiculo_e").val();
    let modelo_vehiculo = $("#modelo_vehiculo_e").val();
    let anio = $("#anio_e").val();
    let color = $("#color_e").val();
    let tonalidad = $("#tonalidad_e").val();
    let nivel_blindaje = $("#nivel_blindaje_e").val();
    $("#btnEditar").hide();




    if (
      cliente == "" ||
      codigo_armorcar == "" ||
      fecha_entregado == "" ||
      garantia == "" ||
      placa == "" ||
      modelo_vehiculo == "" ||
      anio == "" ||
      color == "" ||
      tonalidad == "" ||
      nivel_blindaje == ""
    ) {
      SweetAlert("error", "Por favor llene todos los campos");
      $("#btnEditar").show();
    } else {

      if (file) {
        console.log("Upload");
        var formData = new FormData();
        formData.append('uploadedfile', file);
        $.ajax({
          type: 'POST',
          data: formData,
          url: '../api/upload/images/admin/new_upload_file_vehiculo.php',
          cache: false,
          contentType: false,
          processData: false,
          success: function (returnedImagen) {
            console.log(returnedImagen);

            if (returnedImagen["response"] == "success") {

              let arreglodatos = [
                cliente,
                codigo_armorcar,
                fecha_entregado,
                garantia,
                placa,
                chasis,
                marca_vehiculo,
                modelo_vehiculo,
                compania_vehiculo,
                anio,
                color,
                tonalidad,
                nivel_blindaje,
                "https://armorcar.bonsai.com.ec/api/upload/images/admin/" + returnedImagen["data"]['image'],
                $("#id_vehiculo").val()

              ];
              console.log(arreglodatos);
              $.post(
                "../api/v1/vehiculos1/edit/",
                {
                  cliente: cliente,
                  imagen_vehiculo: "https://armorcar.bonsai.com.ec/api/upload/images/admin/" + returnedImagen["data"]['image'],
                  codigo_armorcar: codigo_armorcar,
                  fecha_entregado: fecha_entregado,
                  garantia: garantia,
                  placa: placa,
                  chasis: chasis,
                  marca_vehiculo: marca_vehiculo,
                  compania_vehiculo: compania_vehiculo,
                  modelo_vehiculo: modelo_vehiculo,
                  anio: anio,
                  color: color,
                  tonalidad: tonalidad,
                  nivel_blindaje: nivel_blindaje,
                  id_vehiculo: $("#id_vehiculo").val()
                },
                function (returnedData) {
                  if (returnedData["error"] == false) {
                    SweetAlert(
                      "url_success",
                      returnedData["msg"],
                      "vehiculos_clientes.php"
                    );
                  } else {
                    SweetAlert("error", returnedData["msg"]);
                    $("#btnEditar").show();
                  }
                }
              );



            } else {
              SweetAlert("error", returnedImagen["msg"]);
            }
            //button.disabled = false
          }

        })
      } else {
        let arreglodatos = [
          cliente,
          codigo_armorcar,
          fecha_entregado,
          garantia,
          placa,
          chasis,
          marca_vehiculo,
          modelo_vehiculo,
          compania_vehiculo,
          anio,
          color,
          tonalidad,
          nivel_blindaje,
          $("#foto_vehiculo_e").val(),
          $("#id_vehiculo").val()

        ];
        console.log(arreglodatos);
        console.log("Error");
        $.post(
          "../api/v1/vehiculos1/edit/",
          {
            cliente: cliente,
            imagen_vehiculo: $("#foto_vehiculo_e").val(),
            codigo_armorcar: codigo_armorcar,
            fecha_entregado: fecha_entregado,
            garantia: garantia,
            placa: placa,
            chasis: chasis,
            marca_vehiculo: marca_vehiculo,
            compania_vehiculo: compania_vehiculo,
            modelo_vehiculo: modelo_vehiculo,
            anio: anio,
            color: color,
            tonalidad: tonalidad,
            nivel_blindaje: nivel_blindaje,
            id_vehiculo: $("#id_vehiculo").val()
          },
          function (returnedData) {
            if (returnedData["error"] == false) {
              SweetAlert(
                "url_success",
                returnedData["msg"],
                "vehiculos_clientes.php"
              );
            } else {
              SweetAlert("error", returnedData["msg"]);
              $("#btnEditar").show();
            }
          }
        );
      }

    }

  }
</script>

<?php
include_once('includes/footer.php');
?>