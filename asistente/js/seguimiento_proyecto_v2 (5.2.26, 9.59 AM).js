var id_proyecto = document.getElementById("id_proyecto")?.value;
var id_principal = document.getElementById("id_principal")?.value;
var rol_principal = document.getElementById("rol_principal")?.value;
let hitos = [];
let tareas = [];
let survey = [];
let installer = [];
let filesSurvey = [];
let resultRoles = ['1', '2'];
var contI;
var numero;
var hoyes = new Date();
var hora = hoyes.getHours() + ':' + hoyes.getMinutes();
var correo_lead;
var user_lead;
var lead_id;
var id_inspeccion;
var tip;
var id_correo = "jacarrasco@bonsai.com";
var id_lead = "4";
var map;
let marker;
let totalPorcentaje = 0;
let numero_tarea = 0;

(function ($) {
    $.post('../api/example/transteiner/getHitosByProject', { id_proyecto: id_proyecto }, function (returnedData) {
        var returned = JSON.parse(returnedData)
        if (returned["error"] == false) {
            // $("#cuadroList").text("")
            // $("#progressList").text("")
            // $("#progressList").append(`<div role="progressbar2" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100" style="--value:${parseFloat(returned.proyecto[0]["porcentaje"]).toFixed()}; height: 140px; width: 140px"></div>`)

            let totalPendiente = 0
            let totalRealizado = 0

            returned.data.forEach(function (num_tarea) {
                numero_tarea += parseInt(num_tarea.num_tarea)
            })

            totalPorcentaje = 100 / parseFloat(numero_tarea)
        }
    })
    cargarPorcentaje()
    cargarInicio();
    //initMap("-2.1737412433883856", "-79.85292774578582", "-2.1747490279024126", "-79.85470873252986");
}(jQuery))


function cargarPorcentaje() {
    $.post('../api/example/transteiner/getHitosByProject', { id_proyecto: id_proyecto }, function (returnedData) {
        var returned = JSON.parse(returnedData)
        if (returned["error"] == false) {
            $("#tareasPendientes").text("")
            $("#TareasCompletadas").text("")
            // $("#cuadroList").text("")
            // $("#progressList").text("")
            // $("#progressList").append(`<div role="progressbar2" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100" style="--value:${parseFloat(returned.proyecto[0]["porcentaje"]).toFixed()}; height: 140px; width: 140px"></div>`)

            let totalPendiente = 0
            let totalRealizado = 0

            returned.tareas.forEach(function (tarea) {
                if (tarea.estado == "A") {
                    totalPendiente += 1
                } else if (tarea.estado == "C") {
                    totalRealizado += 1
                }
            })

            $("#tareasPendientes").append(totalPendiente)
            $("#TareasCompletadas").append(totalRealizado)
        }
    })
}
function cargarInicio() {
    cargarPorcentaje()
    var stepItem = 'text-success';
    $.post('../api/example/transteiner/getHitosByProject', { id_proyecto: id_proyecto }, function (returnedData) {
        var returned = JSON.parse(returnedData)
        if (returned["error"] == false) {
            $("#cuadroList").text("")
            $("#progressList").text("")
            $("#progressList").append(`<div role="progressbar2" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100" style="--value:${parseFloat(returned.proyecto[0]["porcentaje"]).toFixed()}; height: 140px; width: 140px"></div>`)
            // returned.data.forEach(function (num_tarea) {
            //     numero_tarea += parseInt(num_tarea.num_tarea)
            // })

            // totalPorcentaje = 100 / parseFloat(numero_tarea)


            if (returned["proyecto"][0]["projectManager"] != "") {
                $.post('../api/example/transteiner/geTUserByIdSales', {
                    id_usuario: returned["proyecto"][0]["projectManager"]
                }, function (returnedD) {
                    proyec = JSON.parse(returnedD);
                    if (proyec["error"] == false) {
                        $("#btnUpdateManager").hide();
                        $("#proInf").remove();
                        $("#proInf2").remove();
                        $("#projectManagerInfo").append(`
                            <p id="proInf"><i class="ri-user-line text-info"></i> ${proyec['data'][0]["nombres"]} ${proyec['data'][0]["apellidos"]}</p>
                            <p id="proInf2"><i class="uil uil-at text-info"></i> ${proyec['data'][0]["correo"]}</p>
                        `);
                    }
                });
            }
            // listarMensajes(id_proyecto);
            //LLAMAR EL TIPO DE PROYECTO QUE ES: RUTA O DESPACHO
            if (returned["guias"][0]["tipo_guia"] != "1") {

                $("#cuadroList").append(`
                
                <ul class="nav nav-tabs nav-bordered" role="tablist" style="width:100%">
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#completed" data-bs-toggle="tab" aria-expanded="false" class="nav-link py-3 active" aria-selected="true" role="tab" tabindex="-1" id="completed-tab">
                        Tarea completada
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#toDo" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-3 " aria-selected="false" role="tab" id="toDo-tab">
                        Tarea por completar
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#files" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-3" aria-selected="false" role="tab">
                        Archivos
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#info" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-3" aria-selected="false" role="tab">
                        Información
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#notes" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-3" aria-selected="false" role="tab">
                        Notas
                    </a>
                </li>
            </ul>

                `)

            } else {

                $("#cuadroList").append(`
                
                <ul class="nav nav-tabs nav-bordered" role="tablist" style="width:100%">
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#completed" data-bs-toggle="tab" aria-expanded="false" class="nav-link py-3 active" aria-selected="true" role="tab" tabindex="-1">
                        Tarea completada
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#toDo" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-3 " aria-selected="false" role="tab">
                        Tarea por completar
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#files" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-3" aria-selected="false" role="tab">
                        Archivos
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#info" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-3" aria-selected="false" role="tab">
                        Información
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#notes" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-3" aria-selected="false" role="tab">
                        Notas
                    </a>
                </li>
            </ul>

                `)

            }

            //estado del proyecto
            if (returned["proyecto"][0]["estado"] == "A") {
                $("#estadoC").text("");
                $("#estadoC").append(`<div class="badge bg-secondary text-light p-1">En proceso</div>`);

            } else if (returned["proyecto"][0]["estado"] == "C") {
                $("#estadoC").text("");
                $("#estadoC").append(`<div class="badge bg-success p-1">Finalizado</div>`);
            }
            $("#status-select").val(returned["proyecto"][0]["estado"]);



            $("#items").text("");
            $("#taskCompleted").text("");
            $("#taskToDo").text("");
            var bandera = "no";
            var contador = 1;

            installer = returned["installer"];
            filesSurvey = returned["files"];

            returned["data"].forEach(function (data) {
                // if (data["aux"] == "true") {
                //     //verInstaller(data["manager"]);
                // }
                if (data["porcentaje"] == 0 && bandera == "no") {
                    stepItem = "";

                    $("#items").append(`
                    <div onclick="verDetalle(${data["id_hito"]})" class="step-item current" id="item${data["id_hito"]}" ${data["nombre"] === 'Installation Scheduled' ? `onHover="showNotification(${data["id_hito"]})"` : ''}>
                      <a href="#">
                        <span class="text-center">${data["nombre"]}</span>
                      </a>
                    </div>
                  `);
                    bandera = "si";
                    numero = data["id_hito"];
                    verTareas(data["id_hito"]);
                    if (data["aux"] == "true") {
                        $("#taskInfo").text("");
                        $("#taskInfo").append(`
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Fecha Inicio</label>
                          <input type="text" class="form-control" value="${data["fecha_creacion"]}" id="startDate" onblur="update('fecha_creacion', 'startDate', ${data["id_hito"]})">
                      </div>
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Fecha Estimada de Completación</label>
                          <input type="text" class="form-control" value="${data["fecha_estimada"]}" id="stimatedDate" onblur="update('fecha_estimada', 'stimatedDate', ${data["id_hito"]})" min="${data["fecha_creacion"]}">
                      </div>
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Fecha de Completación</label>
                          <input type="text" class="form-control" value="${data["fecha_finalizacion"]}" id="completedDate" onchange="update('fecha_finalizacion', 'completedDate', ${data["id_hito"]})">
                      </div>
                      <!--div class="col-lg-4 mb-3">
                          <a  class="btn btn-primary3" onclick="guardarReminder(${data["id_hito"]})">Guardar recordatorio</a>
                      </!--div-->
                      <hr>
                      <p>La nota se guardará con la fecha estimada.</p>
                      <div class="mb-3>
                          <label for="inputAddress" class="form-label">Installer</label>
                          <select id="usuario_installer" class="form-select">
                          </select>
                      </div>
                      <div class="row mb-3">
                          <div class="col-lg-6">
                              <label for="inputAddress" class="form-label">Hora</label>
                              <div class="clockpicker" data-placement="bottom" data-align="top" data-autoclose="true">
                                  <input id="hora" type="text" class="form-control" value="${hora}">
                              </div>
                          </div>
                          <div class="col-lg-6">
                              <label for="inputPassword4" class="form-label">Color</label>
                          
                              <input type="color" class="form-control" name="color-picker"  id="color-picker">
                              <input type="hidden" class="form-control" id="editColor" placeholder="Color" value="">
                          </div>
                      </div>  
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Nota</label>
                          <textarea class="form-control" id="textarea"> </textarea>
                      </div>
                      <div class="mb-3">
                          <div class="form-check">
                              <input type="checkbox" class="form-check-input" id="checkCalendario" checked>
                              <label class="form-check-label form-label" for="invalidCheck">Mostrar en el calendario general</label>
                          </div>
                      </div>
                      <div class="col-lg-4 mb-3">
                          <a  class="btn btn-primary3" onclick="guardarNote(${data["id_hito"]},'${data["nombre"]}')">Agregar al recordario</a>
                      </div>
                    `);
                    } else {
                        $("#taskInfo").text("");
                        $("#taskInfo").append(`
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Fecha Inicio</label>
                          <input type="text" class="form-control" value="${data["fecha_creacion"]}" id="startDate" onblur="update('fecha_creacion', 'startDate', ${data["id_hito"]})">
                      </div>
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Fecha Estimada de Completación</label>
                          <input type="text" class="form-control" value="${data["fecha_estimada"]}" id="stimatedDate" onblur="update('fecha_estimada', 'stimatedDate', ${data["id_hito"]})" min="${data["fecha_creacion"]}">
                      </div>
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Fecha Completada.</label>
                          <input type="text" class="form-control" value="${data["fecha_finalizacion"]}" id="completedDate" onchange="update('fecha_finalizacion', 'completedDate', ${data["id_hito"]})">
                      </div>
                      <!--div class="col-lg-4 mb-3">
                          <a  class="btn btn-primary3" onclick="guardarReminder(${data["id_hito"]})">Save reminder</a>
                      </!--div-->
                      <hr>
                      <p>La nota se guardará con la fecha estimada.</p>
                      <div class="row mb-3">
                          <div class="col-lg-6">
                              <label for="inputAddress" class="form-label">Hora</label>
                              <div class="clockpicker" data-placement="bottom" data-align="top" data-autoclose="true">
                                  <input id="hora" type="text" class="form-control" value="${hora}">
                              </div>
                          </div>
                          <div class="col-lg-6">
                              <label for="inputPassword4" class="form-label">Color</label>
                          
                              <input type="color" class="form-control" name="color-picker"  id="color-picker">
                              <input type="hidden" class="form-control" id="editColor" placeholder="Color" value="">
                          </div>
                      </div>  
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Nota</label>
                          <textarea class="form-control" id="textarea"> </textarea>
                      </div>
                      <div class="mb-3">
                          <div class="form-check">
                              <input type="checkbox" class="form-check-input" id="checkCalendario" checked>
                              <label class="form-check-label form-label" for="invalidCheck">Mostrar en el calendario general</label>
                          </div>
                      </div>
                      <div class="col-lg-4 mb-3">
                          <a  class="btn btn-primary3" onclick="guardarNote(${data["id_hito"]},'${data["nombre"]}')">Agregar al calendario</a>
                      </div>
                    `);
                    }

                } else if (data["porcentaje"] > 0 && data["porcentaje"] <= 99) {
                    bandera = "si";
                    numero = data["id_hito"];
                    $("#items").append(`
                    <div onclick="verDetalle(${data["id_hito"]})" class="step-item current" id="item${data["id_hito"]}" ${data["nombre"] === 'Installation Scheduled' ? `onHover="showNotification(${data["id_hito"]})"` : ''}>
                      <a href="#">
                        <span class="text-center">${data["nombre"]} </span>
                      </a>
                    </div>
                  `);
                    verTareas(data["id_hito"]);
                    if (data["aux"] == "true") {
                        $("#taskInfo").text("");
                        $("#taskInfo").append(`
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Start Date</label>
                          <input type="text" class="form-control" value="${data["fecha_creacion"]}" id="startDate" onblur="update('fecha_creacion', 'startDate', ${data["id_hito"]})">
                      </div>
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Estimated Completion Date</label>
                          <input type="text" class="form-control" value="${data["fecha_estimada"]}" id="stimatedDate" onblur="update('fecha_estimada', 'stimatedDate', ${data["id_hito"]})" min="${data["fecha_creacion"]}">
                      </div>
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Completed Date</label>
                          <input type="text" class="form-control" value="${data["fecha_finalizacion"]}" id="completedDate" onchange="update('fecha_finalizacion', 'completedDate', ${data["id_hito"]})">
                      </div>
                      <!--div class="col-lg-4 mb-3">
                          <a  class="btn btn-primary3" onclick="guardarReminder(${data["id_hito"]})">Save reminder</a>
                      </!--div-->
                      <hr>
                      <p>The note will be saved with the estimated date</p>
                      <div class="mb-3>
                          <label for="inputAddress" class="form-label">Installer</label>
                          <select id="usuario_installer" class="form-select">
                          </select>
                      </div>
                      <div class="row mb-3">
                          <div class="col-lg-6">
                              <label for="inputAddress" class="form-label">Hour</label>
                              <div class="clockpicker" data-placement="bottom" data-align="top" data-autoclose="true">
                                  <input id="hora" type="text" class="form-control" value="${hora}">
                              </div>
                          </div>
                          <div class="col-lg-6">
                              <label for="inputPassword4" class="form-label">Color</label>
                          
                              <input type="color" class="form-control" name="color-picker"  id="color-picker">
                              <input type="hidden" class="form-control" id="editColor" placeholder="Color" value="">
                          </div>
                      </div>    
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Note</label>
                          <textarea class="form-control" id="textarea"> </textarea>
                      </div>
                      <div class="mb-3">
                          <div class="form-check">
                              <input type="checkbox" class="form-check-input" id="checkCalendario">
                              <label class="form-check-label form-label" for="invalidCheck">Show in the general calendar</label>
                          </div>
                      </div>
                      <div class="col-lg-4 mb-3">
                          <a  class="btn btn-primary3" onclick="guardarNote(${data["id_hito"]},'${data["nombre"]}')">Add to calendar</a>
                      </div>
                    `);
                        $("#usuario_installer").text();

                    } else {
                        $("#taskInfo").text("");
                        $("#taskInfo").append(`
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Start Date</label>
                          <input type="text" class="form-control" value="${data["fecha_creacion"]}" id="startDate" onblur="update('fecha_creacion', 'startDate', ${data["id_hito"]})">
                      </div>
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Estimated Completion Date</label>
                          <input type="text" class="form-control" value="${data["fecha_estimada"]}" id="stimatedDate" onblur="update('fecha_estimada', 'stimatedDate', ${data["id_hito"]})" min="${data["fecha_creacion"]}">
                      </div>
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Completed Date</label>
                          <input type="text" class="form-control" value="${data["fecha_finalizacion"]}" id="completedDate" onchange="update('fecha_finalizacion', 'completedDate', ${data["id_hito"]})">
                      </div>
                      <!--div class="col-lg-4 mb-3">
                          <a  class="btn btn-primary3" onclick="guardarReminder(${data["id_hito"]})">Save reminder</a>
                      </!--div-->
                      <hr>
                      <p>The note will be saved with the estimated date</p>
                      <div class="row mb-3">
                          <div class="col-lg-6">
                              <label for="inputAddress" class="form-label">Hour</label>
                              <div class="clockpicker" data-placement="bottom" data-align="top" data-autoclose="true">
                                  <input id="hora" type="text" class="form-control" value="${hora}">
                              </div>
                          </div>
                          <div class="col-lg-6">
                              <label for="inputPassword4" class="form-label">Color</label>
                          
                              <input type="color" class="form-control" name="color-picker"  id="color-picker">
                              <input type="hidden" class="form-control" id="editColor" placeholder="Color" value="">
                          </div>
                      </div>   
                      <div class="mb-3">
                          <label for="inputAddress" class="form-label">Note</label>
                          <textarea class="form-control" id="textarea"> </textarea>
                      </div>
                      <div class="mb-3">
                          <div class="form-check">
                              <input type="checkbox" class="form-check-input" id="checkCalendario">
                              <label class="form-check-label form-label" for="invalidCheck">Show in the general calendar</label>
                          </div>
                      </div>
                      <div class="col-lg-4 mb-3">
                          <a  class="btn btn-primary3" onclick="guardarNote(${data["id_hito"]},'${data["nombre"]}')">Add to calendar</a>
                      </div>
                    `);
                    }
                } else {
                    stepItem = ""
                    if (stepItem != "") {
                        $("#items").append(`
                      <div onclick="verDetalle(${data["id_hito"]})" class="step-item ${stepItem}" id="item${data["id_hito"]}" ${data["nombre"] === 'Installation Scheduled' ? `onHover="showNotification(${data["id_hito"]})"` : ''}>
                        <a href="#">
                          <span class="text-center ">${data["nombre"]} <span class="text-center fecha-step text-dark fw-bold" id="fechas${data["id_hito"]}"> ${data["fecha_finalizacion"]} </span> </span>
                        </a>
                      </div>
                    `);
                    } else {
                        if (data["install_date"]) {
                            $("#items").append(`
                        <div onclick="verDetalle(${data["id_hito"]})" class="step-item" id="item${data["id_hito"]}" ${data["nombre"] === 'Installation Scheduled' ? `onHover="showNotification(${data["id_hito"]})"` : ''}>
                          <a href="#">
                            <span class="text-center ">${data["nombre"]} <span class="text-center fecha-step text-dark fw-bold" id="fechas${data["id_hito"]}"> ${data["fecha_estimada"]} </span> </span>
                          </a>
                        </div>
                      `);
                        } else if (data["porcentaje"] == 100) {
                            $("#items").append(`
                        <div onclick="verDetalle(${data["id_hito"]})" class="step-item text-success" id="item${data["id_hito"]}" ${data["nombre"] === 'Installation Scheduled' ? `onHover="showNotification(${data["id_hito"]})"` : ''}>
                          <a href="#">
                            <span class="text-center ">${data["nombre"]} <span class="text-center fecha-step text-dark fw-bold" id="fechas${data["id_hito"]}"> ${data["fecha_finalizacion"]} </span> </span>
                          </a>
                        </div>
                      `);
                        } else {
                            $("#items").append(`
                        <div onclick="verDetalle(${data["id_hito"]})" class="step-item" id="item${data["id_hito"]}" ${data["nombre"] === 'Installation Scheduled' ? `onmouseover="showNotification(${data["id_hito"]})"` : ''}>
                          <a href="#">
                            <span class="text-center ">${data["nombre"]} </span>
                          </a>
                        </div>
                      `);
                        }
                    }
                }
                if (contador == returned["data"].length) {
                    $("#items").append(`
                      <div class="step-item text-primary" id="endFinish">
                          <span class="text-center">End</span>
                      </div>
                  `);
                    //editado
                    //$("#cuadrosTareas").hide();
                    //$("#estadoC").text("");
                    //$("#estadoC").append(`<div class="badge bg-success p-1">Finished</div>`);
                }
                contador = contador + 1;
            });
            $(document).ready(function () {
                $('.clockpicker').clockpicker();
                $('#startDate').datepicker({
                    format: 'mm/dd/yyyy',
                });
                $('#stimatedDate').datepicker({
                    format: 'mm/dd/yyyy',
                });
                $('#completedDate').datepicker({
                    format: 'mm/dd/yyyy',
                });
            });

            // info customer
            returned["guias"].forEach(function (guia) {


                var viaje = ""
                var contenedor = ""
                var motivo = ""
                if (guia.tipo_viaje == "001") {
                    viaje = "IDA"
                } else if (guia.tipo_viaje == "002") {
                    viaje = "RETIRO"
                } else if (guia.tipo_viaje == "003") {
                    viaje = "COMPLETO"
                }

                if (guia.motivo == "1") {
                    motivo = "IMPORTACIÓN"
                } else if (guia.motivo == "2") {
                    motivo = "EXPORTACIÓN"
                } else if (guia.motivo == "3") {
                    motivo = "MOVIMIENTO LOCAL"
                }


                if (guia.tipo_ctner == "001") {
                    contenedor = "REFRIGERADO"
                }


                var chofer = ""
                var vehiculo = ""
                var cliente = ""
                var terminal = ""
                var exportador = ""


                if (guia.client.length != 0) {
                    cliente = guia.client[0].nombre
                } else {
                    cliente = "No tiene asignado cliente"
                }
                if (guia.chof.length != 0) {
                    chofer = guia.chof[0].nombres
                } else {
                    chofer = "No tiene asignado chofer"
                }
                if (guia.term.length != 0) {
                    terminal = guia.term[0].nombre
                } else {
                    terminal = "No tiene asignado un terminal"
                }
                if (guia.vehic.length != 0) {
                    vehiculo = guia.vehic[0].nombre
                } else {
                    vehiculo = "No tiene asignado vehículo"
                }
                if (guia.export.length != 0) {
                    exportador = guia.export[0].nombre
                } else {
                    exportador = "No tiene asignado exportador"
                }

                $("#customerName").text('');
                $("#customerName").append(`
                    <i class=" ri-user-line"></i>
                    ${cliente} 
                `);
                $("#customerBooking").text('');
                $("#customerBooking").append(`
                    <i class="ri-bookmark-2-fill text-info"></i>
                    Booking: ${guia.booking} 
                `);
                //correo
                // ${guia.email} 
                $("#customerOrden").text('');
                $("#customerOrden").append(`
                    <i class="ri-list-unordered text-info"></i>
                    Orden: ${guia.orden}
                `);
                //telefono
                // ${guia.tel} 
                $("#customerMotivo").text('');
                $("#customerMotivo").append(`
                    <i class="uil-truck text-info"></i>
                    Motivo: ${motivo}
                `);
                //direccion
                $("#customerExportador").text('');
                $("#customerExportador").append(`
                    <i class="ri-file-transfer-fill text-info"></i>
                    Exportador: ${exportador} 
                `);

                $("#customerTipoContenedor").text('');
                $("#customerTipoContenedor").append(`
                    <i class="mdi mdi-contain text-info"></i>
                    Tipo Ctner: ${contenedor} 
                `);

                $("#customerFechaEmision").text('');
                $("#customerFechaEmision").append(`
                    <i class="mdi mdi-calendar-range-outline text-info"></i>
                    Emitida: ${guia.fecha_emision} 
                `);

                //INFORMACIÓN DE CHOFER Y TRANSPORTE

                $("#customerChofer").text('');
                $("#customerChofer").append(`
                    <i class="mdi mdi-hammer-screwdriver"></i>
                    ${chofer} 
                `);

                $("#customerCarro").text('');
                $("#customerCarro").append(`
                    <i class="mdi mdi-tanker-truck text-info"></i>
                    Vehículo: ${vehiculo} 
                `);

                $("#customerChasis").text('');
                $("#customerChasis").append(`
                    <i class="mdi mdi-truck-flatbed text-info"></i>
                    Chasis: ${guia.chasis} 
                `);

                $("#customerGenerador").text('');
                $("#customerGenerador").append(`
                    <i class="mdi mdi-axis-arrow-info text-info"></i>
                    Generador: ${guia.generador} 
                `);

                //INFORMACIÓN DEL TERMINAL

                $("#customerTerminal").text('');
                $("#customerTerminal").append(`
                    <i class="ri-terminal-line"></i>
                    ${terminal} 
                `);

                $("#customerNaviera").text('');
                $("#customerNaviera").append(`
                    <i class="mdi mdi-shipping-pallet text-info"></i>
                    Naviera: ${guia.naviera} 
                `);

                $("#customerBuque").text('');
                $("#customerBuque").append(`
                    <i class="ri-ship-fill text-info"></i>
                    Buque: ${guia.buque} 
                `);

                $("#customerViaje").text('');
                $("#customerViaje").append(`
                    <i class="mdi mdi-chevron-triple-down text-info"></i>
                    Viaje: ${viaje} 
                `);

                $("#customerSelloNaviera").text('');
                $("#customerSelloNaviera").append(` 
                    <i class="mdi mdi-seal text-info"></i>
                    Sello Naviera: ${guia.sello_naviera} 
                `);

                $("#customerSelloPlanta").text('');
                $("#customerSelloPlanta").append(`
                    <i class="mdi mdi-stamper text-info"></i>
                    Sello Planta: ${guia.sello_planta} 
                `);


                // if (guia.tipo_guia != 2) {

                //     /* DATOS DE VEHÍCULO MOSTRADO PARA EL PROYECTO QUE ES DE RUTA */
                //     $("#viewVehiculo").removeClass("d-none")
                //     $("#viewRuta").removeClass("d-none")
                //     $("#nombreVehiculo").text('');
                //     // ${guia["asignacion"][0]["vehiculo"][0]["nombre"]} 
                //     $("#nombreVehiculo").append(`
                //         <i class="ri-truck-fill text-info"></i>
                //         ${guia.vehiculo} 
                //     `);
                //     // ${guia["asignacion"][0]["vehiculo"][0]["marca"]} 
                //     $("#marcaVehiculo").text('');
                //     $("#marcaVehiculo").append(`
                //         <i class="uil uil-bookmark text-info"></i>
                //         Workstar 6x4
                //     `);
                //     // ${guia["asignacion"][0]["vehiculo"][0]["modelo"]} 
                //     $("#modeloVehiculo").text('');
                //     $("#modeloVehiculo").append(`
                //         <i class="mdi-lock-pattern text-info"></i>
                //         Workstar 7600 SBA
                //     `);
                //     // ${guia["asignacion"][0]["vehiculo"][0]["capacidad_carga"]} 
                //     $("#capacidadVehiculo").text('');
                //     $("#capacidadVehiculo").append(`
                //         <i class="uil uil-weight text-info"></i>
                //         30 tonelada
                //     `);

                //     /* DATOS DE CHOFER MOSTRADO PARA EL PROYECTO QUE ES DE RUTA */
                //     $("#viewChofer").removeClass("d-none")

                //     // ${guia["asignacion"][0]["chofer"][0]["nombres"]} ${guia["asignacion"][0]["chofer"][0]["nombres"]} 
                //     $("#nombreChofer").text('');
                //     $("#nombreChofer").append(`
                //         <i class=" ri-user-line text-info"></i>
                //         ${guia.chofer}
                //     `);
                //     // ${guia["asignacion"][0]["chofer"][0]["correo"]} 
                //     $("#choferEmail").text('');
                //     $("#choferEmail").append(`
                //         <i class="uil uil-at text-info"></i>
                //         cedeniopazminiojose@gmail.com
                //     `);

                //     // ${guia["asignacion"][0]["chofer"][0]["telefono"]} 
                //     $("#choferPhone").text('');
                //     $("#choferPhone").append(`
                //         <i class="ri-smartphone-line text-info"></i>
                //         0990751629
                //     `);

                //     // ${guia["asignacion"][0]["chofer"][0]["numero_licencia"]} 
                //     $("#nombreLicencia").text('');
                //     $("#nombreLicencia").append(`
                //         <i class="uil-postcard text-info"></i>
                //         1207098169
                //     `);


                //     // if(guia.rutaInicial == 'A' && guia.rutaFinal == 'A'){
                //     //     console.log("RUTA INICIAL")

                //     //     initMap(guia.latitud_partida, guia.longitud_partida, guia.latitud_cliente, guia.longitud_cliente)
                //     // }else if(guia.rutaInicial = 'C' && guia.rutaFinal == 'A'){
                //     //     console.log("RUTA FINAL")
                //     //     initMap(guia.latitud_cliente, guia.longitud_cliente, guia["terminal"][0]["latitude"], guia["terminal"][0]["longitude"])
                //     // }else if(guia.rutaInicial = 'C' && guia.rutaFinal == 'C'){
                //     //     console.log("LLEGADA AL TERMINAL")
                //     //     initMap(guia.latitud_cliente, guia.longitud_cliente, guia["terminal"][0]["latitude"], guia["terminal"][0]["longitude"])
                //     // }

                // } else {
                //     $("#viewVehiculo").addClass("d-none")
                //     $("#viewChofer").addClass("d-none")
                //     $("#viewRuta").addClass("d-none")
                // }

                //lead["tel"]
                //quick links
                // document.getElementById('customerPage').setAttribute('href', './edit_lead.php?id_lead=' + lead["id"]);
                //document.getElementById('agreement').setAttribute('href', './contract.php?id_lead='+lead["id"]);
                //document.getElementById('deal').setAttribute('href', './customer.php?id_lead='+lead["id"]);
                //document.getElementById('proposal').setAttribute('onclick', 'proposal('+lead["id"]+')');

                // $("#inputOffice").val(lead["office"]);

                //presenta el precio del diseño
                // dealBreakdown(lead["id"]);

                // trae usuario de sales
                /* USUARIOS DE SALES */
                /*
                $.get('../api/example2/bluenergy/salesUsersID/'+lead["source"], {}, function (returnedData) {
                    proyecto=JSON.parse(returnedData);
                    if (proyecto["error"] == false) {
                        data=JSON.parse(proyecto["data"]);
                        //console.log(data);
                        data['data'].forEach(function (info) {  
                            $("#salesName").text('');
                            $("#salesEmail").text('');
                            $("#salesPhone").text('');
                            $("#salesAddres").text('');
                            $('#salesName').append(`${" "+ info["firstName"]} ${info["lastName"]}:`);
                            $('#salesEmail').append(`${info["email"]}`);
                            $('#salesPhone').append(`${info["phone"]}`);
                            $('#salesAddres').append(`${info["region"]}`);
                        });
                        
                    }
                }); 
                */
                /* USUARIOS DE SALES */
            });

            // if (returned['extra'].length) {
            //     $("#contenedorExtra").text("");
            //     returned["extra"].forEach(function (data) {
            //         $("#contenedorExtra").append(`
            //             <p class="text-muted mt-2 font-14">${data["nombre"]}: <strong class="ms-1">${data["valor"]}</strong></p>
            //         `);
            //     });
            // } else {
            //     $('#contenedorCardExtra').remove();
            // }

            if (returned.proyecto[0].porcentaje > 99 && returned.proyecto[0].porcentaje <= 100) {
                // $("#cuadrosTareas").hide();
                $("#final").removeClass("d-none");
                $("#estadoC").text("");
                $("#estadoC").append(`<div class="badge bg-success p-1">Finalizado</div>`);
                completarProyect();
                $("#endFinish").removeClass("text-primary")
                $("#endFinish").addClass("text-success")
            } else {
                $("#final").addClass("d-none");
                $("#cuadrosTareas").show();

            }

            $("#tooltip-container").append(`
                <div class="process-line" style="width: ${returned.proyecto[0].porcentaje}%;"></div>
            `);

            hitos = returned["data"];
            survey = returned["survey"];

            verSurvey();
            listarMensajes(id_proyecto);

        }
    });
}

function verInstaller(id_manager) {
    $.post('../api/example/transteiner/getInstallerById', {
        id_manager: id_manager
    }, function (returnedData) {
        var returned = JSON.parse(returnedData)
        if (returned["error"] == false) {
            $("#installer_data").text("");
            $("#installer_data").append(`
                <p class="mt-2 mb-1"><strong><i class="uil uil-at text-info"></i> Name Installer:</strong></p>
                <p class="m-0">${returned["data"][0]["nombres"]} ${returned["data"][0]["apellidos"]}</p>
                <p>${returned["data"][0]["correo"]}</p>

                <p class="mt-3 mb-1"><strong><i class="uil uil-phone text-info"></i> Phone Number:</strong></p>
                <p>${returned["data"][0]["telefono"]}</p>

                <p class="mt-3 mb-1"><strong><i class="uil uil-location text-info"></i> Location:</strong></p>
                <p>
                    ${returned["data"][0]["direccion"]}
                </p>
            `);
        }
    });
}

function asignarChat() {
    //obtener todos los admisnitradores
    $('#alert').text("");
    $("#alert").append(`
        <button id="modal" type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bs-example-modal-lg" data-bs-whatever="@mdo" style="display:none;">Open modal for @mdo</button>
        <div class="modal fade" id="bs-example-modal-lg" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="myLargeModalLabel">Asignar Roles</h4>
                        <button id="modalClose" type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id='itemForm'>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <div id='botones'>
                            <input type='button' id='submit' class='btn btn-primary btn-success' value='Asignar'>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `);
    $("#itemForm").append(`
    <div class='item' disabled>
        <input id='0' name="checboxName" class="checboxName" type='checkbox' value='3'> 
        <label for='0'>Client</label>
    </div>
    <div class='item'>
        <input id='1' name="checboxName" type='checkbox' class="checboxName" value='1' checked> 
        <label for='1'>Administrador</label>
    </div>
    <div class='item'>
        <input id='2' name="checboxName" type='checkbox' class="checboxName" value='2' checked> 
        <label for='2'>Chofer</label>
    </div>
`);
    // $.get('../api/example/transteiner/getRolesAll', {}, function (returnedData) {
    //     var returned = JSON.parse(returnedData)
    //     console.log(returned);
    //     if (returned["error"] == false) {
    //         let roles = returned["roles"];

    //     //     roles.forEach(function (data) {
    //     //         if (rol_principal == data["id_rol"]) {
    //     //             $("#itemForm").append(`
    //     //                 <div class='item'>
    //     //                     <input id='${data["id_rol"]}' type='checkbox' checked value='${data["rol"]}' disabled> 
    //     //                     <label for='${data["id_rol"]}'>${data["rol"]}</label>
    //     //                 </div>
    //     //             `);
    //     //         } else {
    //     //             $("#itemForm").append(`
    //     //                 <div class='item'>
    //     //                     <input id='${data["id_rol"]}' type='checkbox' value='${data["rol"]}'> 
    //     //                     <label for='${data["id_rol"]}'>${data["rol"]}</label>
    //     //                 </div>
    //     //             `);
    //     //         }
    //     //     });
    //      }
    // });
    $('#modal').click();
    $('#submit').click(function () {
        var itemForm = document.getElementById('itemForm'); // getting the parent container of all the checkbox inputs
        var checkBoxes = itemForm.querySelectorAll('input[type="checkbox"]'); // get all the check box

        var checboxName = document.getElementsByClassName('checboxName');
        resultRoles = [];
        for (let step = 0; step < checboxName.length; step++) {
            resultRoles.push(checboxName[step].id); // almacenar los IDs en el array
        }

        //document.getElementById('submit').addEventListener('click', getData); //add a click event to the save button
        // var checboxName = document.getElementsByName("checboxName")
        // var resultRoles2 = [];
        // for (let step = 0; step < checboxName2.length; step++) {
        //     resultRoles2.push(checboxName[step].id); //stored the objects to result array
        // }
        // console.log("ROLES ASIG")
        // console.log(resultRoles2)


        // checkBoxes.forEach(item => { // loop all the checkbox item
        //     if (item.checked) {  //if the check box is checked
        //         /*let data = {    // create an object
        //             id: item.id,
        //             item: item.value,
        //             selected: item.checked
        //         }*/
        //         resultRoles.push(item.id); //stored the objects to result array
        //     }
        // })
        // if (resultRoles.length > 0) {
        //     SweetAlert("success", "Asignado");
        //     $("#modalClose").click();
        // }

    });
}

function subirFilesExtra() {

    $("#img").click();

}

const $seleccionArchivos = document.querySelector("#img");
$seleccionArchivos.addEventListener("change", () => {

    const $inputArchivosFiles = document.querySelector("#img")
    const archivosParaSubirFiles = $inputArchivosFiles.files

    if (!archivosParaSubirFiles || !archivosParaSubirFiles.length) {
        return;
    }

    for (var i = 0; i < archivosParaSubirFiles.length; i++) {
        var fileSizeN = Math.round((archivosParaSubirFiles[i].size / 1024));
        if (fileSizeN >= 10 * 1024) {
            SweetAlert("warning", "Archivo demasiado grande, seleccione un archivo de menos de 10 MB.");
            return false;
        }
    }

    const formData2 = new FormData();
    for (const archivo of archivosParaSubirFiles) {
        formData2.append("archivos[]", archivo);
    }



    $.ajax({
        type: 'POST',
        data: formData2,
        url: '../admin/cargar_imagenes.php',
        cache: false,
        contentType: false,
        processData: false,
        success: function (returnedImagen2) {
            if (returnedImagen2["response"] == "success") {

                $.post('../api/example/transteiner/guardarImagenExtra', {
                    id_proyecto: id_proyecto,
                    imagen: returnedImagen2["data"],
                    tipo: "G",
                    result: resultRoles,
                    user_create: id_principal
                }, function (returnedData) {
                    proyecto = JSON.parse(returnedData);
                    if (proyecto["error"] == false) {
                        toastr.success("Archivo subido");

                        const archivos = $seleccionArchivos.files;
                        const primerArchivo = archivos[0];
                        const objectURL = URL.createObjectURL(primerArchivo);

                        returnedImagen2["data"].forEach(function (imag) {

                            if (imag.split(".").pop() == 'pdf') {

                                $("#filesExtra").append(`
                            <div class="d-flex mt-3">
                                <div class="w-100">
                                    <h5 class="mt-0">Administrador <small class="text-muted float-end">Fecha Actual</small></h5>

                                    <div class="portfolio-container">
                                        <div class="portfolio-box" align="center">
                                        <iframe src="../admin/${imag}" style="width:200px;height:200px;text-align: center;margin: 0 auto; padding:1px;"></iframe>
                                        <div class="portfolio-layer">
                                            <a href="../admin/${imag}" target="_blank"><i class="mdi mdi-eye widget-icon rounded-circle efectoIcon"></i></a>
                                            <a href="../admin/${imag}" download=""><i class="ri-download-2-line widget-icon rounded-circle efectoIcon"></i></a>
                                        </div>                        
                                        </div>                       
                                    </div>

                                    <br/>
                                </div>
                            </div>
                            `);

                            } else {
                                // Y a la fuente de la imagen le ponemos el objectURL
                                $("#filesExtra").append(`
                                <div class="d-flex mt-3">
                                    <div class="w-100">
                                        <h5 class="mt-0">Administrador <small class="text-muted float-end">now</small></h5>

                                        <div class="portfolio-container">
                                            <div class="portfolio-box" align="center">
                                            <img id="imagen" src="../admin/${imag}" alt="user-image" width="150" height="150" class="text-center m-0 p-0" >
                                            <div class="portfolio-layer">
                                                <a href="../admin/${imag}" target="_blank"><i class="mdi mdi-eye widget-icon rounded-circle efectoIcon"></i></a>
                                                <a href="../admin/${imag}" download=""><i class="ri-download-2-line widget-icon rounded-circle efectoIcon"></i></a>
                                            </div>                        
                                            </div>                       
                                        </div>

                                        <br/>
                                    </div>
                                </div>
                            `);
                            }
                        });
                        // resultRoles = [];
                    }
                });
            }
        }
    });
});

function verSurvey() {
    $("#filesExtra").text("");
    if (filesSurvey.length > 0) {
        filesSurvey.forEach(function (mensajes) {
            let arr = mensajes["permiso"].split(',');

            arr.forEach(function (rol) {
                if (rol == rol_principal) {
                    var ext = mensajes["imagen"].split('.').pop();
                    if (ext != "pdf") {
                        $("#filesExtra").append(`
                            <div class="d-flex mt-3">
                                <div class="w-100">
                                    <h5 class="mt-0">Administrador<small class="text-muted float-end">${mensajes["created_at"]}</small></h5>
                                        <div class="portfolio-container">
                                            <div class="portfolio-box">
                                                <img src="${mensajes["imagen"]}" style="width:150px;height:150px;text-align: center;margin: 0 auto; padding:1px;">
                                                <div class="portfolio-layer">
                                                    <a href="${mensajes["imagen"]}" target="_blank"><i class="mdi mdi-eye widget-icon rounded-circle efectoIcon"></i></a>
                                                    <a href="${mensajes["imagen"]}" download><i class="ri-download-2-line widget-icon rounded-circle efectoIcon"></i></a>
                                                    <a onclick="deleteImageSurvey(${mensajes["image_id"]})"><i class="mdi mdi-delete widget-icon rounded-circle efectoIcon"></i></a>
                                                </div>                        
                                            </div>                       
                                        </div>
                                    <br/>
                                </div>
                            </div>
                        `);
                    } else {
                        $("#filesExtra").append(`
                            <div class="d-flex mt-3">
                                <div class="w-100">
                                    <h5 class="mt-0">Administrador<small class="text-muted float-end">${mensajes["created_at"]}</small></h5>
                                        <div class="portfolio-container">
                                            <div class="portfolio-box">
                                                <iframe src="../admin/${mensajes["imagen"]}" style="width:200px;height:200px;text-align: center;margin: 0 auto; padding:1px;"></iframe>
                                                <div class="portfolio-layer">
                                                    <a href="../admin/${mensajes["imagen"]}" target="_blank"><i class="mdi mdi-eye widget-icon rounded-circle efectoIcon"></i></a>
                                                    <a href="../admin/${mensajes["imagen"]}" download><i class="ri-download-2-line widget-icon rounded-circle efectoIcon"></i></a>
                                                    <a onclick="deleteImageSurvey(${mensajes["image_id"]})"><i class="mdi mdi-delete widget-icon rounded-circle efectoIcon"></i></a>
                                                </div>                        
                                            </div>                       
                                        </div>
                                    <br/>
                                </div>
                            </div>
                        `);
                    }
                }
            });
        });
    }
}


function listarMensajes(id_proyecto) {

    $.get('../api/example/transteiner/guardarMensaje/' + id_proyecto, {}, function (returnedData) {
        proyecto = JSON.parse(returnedData);

        //console.log(proyecto);
        //data=JSON.parse(proyecto["data"]);
        //console.log(proyecto);
        if (proyecto["error"] == false) {
            $("#taskNotes").text("");
            proyecto["data"].forEach(function (mensajes) {

                if (mensajes["id_usuario"] == 0) {
                    nombre = "Customer";
                } else {
                    nombre = mensajes["usuario"];
                }

                $("#taskNotes").append(`
                    <div class="d-flex mt-3">
                        <div class="w-100">
                            <h5 class="mt-0">${nombre} <small class="text-muted float-end">${mensajes["fecha"]}</small></h5>
                            ${mensajes["mensaje"]}
                            <br/>
                        </div>
                    </div>
                `);
                // if (mensajes["tipo_mensaje"] == "T") {
                //     $("#taskNotes").append(`
                //         <div class="d-flex mt-3">
                //             <div class="w-100">
                //                 <h5 class="mt-0">${nombre} <small class="text-muted float-end">${mensajes["fecha"]}</small></h5>
                //                 ${mensajes["mensaje"]}
                //                 <br/>
                //             </div>
                //         </div>
                //     `);
                // } else if (mensajes["tipo_mensaje"] == "F") {
                //     /*$("#taskNotes").append(`
                //         <div class="d-flex mt-3">
                //             <div class="w-100">
                //                 <h5 class="mt-0">Your <small class="text-muted float-end">now</small></h5>
                //                     <!--img id="imagen" src="../admin/${mensajes["mensaje"]}" alt="user-image" width="150" height="150" class="text-center m-0 p-0" -->
                //                     <div class="portfolio-container">
                //                         <div class='portfolio-box' align='center'>
                //                             <img src="../admin/${mensajes["mensaje"]}" style='width:200px;height:150px;'>
                //                             <div class="portfolio-layer">
                //                                 <a href="../admin/${mensajes["mensaje"]}" target="_blank"><i class="mdi mdi-eye widget-icon rounded-circle efectoIcon"></i></a>
                //                                 <a href="../admin/${mensajes["mensaje"]}" download><i class="ri-download-2-line widget-icon rounded-circle efectoIcon"></i></a>
                //                             </div>                        
                //                         </div>                       
                //                     </div>
                //                 <br/>
                //             </div>
                //         </div>
                //     `);*/
                //     var ext = mensajes["mensaje"].split('.').pop();
                //     if (ext != "pdf") {
                //         $("#taskNotes").append(`
                //                 <div class="d-flex mt-3">
                //                     <div class="w-100">
                //                         <h5 class="mt-0">${nombre}<small class="text-muted float-end">${mensajes["fecha"]}</small></h5>
                //                             <div class="portfolio-container">
                //                                 <div class="portfolio-box">
                //                                     <img src="../admin/${mensajes["mensaje"]}" style="width:200px;height:150px;text-align: center;margin: 0 auto;">
                //                                     <div class="portfolio-layer">
                //                                         <a href="../admin/${mensajes["mensaje"]}" target="_blank"><i class="mdi mdi-eye widget-icon rounded-circle efectoIcon"></i></a>
                //                                         <a href="../admin/${mensajes["mensaje"]}" download><i class="ri-download-2-line widget-icon rounded-circle efectoIcon"></i></a>
                //                                         <a onclick="deleteIMG(${mensajes["id_chat"]})"><i class=" ri-delete-bin-line widget-icon rounded-circle efectoIcon"></i></a>
                //                                     </div>                        
                //                                 </div>                       
                //                             </div>
                //                         <br/>
                //                     </div>
                //                 </div>
                //             `);
                //     } else {
                //         $("#taskNotes").append(`
                //                 <div class="d-flex mt-3">
                //                     <div class="w-100">
                //                         <h5 class="mt-0">${nombre}<small class="text-muted float-end">${mensajes["fecha"]}</small></h5>
                //                             <div class="portfolio-container">
                //                                 <div class="portfolio-box">
                //                                     <img src="../img/pdf.png" style="width:150px;height:150px;text-align: center;margin: 0 auto; padding:1px;">
                //                                     <div class="portfolio-layer">
                //                                         <a href="../admin/${mensajes["mensaje"]}" target="_blank"><i class="mdi mdi-eye widget-icon rounded-circle efectoIcon"></i></a>
                //                                         <a href="../admin/${mensajes["mensaje"]}" download><i class="ri-download-2-line widget-icon rounded-circle efectoIcon"></i></a>
                //                                         <a onclick="deleteIMG(${mensajes["id_chat"]})"><i class=" ri-delete-bin-line widget-icon rounded-circle efectoIcon"></i></a>
                //                                     </div>                        
                //                                 </div>                       
                //                             </div>
                //                         <br/>
                //                     </div>
                //                 </div>
                //             `);
                //     }
                // }
            });

            /*
            $("#taskNotes").append(`
            <div class="border rounded mt-4" id="contenedorSent">                                 
                <textarea id="mensaje" rows="3" class="form-control border-0 resize-none" placeholder="You comment..."></textarea>
                <div class="p-2 bg-light d-flex justify-content-between align-items-center">
                    <button type="submit" class="btn btn-sm btn-success text-right" onclick="guardarMensaje('C')"><i class='uil uil-message me-1'></i>Send to client</button>
                    <button type="submit" class="btn btn-sm btn-success text-right" onclick="guardarMensaje('G')"><i class='uil uil-message me-1'></i>Send to group</button>
                </div>
            </div> 
            `);
            */

        }
    });

}


function verDetalle(id) {
    //presenta lasd tareas de los hitos
    // $("#cuadrosTareas").show();
    // $("#final").hide();

    hitos.forEach(function (data) {

        if (data["id_hito"] == id) {
            verTareas(id, data["porcentaje"]);

            document.getElementById("item" + id).classList.add('current');

            //document.getElementById("item"+id).className = "step-item current";
            if (data["aux"] == "true") {
                $("#taskInfo").text("");
                $("#taskInfo").append(`
                    <div class="mb-3">
                        <label for="inputAddress" class="form-label">Start Date</label>
                        <input type="text" class="form-control" value="${data["fecha_creacion"]}" id="startDate" onblur="update('fecha_creacion', 'startDate', ${id})">
                    </div>
                    <div class="mb-3">
                        <label for="inputAddress" class="form-label">Estimated Completion Date</label>
                        <input type="text" class="form-control" value="${data["fecha_estimada"]}" id="stimatedDate" onblur="update('fecha_estimada', 'stimatedDate', ${id})">
                    </div>
                    <div class="mb-3">
                        <label for="inputAddress" class="form-label">Completed Date</label>
                        <input type="text" class="form-control" value="${data["fecha_finalizacion"]}" id="completedDate" onblur="update('fecha_finalizacion', 'completedDate', ${id})">
                    </div>
                    <hr>
                    <p>The note will be saved with the estimated date</p>
                    <div class="mb-3>
                        <label for="inputAddress" class="form-label">Installer</label>
                        <select id="usuario_installer" class="form-select">
                        </select>
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="inputAddress" class="form-label">Hour</label>
                        <div class="clockpicker" data-placement="bottom" data-align="bottom" data-autoclose="true">
                            <input id="hora" type="text" class="form-control" value="${hora}">
                        </div>
                    </div>                
                    <div class="mb-3">
                        <label for="inputAddress" class="form-label">Note</label>
                        <textarea class="form-control" id="textarea"> </textarea>
                    </div>
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="checkCalendario">
                            <label class="form-check-label form-label" for="invalidCheck">Show in the general calendar</label>
                        </div>
                    </div>
                    <div class="col-lg-4 mb-3">
                        <a  class="btn btn-primary3" onclick="guardarNote(${data["id_hito"]},'${data["nombre"]}')">Save note</a>
                    </div>
                    
                `);
                $("#usuario_installer").text();

            } else {
                $("#taskInfo").text("");
                $("#taskInfo").append(`
                    <div class="mb-3">
                        <label for="inputAddress" class="form-label">Start Date</label>
                        <input type="text" class="form-control" value="${data["fecha_creacion"]}" id="startDate" onblur="update('fecha_creacion', 'startDate', ${id})">
                    </div>
                    <div class="mb-3">
                        <label for="inputAddress" class="form-label">Estimated Completion Date</label>
                        <input type="text" class="form-control" value="${data["fecha_estimada"]}" id="stimatedDate" onblur="update('fecha_estimada', 'stimatedDate', ${id})">
                    </div>
                    <div class="mb-3">
                        <label for="inputAddress" class="form-label">Completed Date</label>
                        <input type="text" class="form-control" value="${data["fecha_finalizacion"]}" id="completedDate" onblur="update('fecha_finalizacion', 'completedDate', ${id})">
                    </div>
                    <hr>
                    <p>The note will be saved with the estimated date</p>
                    <div class="mb-3 mt-3">
                        <label for="inputAddress" class="form-label">Hour</label>
                        <div class="clockpicker" data-placement="bottom" data-align="bottom" data-autoclose="true">
                            <input id="hora" type="text" class="form-control" value="${hora}">
                        </div>
                    </div>                
                    <div class="mb-3">
                        <label for="inputAddress" class="form-label">Note</label>
                        <textarea class="form-control" id="textarea"> </textarea>
                    </div>
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="checkCalendario">
                            <label class="form-check-label form-label" for="invalidCheck">Show in the general calendar</label>
                        </div>
                    </div>
                    <div class="col-lg-4 mb-3">
                        <a  class="btn btn-primary3" onclick="guardarNote(${data["id_hito"]},'${data["nombre"]}')">Save note</a>
                    </div>
                    
                `);
            }
        } else {
            //document.getElementById("item"+data["id_hito"]).className = "step-item";
            document.getElementById("item" + data["id_hito"]).classList.remove('current');
        }
    });
    $('.clockpicker').clockpicker();
    $('#startDate').datepicker({
        format: 'mm/dd/yyyy',
    });
    $('#stimatedDate').datepicker({
        format: 'mm/dd/yyyy',
    });
    $('#completedDate').datepicker({
        format: 'mm/dd/yyyy',
    });
}

function verTareas(id, porcentaje) {
    $.post('../api/example/transteiner/geTareasByHitos', { id_hito: id }, function (returnedData) {
        var returned = JSON.parse(returnedData);

        if (returned["error"] == false) {
            $("#taskCompleted").text("");
            $("#taskToDo").text("");
            var completadas = 0;
            var hacer = 0;
            var activeTab = null;  // Variable para rastrear la pestaña activa

            if (porcentaje == 100) {
                returned["data"].forEach(function (data) {
                    if (data["estado"] == "C") {
                        completadas = completadas + 1;
                        if (data["tipo"] == "P" || data["tipo"] == "F") {

                            if (data.imagenes.length != 0) {
                                $("#taskCompleted").append(`
                                    <div class="mb-3 col-lg-6 col-md-6">
                                        <div class="d-flex align-items-center border border-light rounded p-2 mb-2">
                                            <div class="flex-shrink-0 me-4">
                                                <a onclick="abrirFotosTarea(${data["id_tarea"]},'complete', '${data["id_tarea"]}')" title="View Details">
                                                    <i class="mdi mdi-eye widget-icon rounded-circle"></i>
                                                </a>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h5 class="fw-semibold my-0">${data["nombre"]}</h5>
                                            </div>
                                        </div>
                                    </div>
                                `);
                            } else {
                                $("#taskCompleted").append(`
                                    <div class="mb-3 col-lg-12">
                                        <label class="form-label"></label>
                                        <a class="btn btn-primary" onclick="updateTaskCompleted(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
                                    </div>
                                    <div class="mb-3 col-lg-6">
                                        <label class="form-label">${data["nombre"]}</label>
                                        <input type="file" id="tare${data["id_tarea"]}" name="tare${data["id_tarea"]}" multiple="multiple" class="form-control" accept="application/pdf">
                                    </div>
                                `);
                            }


                        } else if (data["tipo"] == "T") {
                            $("#taskCompleted").append(`
                                 <div class="mb-3 col-lg-12">
                                    <label class="form-label"></label>
                                    <a class="btn btn-primary" onclick="updateTareaNoImagenCompleted(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
                                </div>

                                <div class="mb-3 col-lg-6">
                                    <label class="form-label">${data["nombre"]}</label>
                                    <input type="text" id="tare${data["id_tarea"]}" class="form-control" value="${data["valor"]}">
                                </div>
                            `);
                        } else if (data["tipo"] == "D") {
                            $("#taskToDo").append(`
                                <div class="mb-3 col-lg-12">
                                    <label class="form-label"></label>
                                    <a class="btn btn-primary" onclick="updateTareaNoImagen(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
                                </div>
                                <div class="mb-3 col-lg-6">
                                    <label class="form-label">${data["nombre"]}</label>
                                    <input type="datetime-local" id="tare${data["id_tarea"]}" class="form-control" value="${data["valor"]}">
                                </div>
                            `);
                        } else if (data.tipo == "L") {
                            $("#taskCompleted").append(`
                                 <div class="mb-3 col-lg-12">
                                    <label class="form-label"></label>
                                    <a class="btn btn-primary" onclick="updateTareaUbicacionCompleted(${data["id_tarea"]},${data["id_hito"]}, '${data["nombre"]}')"> Guardar </a>
                                </div>
                                <div class="col-lg-12 col-md-12">
                                    <label class="form-label">Dirección de Ubicación del Chofer</label>
                                    <input type="text" class="form-control" id="direccionCompleted${data["id_tarea"]}">
                                </div>
                                <div class="col-lg-6 col-md-6">
                                    <label class="form-label">Latitud</label>
                                    <input type="text" class="form-control" id="latitudCompleted${data["id_tarea"]}">
                                </div>
                                <div class="col-lg-6 col-md-6">
                                    <label class="form-label">Longitud</label>
                                    <input type="text" class="form-control" id="longitudCompleted${data["id_tarea"]}">
                                </div>
                                <div class="mb-3 col-lg-12">
                                    <div id="mapTareaCompleted${data["id_tarea"]}" style="height:400px;width:100%;"></div>
                                </div>
                            `);
                            initMapTareaCompleted(data["id_tarea"]);
                        }
                    }
                });
            } else {
                returned["data"].forEach(function (data) {
                    if (data["estado"] == "C") {

                        completadas = completadas + 1;
                        if (data["tipo"] == "F") {
                            $("#taskCompleted").append(` 
                                <div class="mb-3 col-lg-12">
                                    <label class="form-label"></label>
                                    <a class="btn btn-primary" onclick="updateTaskCompleted(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
                                </div>
                                <div class="mb-3 col-lg-6">
                                    <label class="form-label">${data["nombre"]}</label>
                                    <input type="file" id="tare${data["id_tarea"]}" name="tare${data["id_tarea"]}" multiple="multiple" class="form-control" accept="application/pdf">
                                </div>

                                <div class="mb-3 col-lg-6 col-md-6">
                                    <div class="d-flex align-items-center border border-light rounded p-2 mb-2">
                                        <div class="flex-shrink-0 me-4">
                                            <a onclick="abrirFotosTarea(${data["id_tarea"]},'active')" title="View Details">
                                                <i class="mdi mdi-eye widget-icon rounded-circle"></i>
                                            </a>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="fw-semibold my-0">${data["nombre"]}</h5>
                                        </div>
                                    </div>
                                </div>
                            `);
                        } else if (data["tipo"] == "T") {
                            $("#taskCompleted").append(`
                                <div class="mb-3 col-lg-6">
                                    <label class="form-label">${data["nombre"]}</label>
                                    <div class="row">
                                        <div class="col-lg-10 col-md-10">
                                            <input type="text" class="form-control" disabled value="${data["valor"]}">
                                        </div>
                                        <div class="col-lg-2 col-md-10">
                                            <a onclick="deleteTareaSinImagen(${data["id_tarea"]})" title="Delete Tasks">
                                                <i class="mdi mdi-delete widget-icon rounded-circle"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            `);
                        }
                    } else if (data["estado"] == "A") {
                        hacer = hacer + 1;
                        activeTab = "toDo";  // Marcar como activa la pestaña "Tarea por completar"
                        if (data["tipo"] == "F") {
                            $("#taskToDo").append(`
                                <div class="mb-3 col-lg-12">
                                    <label class="form-label"></label>
                                    <a class="btn btn-primary" onclick="updateTask(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
                                </div>
                                <div class="mb-3 col-lg-6">
                                    <label class="form-label">${data["nombre"]}</label>
                                    <input type="file" id="tare${data["id_tarea"]}" name="tare${data["id_tarea"]}" multiple="multiple" class="form-control" accept="application/pdf">
                                </div>
                            `);
                        } else if (data["tipo"] == "T") {
                            $("#taskToDo").append(`
                                <div class="mb-3 col-lg-12">
                                    <label class="form-label"></label>
                                    <a class="btn btn-primary" onclick="updateTareaNoImagen(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
                                </div>
                                <div class="mb-3 col-lg-6">
                                    <label class="form-label">${data["nombre"]}</label>
                                    <input type="text" id="tare${data["id_tarea"]}" class="form-control">
                                </div>
                            `);
                        } else if (data["tipo"] == "P") {
                            $("#taskToDo").append(`
                                <div class="mb-3 col-lg-12">
                                    <label class="form-label"></label>
                                    <a class="btn btn-primary" onclick="updateTask(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
                                </div>
                                <div class="mb-3 col-lg-6">
                                    <label class="form-label">${data["nombre"]}</label>
                                    <input type="file" id="tare${data["id_tarea"]}" class="form-control" multiple="multiple" accept="image/*">
                                </div>
                            `);
                        } else if (data["tipo"] == "D") {
                            $("#taskToDo").append(`
                                <div class="mb-3 col-lg-12">
                                    <label class="form-label"></label>
                                    <a class="btn btn-primary" onclick="updateTareaNoImagen(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
                                </div>
                                <div class="mb-3 col-lg-6">
                                    <label class="form-label">${data["nombre"]}</label>
                                    <input type="datetime-local" id="tare${data["id_tarea"]}" class="form-control">
                                </div>
                            `);
                        } else if (data["tipo"] == "L") {
                            $("#taskToDo").append(`
                                <div class="mb-3 col-lg-12">
                                    <label class="form-label"></label>
                                    <a class="btn btn-primary" onclick="updateTareaUbicacion(${data["id_tarea"]},${data["id_hito"]}, '${data["nombre"]}')"> Guardar </a>
                                </div>
                                <div class="mb-3 col-lg-12">
                                    <label class="form-label">Dirección de Ubicación del Chofer</label>
                                    <input type="text" id="tare${data["id_tarea"]}-Direccion" class="form-control">
                                </div>
                                <div class="mb-3 col-lg-6">
                                    <label class="form-label">Latitude</label>
                                    <input type="text" id="tare${data["id_tarea"]}-Latitud" class="form-control">
                                </div>
                                <div class="mb-3 col-lg-6">
                                    <label class="form-label">Longitude</label>
                                    <input type="text" id="tare${data["id_tarea"]}-Longitud" class="form-control">
                                </div>
                                <div class="mb-3 col-lg-12">
                                    <div id="mapTarea${data["id_tarea"]}" style="height:400px;width:100%;"></div>
                                </div>
                            `);
                            initMapTarea(data.id_tarea);
                        }
                    }
                });
            }

            if (completadas == 0) {
                $("#taskCompleted").append(`
                    <div class="mb-3 col-lg-12 text-center">
                        <label class="form-label">No data</label>
                    </div>
                `);
            }

            if (hacer == 0) {
                $("#taskToDo").append(`
                    <div class="mb-3 col-lg-12 text-center">
                        <label class="form-label">No data</label>
                    </div>
                `);
            }

            // Activar y sombrear la pestaña correspondiente si hay tareas por hacer
            if (activeTab === "toDo") {
                var tab = new bootstrap.Tab(document.querySelector('#toDo-tab'));
                tab.show();
            } else {
                $('#toDo-tab').removeClass('active');
                $('#completed-tab').addClass('active').tab('show');
            }

            tareas = returned["data"];
        }
    });
}





// function verTareas(id, porcentaje) {

//     $.post('../api/example/transteiner/geTareasByHitos', { id_hito: id }, function (returnedData) {
//         var returned = JSON.parse(returnedData)

//         if (returned["error"] == false) {
//             $("#taskCompleted").text("");
//             $("#taskToDo").text("");
//             var completadas = 0;
//             var hacer = 0;
//             var activeTab = null;  // Variable para rastrear la pestaña activa

//             if (porcentaje == 100) {
//                 returned["data"].forEach(function (data) {
//                     if (data["estado"] == "C") {
//                         completadas = completadas + 1;
//                         if (data["tipo"] == "P" || data["tipo"] == "F") {
//                             // if (data["imagenes"].length > 0) {
//                             $("#taskCompleted").append(`
//                                 <div class="mb-3 col-lg-6 col-md-6">
//                                     <div class="d-flex align-items-center border border-light rounded p-2 mb-2">
//                                         <div class="flex-shrink-0 me-4">
//                                             <a onclick="abrirFotosTarea(${data["id_tarea"]},'complete', '${data["id_tarea"]}')" title="View Details">
//                                                 <i class="mdi mdi-eye widget-icon rounded-circle"></i>
//                                             </a>
//                                         </div>
//                                         <div class="flex-grow-1">
//                                             <h5 class="fw-semibold my-0">${data["nombre"]}</h5>
//                                         </div>
//                                     </div>
//                                 </div>
//                             `);

//                         } else if (data["tipo"] == "T") {
//                             $("#taskCompleted").append(`
//                                  <div class="mb-3 col-lg-12">
//                                     <label class="form-label"></label>
//                                     <a class="btn btn-primary" onclick="updateTareaNoImagen(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
//                                 </div>

//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">${data["nombre"]}</label>
//                                     <input type="text" id="tare${data["id_tarea"]}" class="form-control" value="${data["valor"]}">
//                                 </div>
//                             `);
//                         } else if (data.tipo == "L") {
//                             $("#taskCompleted").append(`

//                             <div class="col-lg-12 col-md-12">
//                             <input type="text" class="form-control" id="direccionCompleted${data["id_tarea"]}">
//                         </div>
//                             <div class="mb-3 col-lg-12">
//                                 <div id="mapTareaCompleted${data["id_tarea"]}" style="height:400px;width:100%;"></div>
//                             </div>
//                         `);
//                             initMapTareaCompleted(data["id_tarea"])
//                         }
//                     }
//                 });
//             } else {
//                 //console.log(returned["data"].length);
//                 returned["data"].forEach(function (data) {
//                     console.log(data.estado)
//                     if (data["estado"] == "C") {
//                         console.log("opción de actualización de la tarea")
//                         // $("#toDo").removeClass("active")
//                         // $("#completed").addClass("active")
//                         completadas = completadas + 1;
//                         if (data["tipo"] == "F") {
//                             $("#taskCompleted").append(`
//                             <div class="mb-3 col-lg-6 col-md-6">
//                                 <div class="d-flex align-items-center border border-light rounded p-2 mb-2">
//                                     <div class="flex-shrink-0 me-4">
//                                         <a onclick="abrirFotosTarea(${data["id_tarea"]},'active')" title="View Details">
//                                             <i class="mdi mdi-eye widget-icon rounded-circle"></i>
//                                         </a>
//                                     </div>
//                                     <div class="flex-grow-1">
//                                         <h5 class="fw-semibold my-0">${data["nombre"]}</h5>
//                                     </div>
//                                 </div>
//                             </div>
//                         `);
//                         } else if (data["tipo"] == "T") {
//                             $("#taskCompleted").append(`
//                             <div class="mb-3 col-lg-6">
//                                 <label class="form-label">${data["nombre"]}</label>
//                                 <div class="row">
//                                     <div class="col-lg-10 col-md-10">
//                                         <input type="text" class="form-control" disabled value="${data["valor"]}">
//                                     </div>
//                                     <div class="col-lg-2 col-md-10">
//                                         <a onclick="deleteTareaSinImagen(${data["id_tarea"]})" title="Delete Tasks">
//                                             <i class="mdi mdi-delete widget-icon rounded-circle"></i>
//                                         </a>
//                                     </div>
//                                 </div>
//                             </div>
//                         `);
//                         }
//                     } else if (data["estado"] == "A") {
//                         // $("#completed").removeClass("active")
//                         $("#toDo").addClass("active")
//                         hacer = hacer + 1;
//                         activeTab = "toDo";  // Marcar como activa la pestaña "Tarea por completar"

//                         if (data["id_hito"] == numero) {
//                             // if (data["id_hito"] == id_inspeccion) {
//                             //     $("#taskToDo").append(`
//                             //     <div class="mb-3 col-lg-8">
//                             //         <div>
//                             //             <div class="form-check" style="font-size:14px;">  
//                             //                 <input type = "radio" class = "form-check-input" id = "btn1" name = "optradio" checked>  
//                             //                 <label class = "form-check-label" for = "btn1"> Confirm </label>
//                             //             </div>  
//                             //             <div class="form-check" style="font-size:14px;">  
//                             //                 <input type = "radio" class = "form-check-input" id = "btn2" name = "optradio" >  
//                             //                 <label class = "form-check-label" for = "btn2"> Decline </label>  
//                             //             </div>   
//                             //             <div class="row mt-4">
//                             //                 <div class="col-lg-6">
//                             //                     <a id="btnGuardar" class="btn btn-primary " onclick="validarCheck(${data["id_tarea"]},${data["id_hito"]})">Confirm selection</a>
//                             //                 </div>
//                             //                 <div class="form-check mb-2 col-lg-6">
//                             //                     <input type="checkbox" class="form-check-input" id="checkEmail" checked="">
//                             //                     <label class="form-check-label" for="customCheckcolor1"> Send mail with selection? </label>
//                             //                 </div>
//                             //             </div>
//                             //         </div>
//                             //     </div>
//                             // `);
//                             // } else 
//                             if (data["tipo"] == "F") {
//                                 $("#taskToDo").append(`
//                                 <div class="mb-3 col-lg-12">
//                                     <label class="form-label"></label>
//                                     <a class="btn btn-primary" onclick="updateTask(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
//                                 </div>

//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">${data["nombre"]}</label>
//                                     <input type="file" id="tare${data["id_tarea"]}" name="tare${data["id_tarea"]}" multiple="multiple" class="form-control" accept="application/pdf">
//                                 </div>
//                             `);
//                             } else if (data["tipo"] == "T") {
//                                 $("#taskToDo").append(`

//                                 <div class="mb-3 col-lg-12">
//                                     <label class="form-label"></label>
//                                     <a class="btn btn-primary" onclick="updateTareaNoImagen(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
//                                 </div>

//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">${data["nombre"]}</label>
//                                     <input type="text" id="tare${data["id_tarea"]}" class="form-control">
//                                 </div>
//                             `);
//                             } else if (data["tipo"] == "P") {
//                                 $("#taskToDo").append(`

//                                 <div class="mb-3 col-lg-12">
//                                     <label class="form-label"></label>
//                                     <a class="btn btn-primary" onclick="updateTask(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
//                                 </div>

//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">${data["nombre"]}</label>
//                                     <input type="file" id="tare${data["id_tarea"]}" class="form-control" multiple="multiple" accept="image/*">
//                                 </div>
//                             `);
//                             } else if (data["tipo"] == "D") {
//                                 $("#taskToDo").append(`

//                                 <div class="mb-3 col-lg-12">
//                                     <label class="form-label"></label>
//                                     <a class="btn btn-primary" onclick="updateTareaNoImagen(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
//                                 </div>

//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">${data["nombre"]}</label>
//                                     <input type="datetime-local" id="tare${data["id_tarea"]}" class="form-control">
//                                 </div>
//                             `);
//                             } else if (data["tipo"] == "L") {

//                                 $("#taskToDo").append(`

//                                 <div class="mb-3 col-lg-12">
//                                     <label class="form-label"></label>
//                                     <a class="btn btn-primary" onclick="updateTareaUbicacion(${data["id_tarea"]},${data["id_hito"]}, '${data["nombre"]}')"> Guardar </a>
//                                 </div>
//                                 <div class="mb-3 col-lg-12">
//                                     <label class="form-label">Dirección de Ubicación del Chofer</label>
//                                     <input type="text" id="tare${data["id_tarea"]}-Direccion" class="form-control">
//                                 </div>
//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">Latitude</label>
//                                     <input type="text" id="tare${data["id_tarea"]}-Latitud" class="form-control">
//                                 </div>
//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">Longitude</label>
//                                     <input type="text" id="tare${data["id_tarea"]}-Longitud" class="form-control">
//                                 </div>
//                                 <div class="mb-3 col-lg-12">
//                                     <div id="mapTarea${data["id_tarea"]}" style="height:400px;width:100%;"></div>
//                                 </div>

//                             `);
//                                 initMapTarea(data.id_tarea)
//                             }
//                         } else {

//                             if (data["tipo"] == "F") {
//                                 $("#taskToDo").append(`
//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">${data["nombre"]}</label>
//                                     <input type="file" id="tare${data["id_tarea"]}" name="tare${data["id_tarea"]}" multiple="multiple" class="form-control" accept="image/*,.pdf">
//                                 </div>
//                             `);
//                             } else if (data["tipo"] == "T") {
//                                 $("#taskToDo").append(`
//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">${data["nombre"]}</label>
//                                     <input type="text" id="tare${data["id_tarea"]}" class="form-control" disabled>
//                                 </div>
//                             `);
//                             } else if (data["tipo"] == "L") {
//                                 $("#taskToDo").append(`

//                                 <div class="mb-3 col-lg-12">
//                                     <label class="form-label"></label>
//                                     <a class="btn btn-primary" onclick="updateTareaNoImagen(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
//                                 </div>

//                                 <div class="mb-3 col-lg-12">
//                                     <div id="mapTareaCompleted${data["id_tarea"]}" style="height:400px;width:100%;"></div>
//                                 </div>
//                             `);
//                                 initMapTareaCompleted(data["id_tarea"])
//                             } else if (data["tipo"] == "D") {
//                                 $("#taskToDo").append(`

//                                 <div class="mb-3 col-lg-12">
//                                     <label class="form-label"></label>
//                                     <a class="btn btn-primary" onclick="updateTareaNoImagen(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
//                                 </div>

//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">${data["nombre"]}</label>
//                                     <input type="datetime-local" id="tare${data["id_tarea"]}" class="form-control">
//                                 </div>
//                             `);
//                             } else if (data["tipo"] == "D") {
//                                 $("#taskToDo").append(`

//                                 <div class="mb-3 col-lg-12">
//                                     <label class="form-label"></label>
//                                     <a class="btn btn-primary" onclick="updateTareaNoImagen(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
//                                 </div>

//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">${data["nombre"]}</label>
//                                     <input type="datetime-local" id="tare${data["id_tarea"]}" class="form-control">
//                                 </div>
//                             `);
//                             } else if (data["tipo"] == "D") {
//                                 $("#taskToDo").append(`

//                                 <div class="mb-3 col-lg-12">
//                                     <label class="form-label"></label>
//                                     <a class="btn btn-primary" onclick="updateTareaNoImagen(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
//                                 </div>

//                                 <div class="mb-3 col-lg-6">
//                                     <label class="form-label">${data["nombre"]}</label>
//                                     <input type="datetime-local" id="tare${data["id_tarea"]}" class="form-control">
//                                 </div>
//                             `);
//                             }
//                         }
//                     }
//                 });
//             }

//             if (completadas == 0) {
//                 $("#taskCompleted").append(`
//                 <div class="mb-3 col-lg-12 text-center">
//                     <label class="form-label">No data</label>
//                 </div>
//             `);
//             }

//             if (hacer == 0) {
//                 $("#taskToDo").append(`
//                 <div class="mb-3 col-lg-12 text-center">
//                     <label class="form-label">No data</label>
//                 </div>
//             `);
//             }

//             tareas = returned["data"];
//         }
//     });
// }

function validarCheck(id_tarea, id_hito) {
    var elecc = "";
    if (document.getElementById("btn1").checked) {
        elecc = "true";
    } else if (document.getElementById("btn2").checked) {
        elecc = "false";
    }

    let checkCorreo = document.getElementById("checkEmail").checked;
    var id_hito_sgt;
    var id_correo;
    var i = 0;
    //console.log(hitos.length);
    for (i; i < hitos.length; i = i + 1) {
        if (id_hito == hitos[i]["id_hito"]) {
            if (i + 1 == hitos.length) {
                id_hito_sgt = '';
            } else {
                id_hito_sgt = hitos[i + 1]["id_hito"];
            }
            id_correo = hitos[i]["id_correo"];
        }

    }


    $.post('../api/example/transteiner/updateTareaInspeccion', {
        id_hito: id_hito,
        id_tarea: id_tarea,
        valor: elecc,
        id_proyecto: id_proyecto,
        id_lead: lead_id,
        id_correo: id_correo,
        checkCorreo: checkCorreo,
        id_hito_sgt: id_hito_sgt
    }, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            toastr.success("Updated data");
            cargarInicio();
        } else {
            SweetAlert("error", proyecto["msg"]);
        }
        //cargarInicio();
    });

}

/* UPDATE HITO PROJECT */
function update(campo, valor, id) {

    var val = $("#" + valor).val();
    let arr = val.split('/');
    let fecha_new = arr[2] + "-" + arr[0] + "-" + arr[1];

    $.post('../api/example/transteiner/updateHitoProject', {
        id_hito: id,
        campo: campo,
        valor: fecha_new,
    }, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            //SweetAlert("url_success", proyecto["msg"],"site_survey.php?id_site_survey="+id_survey); 
            toastr.success("Updated data");
            //cargarInicio();
        } else {
            SweetAlert("error", proyecto["msg"]);
        }
        //cargarInicio();
    });
}
/* UPDATE HITO PROJECT */

function deleteImageSurvey(image_id) {
    $.post('../api/example/transteiner/deleteImageSurvey', {
        image_id: image_id
    }, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            //SweetAlert("url_success", proyecto["msg"],"site_survey.php?id_site_survey="+id_survey); 
            toastr.success("Updated data");
            cargarInicio();
        } else {
            SweetAlert("error", proyecto["msg"]);
        }
        //cargarInicio();
    });
}

function notificaDeal() {
    $.post('../api/example/transteiner/notificaFinalProject', {
        id_lead: '140',
        id_proyecto: '72'
    }, function (returnedData) {
        proyecto = JSON.parse(returnedData);

    });
}

/* UPDATE IMAGEN TAREA */
function updateTask(id_tarea, id_hito) {


    const $inputArchivos = document.querySelector("#tare" + id_tarea)
    const archivosParaSubir = $inputArchivos.files

    if (!archivosParaSubir || !archivosParaSubir.length) {
        return;
    }

    for (var i = 0; i < archivosParaSubir.length; i++) {
        var fileSize = Math.round((archivosParaSubir[i].size / 1024));
        if (fileSize >= 10 * 1024) {
            SweetAlert("warning", "File too Big, please select a file less than 10mb.");
            return false;
        }
    }

    const formData = new FormData();
    for (const archivo of archivosParaSubir) {
        formData.append("archivos[]", archivo);
    }

    var id_hito_sgt;
    var id_sales;
    var id_correo;
    var j = 0;
    //console.log(hitos.length);
    for (j; j < hitos.length; j = j + 1) {
        if (id_hito == hitos[j]["id_hito"]) {
            if (j + 1 == hitos.length) {
                id_hito_sgt = '';
            } else {
                id_hito_sgt = hitos[j + 1]["id_hito"];
            }
            id_sales = hitos[j]["manager"];
            id_correo = hitos[j]["id_correo"];
        }

    }

    //console.log(id_tarea+" "+id_hito+" "+id_hito_sgt+" "+id_sales);

    $.ajax({
        type: 'POST',
        data: formData,
        url: 'cargar_imagenes.php',
        cache: false,
        contentType: false,
        processData: false,
        success: function (returnedImagen) {
            if (returnedImagen["response"] == "success") {
                $.post('../api/example/transteiner/updateTaskImage', {
                    imagen: returnedImagen["data"],
                    id_tarea: id_tarea,
                    id_hito: id_hito,
                    id_correo: id_correo,
                    id_lead: lead_id,
                    id_proyecto: id_proyecto,
                    id_hito_sgt: id_hito_sgt,
                    totalPorcentaje: totalPorcentaje
                }, function (returnedData) {
                    proyecto = JSON.parse(returnedData);

                    if (proyecto["error"] == false) {
                        toastr.success("Updated data");
                        cargarInicio();
                    } else {
                        SweetAlert("error", proyecto["msg"]);
                    }
                });
            } else {
                SweetAlert("error", "La imagen no es valida ingresa otra.");
            }
        }
    })
}
/* UPDATE IMAGEN TAREA */

/* UPDATE IMAGEN TAREA */
function updateTaskCompleted(id_tarea, id_hito) {


    const $inputArchivos = document.querySelector("#tare" + id_tarea)
    const archivosParaSubir = $inputArchivos.files

    if (!archivosParaSubir || !archivosParaSubir.length) {
        return;
    }

    for (var i = 0; i < archivosParaSubir.length; i++) {
        var fileSize = Math.round((archivosParaSubir[i].size / 1024));
        if (fileSize >= 10 * 1024) {
            SweetAlert("warning", "File too Big, please select a file less than 10mb.");
            return false;
        }
    }

    const formData = new FormData();
    for (const archivo of archivosParaSubir) {
        formData.append("archivos[]", archivo);
    }

    var id_hito_sgt;
    var id_sales;
    var id_correo;
    var j = 0;
    //console.log(hitos.length);
    for (j; j < hitos.length; j = j + 1) {
        if (id_hito == hitos[j]["id_hito"]) {
            if (j + 1 == hitos.length) {
                id_hito_sgt = '';
            } else {
                id_hito_sgt = hitos[j + 1]["id_hito"];
            }
            id_sales = hitos[j]["manager"];
            id_correo = hitos[j]["id_correo"];
        }

    }

    //console.log(id_tarea+" "+id_hito+" "+id_hito_sgt+" "+id_sales);

    $.ajax({
        type: 'POST',
        data: formData,
        url: 'cargar_imagenes.php',
        cache: false,
        contentType: false,
        processData: false,
        success: function (returnedImagen) {
            if (returnedImagen["response"] == "success") {
                $.post('../api/example/transteiner/updateTaskImageCompleted', {
                    imagen: returnedImagen["data"],
                    id_tarea: id_tarea,
                    id_hito: id_hito,
                    id_correo: id_correo,
                    id_lead: lead_id,
                    id_proyecto: id_proyecto,
                    id_hito_sgt: id_hito_sgt,
                    totalPorcentaje: totalPorcentaje
                }, function (returnedData) {
                    proyecto = JSON.parse(returnedData);

                    if (proyecto["error"] == false) {
                        toastr.success("Updated data");
                        cargarInicio();
                    } else {
                        SweetAlert("error", proyecto["msg"]);
                    }
                });
            } else {
                SweetAlert("error", "La imagen no es valida ingresa otra.");
            }
        }
    })
}
/* UPDATE IMAGEN TAREA */


/* UPDATE IMAGEN SIN COMPLETAR TAREA */
function updateNoTask(id_tarea, id_hito) {

    for (let j = 0; j < hitos.length; j = j + 1) {
        if (id_hito == hitos[j]["id_hito"]) {
            id_sales = hitos[j]["manager"];
            id_correo = hitos[j]["id_correo"];
        }
    }

    swal({
        title: "Transteiner",
        text: "¿Desea completar tarea?",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#eb9bb2",
        confirmButtonText: "Sí",
        cancelButtonText: 'No',
        closeOnConfirm: false,
        closeOnConfirm: true
    }, function () {

        $.post('../api/example/bluenergy/updateNoTask', {
            imagen: "",
            id_tarea: id_tarea,
            id_hito: id_hito,
            id_correo: id_correo,
            id_lead: lead_id,
            id_proyecto: id_proyecto
        }, function (returnedData) {
            proyecto = JSON.parse(returnedData);

            if (proyecto["error"] == false) {
                toastr.success("Updated data");
                cargarInicio();
            } else {
                SweetAlert("error", proyecto["msg"]);
            }
        });

    });
}
/* UPDATE IMAGEN SIN COMPLETAR TAREA */



/* UPDATE TAREAS NO IMAGENES */
function updateTareaNoImagen(id_tarea, id_hito) {



    var id_hito_sgt;
    var id_sales;
    var id_correo;
    var i = 0;
    //console.log(hitos.length);
    for (i; i < hitos.length; i = i + 1) {

        if (id_hito == hitos[i]["id_hito"]) {
            if (i + 1 == hitos.length) {
                id_hito_sgt = '';
            } else {
                id_hito_sgt = hitos[i + 1]["id_hito"];
            }
            id_sales = hitos[i]["manager"];
            id_correo = hitos[i]["id_correo"];
        }

    }

    //console.log(id_tarea+" "+id_hito+" "+id_hito_sgt+" "+id_sales);
    var val = $("#tare" + id_tarea).val();
    if (val != '') {
        $.post('../api/example/transteiner/updateTareaNoImagen', {
            id_tarea: id_tarea,
            valor: val,
            id_hito: id_hito,
            id_correo: id_correo,
            id_lead: lead_id,
            id_proyecto: id_proyecto,
            id_hito_sgt: id_hito_sgt,
            totalPorcentaje: totalPorcentaje
        }, function (returnedData) {
            proyecto = JSON.parse(returnedData);
            if (proyecto["error"] == false) {
                toastr.success("Updated data");
                cargarInicio();
            } else {
                SweetAlert("error", proyecto["msg"]);
            }
        });
    }
}
/* UPDATE TAREAS NO IMAGENES */

/* UPDATE TAREAS NO IMAGENES */
function updateTareaNoImagenCompleted(id_tarea, id_hito) {


    var id_hito_sgt;
    var id_sales;
    var id_correo;
    var i = 0;
    //console.log(hitos.length);
    for (i; i < hitos.length; i = i + 1) {

        if (id_hito == hitos[i]["id_hito"]) {
            if (i + 1 == hitos.length) {
                id_hito_sgt = '';
            } else {
                id_hito_sgt = hitos[i + 1]["id_hito"];
            }
            id_sales = hitos[i]["manager"];
            id_correo = hitos[i]["id_correo"];
        }

    }

    //console.log(id_tarea+" "+id_hito+" "+id_hito_sgt+" "+id_sales);
    var val = $("#tare" + id_tarea).val();
    if (val != '') {

        $.post('../api/example/transteiner/updateTareaNoImagenCompleted', {
            id_tarea: id_tarea,
            valor: val,
            id_hito: id_hito,
            id_correo: id_correo,
            id_lead: lead_id,
            id_proyecto: id_proyecto,
            id_hito_sgt: id_hito_sgt,
            totalPorcentaje: totalPorcentaje
        }, function (returnedData) {
            proyecto = JSON.parse(returnedData);
            if (proyecto["error"] == false) {
                toastr.success("Updated data");
                cargarInicio();
            } else {
                SweetAlert("error", proyecto["msg"]);
            }
        });
    }
}
/* UPDATE TAREAS NO IMAGENES */

/* UPDATE TAREAS UBICACION */
function updateTareaUbicacion(id_tarea, id_hito, nameHito) {

    var id_hito_sgt;
    var id_sales;
    var id_correo;
    var i = 0;
    //console.log(hitos.length);
    for (i; i < hitos.length; i = i + 1) {

        if (id_hito == hitos[i]["id_hito"]) {
            if (i + 1 == hitos.length) {
                id_hito_sgt = '';
            } else {
                id_hito_sgt = hitos[i + 1]["id_hito"];
            }
            id_sales = hitos[i]["manager"];
            id_correo = hitos[i]["id_correo"];
        }

    }
    //console.log(id_tarea+" "+id_hito+" "+id_hito_sgt+" "+id_sales);
    var direccion = $("#tare" + id_tarea + "-Direccion").val();
    var latitud = $("#tare" + id_tarea + "-Latitud").val();
    var longitud = $("#tare" + id_tarea + "-Longitud").val();

    if (direccion != '') {

        $.post('../api/example/transteiner/updateTareaLocation', {
            id_tarea: id_tarea,
            valor: "",
            id_hito: id_hito,
            id_correo: id_correo,
            id_lead: lead_id,
            id_proyecto: id_proyecto,
            id_hito_sgt: id_hito_sgt,
            totalPorcentaje: totalPorcentaje,
            direccion: direccion,
            latitude: latitud,
            longitude: longitud,
            nameHito: nameHito
        }, function (returnedData) {
            proyecto = JSON.parse(returnedData);
            if (proyecto["error"] == false) {
                toastr.success("Updated data");
                cargarInicio();
            } else {
                SweetAlert("error", proyecto["msg"]);
            }
        });
    }
}

function updateTareaUbicacionCompleted(id_tarea, id_hito, nameHito) {

    var id_hito_sgt;
    var id_sales;
    var id_correo;
    var i = 0;
    //console.log(hitos.length);
    for (i; i < hitos.length; i = i + 1) {

        if (id_hito == hitos[i]["id_hito"]) {
            if (i + 1 == hitos.length) {
                id_hito_sgt = '';
            } else {
                id_hito_sgt = hitos[i + 1]["id_hito"];
            }
            id_sales = hitos[i]["manager"];
            id_correo = hitos[i]["id_correo"];
        }

    }
    //console.log(id_tarea+" "+id_hito+" "+id_hito_sgt+" "+id_sales);
    var direccion = $("#tare" + id_tarea + "-Direccion").val();
    var latitud = $("#tare" + id_tarea + "-Latitud").val();
    var longitud = $("#tare" + id_tarea + "-Longitud").val();

    if (direccion != '') {

        $.post('../api/example/transteiner/updateTareaLocationCompleted', {
            id_tarea: id_tarea,
            valor: "",
            id_hito: id_hito,
            id_correo: id_correo,
            id_lead: lead_id,
            id_proyecto: id_proyecto,
            id_hito_sgt: id_hito_sgt,
            totalPorcentaje: totalPorcentaje,
            direccion: direccion,
            latitude: latitud,
            longitude: longitud,
            nameHito: nameHito
        }, function (returnedData) {
            proyecto = JSON.parse(returnedData);
            if (proyecto["error"] == false) {
                toastr.success("Updated data");
                cargarInicio();
            } else {
                SweetAlert("error", proyecto["msg"]);
            }
        });
    }
}
/* UPDATE TAREAS NO IMAGENES */

function abrirFotosTarea(id, cond, type) {

    $("#alert").text("");
    $("#alert").append(`
        <button id="modal" type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bs-example-modal-lg" data-bs-whatever="@mdo" style="display:none;">Open modal for @mdo</button>
        <div class="modal fade" id="bs-example-modal-lg" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="myLargeModalLabel">Files</h4>
                        <button id="modalClose" type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!--div class="card-body row" id="galeria"-->
                        <div class=" portfolio-container " id="galeria">

                        </div>
                    </div>
                </div>
            </div>
        </div>
    `);
    if (tareas.length > 0) {
        if (cond == "complete") {
            tareas.forEach(function (data) {
                if (data["id_tarea"] == id) {
                    data["imagenes"].forEach(function (dat) {
                        if (dat["image"].split(".").pop() == 'pdf') {
                            $("#galeria").append(`
                                <!--div class='col-lg-4 col-md-6 col-sm-6' align='center'>
                                    <img src='${dat["image"]}'style='width:200px;height:150px;'>
                                    <br />
                                </!--div-->
                                <div class='portfolio-box' align='center'>
                                    <iframe
                                        id="inlineFrameExample"
                                        title="Documento Transteiner"
                                        width="300"
                                        height="200"
                                        src="${dat["image"]}">
                                    </iframe>
                                    <br />
                                    <div class="portfolio-layer">
                                        <a href="${dat["image"]}" target="_blank"><i class="mdi mdi-eye widget-icon rounded-circle efectoIcon"></i></a>
                                        <a href="${dat["image"]}" download><i class="ri-download-2-line widget-icon rounded-circle efectoIcon"></i></a>
                                        <a onclick="deleteTareaImagen(${dat["image_id"]},${id})"><i class="mdi mdi-delete widget-icon rounded-circle efectoIcon"></i></a>
                                    </div>
                                </div>
                            `);
                        } else {
                            $("#galeria").append(`
                                <!--div class='col-lg-4 col-md-6 col-sm-6' align='center'>
                                    <img src='${dat["image"]}'style='width:200px;height:150px;'>
                                    <br />
                                </!--div-->
                                <div class='portfolio-box' align='center'>
                                    <img src='${dat["image"]}'>
                                    <br />
                                    <div class="portfolio-layer">
                                        <a href="${dat["image"]}" target="_blank"><i class="mdi mdi-eye widget-icon rounded-circle efectoIcon"></i></a>
                                        <a href="${dat["image"]}" download><i class="ri-download-2-line widget-icon rounded-circle efectoIcon"></i></a>
                                        <a onclick="deleteTareaImagen(${dat["image_id"]},${id})"><i class="mdi mdi-delete widget-icon rounded-circle efectoIcon"></i></a>
                                    </div>
                                </div>
                            `);
                        }
                    });
                }
            });
        } else {
            tareas.forEach(function (data) {
                if (data["id_tarea"] == id) {
                    data["imagenes"].forEach(function (dat) {
                        /*$("#galeria").append(`
                            <div class='col-lg-4 col-md-6 col-sm-6' align='center'>
                                <img src='${dat["image"]}'style='width:200px;height:150px;'>
                                <div  align='center'><br />
                                    <a onclick="deleteTareaImagen(${dat["image_id"]},${id})" class='btn btn-primary3' ><i class='fa fa-trash'></i>Delete</a>
                                </div>
                                <br />
                            </div>
                        `);*/
                        if (dat["image"].split(".").pop() == 'pdf') {
                            $("#galeria").append(`
                                <!--div class='col-lg-4 col-md-6 col-sm-6' align='center'>
                                    <img src='${dat["image"]}'style='width:200px;height:150px;'>
                                    <br />
                                </!--div-->
                                <div class='portfolio-box' align='center'>
                                    <img src="../img/pdf.png" style="width:150px;height:150px;text-align: center;margin: 0 auto; padding:1px;"></img>
                                    <br />
                                    <div class="portfolio-layer">
                                        <a href="${dat["image"]}" target="_blank"><i class="mdi mdi-eye widget-icon rounded-circle efectoIcon"></i></a>
                                        <a href="${dat["image"]}" download><i class="ri-download-2-line widget-icon rounded-circle efectoIcon"></i></a>
                                        <a onclick="deleteTareaImagen(${dat["image_id"]},${id})"><i class="mdi mdi-delete widget-icon rounded-circle efectoIcon"></i></a>
                                    </div>
                                </div>
                            `);
                        } else {
                            $("#galeria").append(`
                                <!--div class='col-lg-4 col-md-6 col-sm-6' align='center'>
                                    <img src='${dat["image"]}'style='width:200px;height:150px;'>
                                    <br />
                                </!--div-->
                                <div class='portfolio-box' align='center'>
                                    <img src='${dat["image"]}'>
                                    <br />
                                    <div class="portfolio-layer">
                                        <a href="${dat["image"]}" target="_blank"><i class="mdi mdi-eye widget-icon rounded-circle efectoIcon"></i></a>
                                        <a href="${dat["image"]}" download><i class="ri-download-2-line widget-icon rounded-circle efectoIcon"></i></a>
                                        <a onclick="deleteTareaImagen(${dat["image_id"]},${id})"><i class="mdi mdi-delete widget-icon rounded-circle efectoIcon"></i></a>
                                    </div>
                                </div>
                            `);
                        }
                    });
                }
            });
        }
        $("#modal").click();
    } else {
        SweetAlert("error", "No data.");
    }
}

/* eliminar imagenes tarea */
function deleteTareaImagen(id, id_tarea) {
    swal({
        title: "Transteiner",
        text: "¿Está seguro que desea eliminar la imagen?",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#eb9bb2",
        confirmButtonText: "Yes",
        cancelButtonText: 'No',
        closeOnConfirm: false,
        closeOnConfirm: true
    }, function () {
        $.post('../api/example/bluenergy/deleteImagenesTarea', {
            id_image_tarea: id,
            id_tarea: id_tarea
        }, function (returnedData) {
            proyecto = JSON.parse(returnedData);
            if (proyecto["error"] == false) {
                document.getElementById('modalClose').click();
                toastr.success("Updated data");
                cargarInicio();
            } else {
                SweetAlert("error", proyecto["msg"]);
            }
        });
    });
}
/* eliminar imagenes tarea */


/* ELIMINAR ARCHIVO SUBIDO POR EL CLIENTE */
function deleteIMG(id_chat) {
    swal({
        title: "Transteiner",
        text: "¿Está seguro que desea eliminar la imagen?",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#eb9bb2",
        confirmButtonText: "Yes",
        cancelButtonText: 'No',
        closeOnConfirm: false,
        closeOnConfirm: true
    }, function () {
        $.post('../api/example/bluenergy/deleteImagenesChat', {
            id_chat: id_chat,
        }, function (returnedData) {
            proyecto = JSON.parse(returnedData);
            if (proyecto["error"] == false) {
                //document.getElementById('modalClose').click();
                //toastr.success("Updated data");
                cargarInicio();
            } else {
                SweetAlert("error", proyecto["msg"]);
            }
        });
    });
}
/* ELIMINAR ARCHIVO SUBIDO POR EL CLIENTE */




/* eliminar imagenes tarea */
function deleteTareaSinImagen(id_tarea) {
    swal({
        title: "Transteiner",
        text: "¿Está seguro que desea eliminar la tarea?",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#eb9bb2",
        confirmButtonText: "Yes",
        cancelButtonText: 'No',
        closeOnConfirm: false,
        closeOnConfirm: true
    }, function () {
        $.post('../api/example/bluenergy/deleteTareaSinImagen', {
            id_tarea: id_tarea
        }, function (returnedData) {
            proyecto = JSON.parse(returnedData);
            if (proyecto["error"] == false) {
                toastr.success("Updated data");
                cargarInicio();
            } else {
                SweetAlert("error", proyecto["msg"]);
            }
        });
    });
}
/* eliminar imagenes tarea */


/* DESGLOSE DE OFERTA */
function dealBreakdown(id_lead) {

    $("#grossCost").append(``);
    $("#grossPPW").append(``);
    $("#discounts").append(``);
    $("#dealerFees").append(``);
    $("#addersCost").append(``);
    $("#addersTotal").append(``);
    $("#netCost").append(``);
    $("#netPPW").append(``);

    $.get('../api/example2/bluenergy/getListDesigns/' + id_lead, {}, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        //console.log(proyecto);
        data = JSON.parse(proyecto["data"]);
        //console.log(data);

        if (proyecto["error"] == false) {

            if (data["designs"]) {
                //si hay diseños para ese proyecto
                if (data["designs"].length != 0) {
                    data["designs"].forEach(function (member) {
                        $("#0").remove();
                        $("#size").append(`<strong id="0"> ${member["system_size_stc"]} kW</strong>`);


                        $.get('../api/example2/bluenergy/getRetrieveDesignPricing/' + member["id"], {}, function (returnedData) {
                            proyecto = JSON.parse(returnedData);
                            data = JSON.parse(proyecto["data"]);
                            //console.log(data);


                            if (proyecto["error"] == false) {
                                //<strong id="lender"> </strong>


                                $("#2").remove();
                                $("#grossPPW").append(`<strong id="2">$${data["pricing"]["price_per_watt"]}</strong>`);

                                $("#4").remove();
                                $("#dealerFees").append(`<strong id="4">$0,00</strong>`);

                                $("#5").remove();
                                $("#addersCost").append(`<strong id="5">$${data["pricing"]["system_cost"]}</strong>`);

                                $("#6").remove();
                                $("#netPPW").append(`<strong id="6">$${data["pricing"]["price_per_watt"]}</strong>`);


                                //agregar adders
                                if (data["pricing"]["adders"].length) {
                                    $("#adders").text("");
                                    data["pricing"]["adders"].forEach(function (cost) {
                                        //$("#9").remove();
                                        $("#adders").append(`<p class="text-muted mt-2 font-14" id="9" >${cost["adder_name"]}: <strong > $${cost["adder_value"]} </strong></p>`);
                                    });
                                }

                                if (data["pricing"]["system_cost_breakdown"].length) {
                                    data["pricing"]["system_cost_breakdown"].forEach(function (cost) {

                                        if (cost["item_type"] == "base_cost") {
                                            $("#1").remove();
                                            $("#grossCost").append(`<strong id="1">$${cost["item_cost"]}</strong>`);
                                        }
                                        if (cost["item_type"] == "incentives") {
                                            $("#3").remove();
                                            $("#discounts").append(`<strong id="3">$${cost["item_cost"]}</strong>`);
                                        }
                                        if (cost["item_type"] == "adders_without_discounts") { //"adders_without_discounts"
                                            $("#7").remove();
                                            $("#addersTotal").append(`<strong id="7">$${cost["item_cost"]}</strong>`);
                                            $("#8").remove();
                                            $("#netCost").append(`<strong id="8">$${cost["cumulative_cost"]}</strong>`);
                                        }
                                    });
                                }


                                if (data["pricing"]["line_items"]) {
                                    if (data["pricing"]["line_items"].length) {
                                        $("#itemsLine").remove();
                                        $("#Cardcollapse1").append(`                                            
                                        <div class="card-body mb-0" id="itemsLine">
                                        </div>
                                    `);

                                        var precio = 0;
                                        var precioTotal = 0;

                                        data["pricing"]["line_items"].forEach(function (line_items) {

                                            if (line_items["price"] != null) {
                                                precio = line_items["price"];
                                            } else {
                                                precio = 0;
                                            }

                                            precioTotal = precioTotal + precio;

                                            $("#itemsLine").append(`                                            
                                            <p class="text-muted mt-2 font-14"> ${line_items["name"]} ($0 ppw):  <strong>$${precio} </strong></p>
                                        `);
                                        });

                                        $("#itemsLine").append(`                                            
                                        <p class="text-muted mt-2 font-14">Total: <strong>$${precioTotal} </strong></p>
                                    `);

                                    }
                                }

                                //rembolso
                                $("#10").remove();
                                $("#totalCredit").append(`<strong id="10">$${data["pricing"]["system_cost"]}</strong>`);

                                $("#11").remove();
                                $("#federalCredit").append(`<strong id="11">$${data["pricing"]["system_cost"]}</strong>`);

                                /*
                                //si hay diseños para ese proyecto
                                if(data["web_proposal"]["url_expired"] == false && data["web_proposal"]["url"] != null){
                                    window.open(data["web_proposal"]["url"], '_blank');
                                }else{
                                    SweetAlert("error", "The design has not been created yet"); 
                                }
                                */
                            }
                        });

                        //financiamiento

                        $.get('../api/example2/bluenergy/getListFinancings/' + member["id"], {}, function (returnedData) {
                            proyecto = JSON.parse(returnedData);
                            data = JSON.parse(proyecto["data"]);
                            //console.log(data);

                            if (proyecto["error"] == false) {
                                //data["financings"].forEach(function (financings) {
                                $("#12").remove();
                                let indice = data["financings"][0]["name"].indexOf(" ");
                                let extraida = data["financings"][0]["name"].substring(0, indice);
                                $("#lender").append(`<strong id="12">${extraida}</strong>`);

                                $("#13").remove();
                                $("#financingOption").append(`<strong id="13">${data["financings"][0]["financing_option"]}</strong>`);

                                $("#nameLender").remove();
                                $("#lenderC").append(`<strong id="nameLender"><i class="ri-bank-line text-info"></i>${extraida}: </strong>`);
                                //});

                                $.get('../api/example2/bluenergy/getRetrieveFinancing/' + member["id"] + '&' + data["financings"][0]["id"], {}, function (returnedData) {
                                    proyecto = JSON.parse(returnedData);
                                    data = JSON.parse(proyecto["data"]);
                                    //console.log(data);

                                    if (proyecto["error"] == false) {
                                        if (data["financing"]["loans"]) {
                                            if (data["financing"]["loans"].length != 0) {
                                                $("#14").remove();
                                                $("#tern").append(`<strong id="14">${data["financing"]["loans"][0]["duration_months"] / 12} yr</strong>`);

                                                if (data["financing"]["loans"][0]["periods"].length != 0) {
                                                    data["financing"]["loans"][0]["periods"].forEach(function (financings) {
                                                        $("#15").remove();
                                                        $("#apr").append(`<strong id="15"> ${financings["interest_rate"]} %</strong>`);
                                                    });
                                                }
                                            }
                                        }
                                    }
                                });

                            }
                        });


                    });

                } else {
                    //SweetAlert("error", "The financings has not been created yet");
                }

            }


        }
    });

}
/* DESGLOSE DE OFERTA */


function proposal(id_lead) {
    $.get('../api/example2/bluenergy/getListDesigns/' + id_lead, {}, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        //console.log(proyecto);

        data = JSON.parse(proyecto["data"]);
        //console.log(data);

        if (proyecto["error"] == false) {
            //si hay diseños para ese proyecto
            if (data["designs"].length != 0) {
                data["designs"].forEach(function (member) {
                    //traer la url del diseño
                    $.get('../api/example2/bluenergy/getWebProposal/' + member["id"], {}, function (returnedData) {
                        proyecto = JSON.parse(returnedData);
                        data = JSON.parse(proyecto["data"]);
                        //console.log(data);

                        if (proyecto["error"] == false) {
                            //si hay diseños para ese proyecto
                            if (data["web_proposal"]["url_expired"] == false && data["web_proposal"]["url"] != null) {
                                window.open(data["web_proposal"]["url"], '_blank');
                            } else {

                                $.get('../api/example2/bluenergy/getGenerateWebProposal/' + member["id"], {}, function (returnedData) {
                                    proyecto = JSON.parse(returnedData);
                                    data2 = JSON.parse(proyecto["data"]);
                                    //console.log(data2);

                                    if (proyecto["error"] == false) {
                                        if (data2["web_proposal"]["url"] != null) {
                                            window.open(data2["web_proposal"]["url"], '_blank');
                                        }
                                    }
                                });
                            }
                        }
                    });
                });
            } else {
                SweetAlert("error", "The design has not been created yet");
            }
        }
    });
}

function guardarNote(id_hito, nombre) {
    //console.log(id_hito+"  "+nombre+"  "+$("#textarea").val()+"  "+$("#stimatedDate").val()+"  "+$("#hora").val());
    var checkCalendar;
    if ($('#checkCalendario').prop('checked')) {
        checkCalendar = "general";
    } else {
        checkCalendar = "";
    }
    var id_installer;
    if ($("#usuario_installer").val()) {
        id_installer = $("#usuario_installer").val();
    } else {
        id_installer = '';
    }

    var val = $("#stimatedDate").val();
    let arr = val.split('/');
    let fecha_new = arr[2] + "-" + arr[0] + "-" + arr[1];

    //console.log(id_installer);
    $.post('../api/example/bluenergy/insertarEvento', {
        id_hito: id_hito,
        nombre: nombre,
        area: $("#textarea").val(),
        fecha: fecha_new,
        hora: $("#hora").val(),
        checkCalendar: checkCalendar,
        id_installer: id_installer,
        correo_lead: correo_lead
    }, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            SweetAlert("url_success", proyecto["msg"], "seguimiento_proyecto.php?id_proyecto=" + id_proyecto);
        }
        //data2=JSON.parse(proyecto["data"]);
        //console.log(data2);
    });
}

function calendar() {
    window.location.href = "calendario.php?id_proyecto=" + id_proyecto;
}

function completarProyect() {
    //console.log(correo_lead);
    //console.log(user_lead);
    $.post('../api/example/transteiner/completarProyect', {
        id_proyecto: id_proyecto,
    }, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            // SweetAlert("url_success", proyecto["msg"],"seguimiento_proyecto.php?id_proyecto="+id_proyecto);

            cargarInicio()
            toastr.success("Proyecto completado")
        }
    });
}

function guardarMensaje(tipo) {
    var id_usuario = $("#usuarioID").val();
    var mensaje = $("#mensaje").val();

    if (mensaje != "") {
        $.post('../api/example/transteiner/guardarMensaje', {
            id_proyecto: id_proyecto,
            id_usuario: id_usuario,
            mensaje: mensaje,
            tipo: tipo,
            tipo_mensaje: 'T'
        }, function (returnedData) {
            proyecto = JSON.parse(returnedData);
            if (proyecto["error"] == false) {
                //$("#contenedorSent").remove();
                $("#mensaje").val("");
                toastr.success("Mensaje Enviado.");

                $("#taskNotes").append(`
                <div class="d-flex mt-3">
                    <div class="w-100">
                        <h5 class="mt-0">You <small class="text-muted float-end">now</small></h5>
                        ${mensaje}
                        <br/>
                    </div>
                </div>
                `);

                /*
                $("#taskNotes").append(`
                <div class="border rounded mt-4" id="contenedorSent">                                 
                    <textarea id="mensaje" rows="3" class="form-control border-0 resize-none" placeholder="You comment..."></textarea>
                    <div class="p-2 bg-light d-flex justify-content-between align-items-center">
                        <button type="submit" class="btn btn-sm btn-success text-right" onclick="guardarMensaje('C')"><i class='uil uil-message me-1'></i>Send to client</button>
                        <button type="submit" class="btn btn-sm btn-success text-right" onclick="guardarMensaje('G')"><i class='uil uil-message me-1'></i>Send to group</button>
                    </div>
                </div> 
                `);
                */
                //SweetAlert("url_success", proyecto["msg"],"install_tracker.php?id_proyecto="+id_proyecto);
            }
        });
    }
}

function pintarManager() {
    $("#alert").text("");
    $("#alert").append(`
        <button id="modal" type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bs-example-modal-lg" data-bs-whatever="@mdo" style="display:none;">Open modal for @mdo</button>
        <div class="modal fade" id="bs-example-modal-lg" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="myLargeModalLabel">Project Manager</h4>
                        <button id="modalClose" type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="mb-3 col-md-12">
                                <label for="salutation" class="form-label">Select Manager</label>
                                <select id="manag" class="form-select">
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-sm btn-primary text-right" onclick="saveManager()">Save</button>
                    </div>
                </div>
            </div>
        </div>
    `);
    $.get('../api/example/bluenergy/getAllUsers', function (returnedData) {
        proyecto = JSON.parse(returnedData);

        if (proyecto["error"] == false) {
            $("#manag").text("");
            proyecto["users"].forEach(function (member) {
                $("#manag").append(`
                    <option value="${member["id_usuario"]}">${member["nombres"]} ${member["apellidos"]}</option>
                `);
            });
        }
    });
    $("#modal").click();
}

function saveManager() {

    $.post('../api/example/bluenergy/updateManagerProject', {
        id_proyecto: id_proyecto,
        manager: $("#manag").val()
    }, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            SweetAlert("url_success", proyecto["msg"], "install_tracker.php?id_proyecto=" + id_proyecto);
        }
    });
}

// function initMap(latitude, longitude, latitudeCliente, longitudeCliente) {
//     var locationA = { lat: parseFloat(latitude), lng: parseFloat(longitude) }; // Coordenadas de ejemplo
//     //var locationB = { lat: parseFloat(latitudeCliente), lng: parseFloat(longitudeCliente) }; // Coordenadas de ejemplo
//     new google.maps.Map(document.getElementById('map'), {
//         zoom: 14,
//         center: locationA
//     });
//     // directionsService = new google.maps.DirectionsService();
//     // directionsDisplay = new google.maps.DirectionsRenderer();

//     // directionsDisplay.setMap(map);

//     new google.maps.Marker({
//         position: locationA,
//         map: map,
//         title: 'Punto A'
//     });

//     // const markerB = new google.maps.Marker({
//     //     position: locationB,
//     //     map: map,
//     //     title: 'Punto B'
//     // });

//     // // Actualizar la posición del marcador regularmente
//     // //setInterval(obtenerUbicacionDelServidor, 2000); // 5 segundos 

//     // calculateAndDisplayRoute(directionsService, directionsDisplay, locationA, locationB);


// }

function initMapTarea(id_tarea) {

    navigator.geolocation.getCurrentPosition((position) => {
        let lat = position.coords.latitude;
        let long = position.coords.longitude;

        let latitude = position.coords.latitude;
        let longitude = position.coords.longitude;


        document.getElementById("tare" + id_tarea + "-Latitud").value = latitude;
        document.getElementById("tare" + id_tarea + "-Longitud").value = longitude;

        var locationA = { lat: parseFloat(latitude), lng: parseFloat(longitude) }; // Coordenadas de ejemplo
        mapTarea = new google.maps.Map(document.getElementById('mapTarea' + id_tarea), {
            zoom: 14,
            center: locationA
        });

        // // directionsDisplay.setMap(mapTarea);

        new google.maps.Marker({
            position: locationA,
            map: map,
            title: 'Punto A'
        });


        getAddress(latitude, longitude, id_tarea);



    });

    // if (navigator.geolocation) {
    //     navigator.geolocation.getCurrentPosition(showPosition, showError);
    // } else {
    //     console.log("La geolocalización no es soportada por este navegador.")
    // }
    // var locationA = { lat: parseFloat(-2.054699991828566), lng: parseFloat(-79.87847581209782) }; // Coordenadas de ejemplo
    // mapTarea = new google.maps.Map(document.getElementById('mapTarea' + id_tarea), {
    //     zoom: 14,
    //     center: locationA
    // });

    // // // directionsDisplay.setMap(mapTarea);

    // const markerA = new google.maps.Marker({
    //     position: locationA,
    //     map: map,
    //     title: 'Punto A'
    // });


    // Actualizar la posición del marcador regularmente
    //setInterval(obtenerUbicacionDelServidor, 2000); // 5 segundos 

}

function initMapTareaCompleted(id_tarea) {

    $.post("../api/example/transteiner/getTareaCompletedLocation", { id_tarea: id_tarea }, function (returnedData) {
        returned = JSON.parse(returnedData)
        if (returned.error == false) {
            $("#direccionCompleted" + id_tarea).val(returned.data.direccion)
            $("#latitudCompleted" + id_tarea).val(returned.data.latitude)
            $("#longitudCompleted" + id_tarea).val(returned.data.longitude)
            var locationA = { lat: parseFloat(returned.data.latitude), lng: parseFloat(returned.data.longitude) }; // Coordenadas de ejemplo
            mapTarea = new google.maps.Map(document.getElementById('mapTareaCompleted' + id_tarea), {
                zoom: 14,
                center: locationA
            });

            // // directionsDisplay.setMap(mapTarea);

            const markerA = new google.maps.Marker({
                position: locationA,
                map: map,
                title: 'Punto A'
            });
        } else {
            navigator.geolocation.getCurrentPosition((position) => {
                let lat = position.coords.latitude;
                let long = position.coords.longitude;

                let latitude = position.coords.latitude;
                let longitude = position.coords.longitude;


                $("#latitudCompleted" + id_tarea).val(latitude)
                $("#longitudCompleted" + id_tarea).val(longitude)

                var locationA = { lat: parseFloat(latitude), lng: parseFloat(longitude) }; // Coordenadas de ejemplo
                mapTarea = new google.maps.Map(document.getElementById('mapTareaCompleted' + id_tarea), {
                    zoom: 14,
                    center: locationA
                });

                // // directionsDisplay.setMap(mapTarea);

                new google.maps.Marker({
                    position: locationA,
                    map: map,
                    title: 'Punto A'
                });


                getAddressCompleted(latitude, longitude, id_tarea);

            })
        }
    })
    // Actualizar la posición del marcador regularmente
    //setInterval(obtenerUbicacionDelServidor, 2000); // 5 segundos 

}
function getLocation() {

}

function showPosition(position) {

}

function showError(error) {
    switch (error.code) {
        case error.PERMISSION_DENIED:
            break;
        case error.POSITION_UNAVAILABLE:

            break;
        case error.TIMEOUT:
            document.getElementById("tarea" + id_tarea + "-Direccion").value = "La solicitud para obtener la ubicación ha caducado.";
            break;
        case error.UNKNOWN_ERROR:
            document.getElementById("tarea" + id_tarea + "-Direccion").value = "Un error desconocido ocurrió.";
            break;
    }
}

function getAddress(lat, lng, id_tarea) {
    const apiKey = 'AIzaSyAO-o5grVvaS5wwq6CFZ3-VBOMBzSclCEg';
    fetch(`https://maps.googleapis.com/maps/api/geocode/json?latlng=${lat},${lng}&key=${apiKey}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'OK') {
                let address = data.results[0].formatted_address;
                document.getElementById("tare" + id_tarea + "-Direccion").value = address;
                $("#direccionCompleted" + id_tarea).val(address)

            } else {
            }
        })
        .catch(error => {
            console.error('Error al obtener la dirección:', error);
            
        });
}

function getAddressCompleted(lat, lng, id_tarea) {

    const apiKey = 'AIzaSyAO-o5grVvaS5wwq6CFZ3-VBOMBzSclCEg';
    fetch(`https://maps.googleapis.com/maps/api/geocode/json?latlng=${lat},${lng}&key=${apiKey}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'OK') {
                let address = data.results[0].formatted_address;
                $("#direccionCompleted" + id_tarea).val(address)

            } else {
            }
        })
        .catch(error => {
            console.error('Error al obtener la dirección:', error);
        });
}

function calculateAndDisplayRoute(directionsService, directionsDisplay, locationA, locationB) {
    directionsService.route({
        origin: locationA,
        destination: locationB,
        travelMode: 'DRIVING'
    }, function (response, status) {
        if (status === 'OK') {
            directionsDisplay.setDirections(response);
        }
    });
}
// -2.0837079025003287, -79.94560537140244
// -2.0983497341188713, -79.89127165161581
function obtenerUbicacionDelServidor() {
    $.post("../api/example/transteiner/getUbicacionChofer/", { proyecto: $("#id_proyecto").val() }, function (returnedData) {
        ubicacion = JSON.parse(returnedData)

        if (ubicacion.error == false) {
            const nuevaPosicion = new google.maps.LatLng(parseFloat(ubicacion["data"][0]["latitude"]), parseFloat(ubicacion["data"][0]["longitude"]));

            if (ubicacion["data"][0]["locationPartida"] == "I" && ubicacion["data"][0]["locationLlegada"] == "A" && ubicacion["data"][0]["locationTerminal"] == "A") {
                $.post("../api/example/transteiner/obtenerProyectoById/", { proyecto: $("#id_proyecto").val() }, function (returnedData) {
                    partida = JSON.parse(returnedData)

                    if (partida.error == false) {
                        const punto_partida = new google.maps.LatLng(parseFloat(partida["data"][0]["latitud_partida"]), parseFloat(partida["data"][0]["longitud_partida"]));
                        if (google.maps.geometry.spherical.computeDistanceBetween(punto_partida, nuevaPosicion) <= 500) {
                            console.log("El punto está dentro del círculo.");
                        } else {
                            cambiarEstado("S", "A", "A", "El chofer está fuera del punto de partida");
                        }
                    }
                })
            } else if (ubicacion["data"][0]["locationPartida"] == "S" && ubicacion["data"][0]["locationLlegada"] == "A" && ubicacion["data"][0]["locationTerminal"] == "A") {
                $.post("../api/example/transteiner/obtenerProyectoById/", { proyecto: $("#id_proyecto").val() }, function (returnedData) {
                    partida = JSON.parse(returnedData)
                    console.log("PUNTO DE LLEGADA ESPERANDO A INGRESAR AL PUNTO DE LLEGADA")
                    if (partida.error == false) {
                        const punto_partida = new google.maps.LatLng(parseFloat(partida["data"][0]["latitud_cliente"]), parseFloat(partida["data"][0]["longitud_cliente"]));
                        if (google.maps.geometry.spherical.computeDistanceBetween(punto_partida, nuevaPosicion) <= 500) {
                            cambiarEstado("S", "I", "A", "El chofer ingresó al punto de llegada");
                            initMap(partida["data"][0]["latitud_cliente"], partida["data"][0]["longitud_cliente"], partida["data"][0]["terminal"][0]["latitude"], partida["data"][0]["terminal"][0]["longitude"])
                        } else {
                            // cambiarEstado("S", "A", "A", "El chofer está fuera del punto de llegada");
                        }
                    }
                })
            }

            else if (ubicacion["data"][0]["locationPartida"] == "S" && ubicacion["data"][0]["locationLlegada"] == "I" && ubicacion["data"][0]["locationTerminal"] == "A") {
                $.post("../api/example/transteiner/obtenerProyectoById/", { proyecto: $("#id_proyecto").val() }, function (returnedData) {
                    partida = JSON.parse(returnedData)
                    console.log("PUNTO DE LLEGADA ESPERANDO A SALIR AL PUNTO DE LLEGADA")
                    if (partida.error == false) {
                        const punto_partida = new google.maps.LatLng(parseFloat(partida["data"][0]["latitud_cliente"]), parseFloat(partida["data"][0]["longitud_cliente"]));
                        if (google.maps.geometry.spherical.computeDistanceBetween(punto_partida, nuevaPosicion) <= 500) {
                            console.log("El punto está dentro del círculo.");

                            cambiarEstadoRuta("C", "A")
                        } else {
                            cambiarEstado("S", "S", "A", "El chofer está fuera del punto de llegada");
                            // initMap(partida["data"][0]["latitud_cliente"], partida["data"][0]["longitud_cliente"], partida["data"][0]["terminal"][0]["latitude"], partida["data"][0]["terminal"][0]["longitude"])
                        }
                    }
                })
            }
            else if (ubicacion["data"][0]["locationPartida"] == "S" && ubicacion["data"][0]["locationLlegada"] == "S" && ubicacion["data"][0]["locationTerminal"] == "A") {
                $.post("../api/example/transteiner/obtenerProyectoById/", { proyecto: $("#id_proyecto").val() }, function (returnedData) {
                    partida = JSON.parse(returnedData)
                    console.log("PUNTO DE LLEGADA ESPERANDO LLEGAR AL TERMINAL")
                    if (partida.error == false) {
                        const punto_partida = new google.maps.LatLng(parseFloat(partida["data"][0]["terminal"][0]["latitude"]), parseFloat(partida["data"][0]["terminal"][0]["latitude"]));
                        if (google.maps.geometry.spherical.computeDistanceBetween(punto_partida, nuevaPosicion) <= 500) {
                            cambiarEstado("S", "S", "I", "El chofer ingresó al terminal");
                            cambiarEstadoRuta("C", "C")
                        } else {
                            // initMap(partida["data"][0]["latitud_cliente"], partida["data"][0]["longitud_cliente"], partida["data"][0]["terminal"][0]["latitude"], partida["data"][0]["terminal"][0]["longitude"])
                            // initMap(partida["data"][0]["latitud_cliente"], partida["data"][0]["longitud_cliente"], partida["data"][0]["terminal"][0]["latitude"], partida["data"][0]["terminal"][0]["longitude"])
                        }
                    }
                })
            }
            else if (ubicacion["data"][0]["locationPartida"] == "S" && ubicacion["data"][0]["locationLlegada"] == "S" && ubicacion["data"][0]["locationTerminal"] == "I") {
                $.post("../api/example/transteiner/obtenerProyectoById/", { proyecto: $("#id_proyecto").val() }, function (returnedData) {
                    partida = JSON.parse(returnedData)
                    if (partida.error == false) {
                        const punto_partida = new google.maps.LatLng(parseFloat(partida["data"][0]["terminal"][0]["latitude"]), parseFloat(partida["data"][0]["terminal"][0]["latitude"]));
                        if (google.maps.geometry.spherical.computeDistanceBetween(punto_partida, nuevaPosicion) <= 500) {
                        } else {
                            // initMap(partida["data"][0]["latitud_cliente"], partida["data"][0]["longitud_cliente"], partida["data"][0]["terminal"][0]["latitude"], partida["data"][0]["terminal"][0]["longitude"])
                        }
                    }
                })
            }

            // Si necesitas verificar un punto específico aquí, puedes hacerlo
            // Por ejemplo, verificar si el punto {lat: -34.397, lng: 150.644} está dentro del círculo:
            // let point = new google.maps.LatLng(-34.397, 150.644);
            // let point = new google.maps.LatLng(-2.1587317091153024, -79.8984146118164);
            // var center = circle.getCenter()
            // let centerValida = new google.maps.LatLng(center.lat(), center.lng())
            // if (google.maps.geometry.spherical.computeDistanceBetween(point, centerValida) <= circle.getRadius()) {
            //     console.log("El punto está dentro del círculo.");
            // } else {
            //     console.log("El punto NO está dentro del círculo.");
            // }

            // URL de tu icono personalizado
            // Primero, verifica si ya hay un marcador existente y lo elimina
            if (marker) {
                marker.setMap(null);
            }
            const truckIcon = {
                url: 'https://cdn-icons-png.flaticon.com/512/2554/2554978.png', // Reemplaza con la URL de tu icono
                // Este es un ejemplo, ajusta el tamaño según necesites
                scaledSize: new google.maps.Size(40, 40), // Escala el icono a 50x50 pixels
                origin: new google.maps.Point(0, 0), // El origen del icono (0,0)
                anchor: new google.maps.Point(25, 25), // El ancla del icono
            };

            // Crea un nuevo marcador
            marker = new google.maps.Marker({
                position: nuevaPosicion,
                map: map,
                icon: truckIcon,
            });

            // Opcional: Centrar el mapa en la nueva posición del marcador
            // map.setCenter(nuevaPosicion);

        }
    })


}

function cambiarEstado(locationPartida, locationLlegada, locationTerminal, msg) {
    $.post("../api/example/transteiner/cambiarEstadoProyectoRuta/", { locationPartida: locationPartida, locationLlegada: locationLlegada, locationTerminal: locationTerminal, proyecto: $("#id_proyecto").val() }, function (returnedData) {
        stateA = JSON.parse(returnedData)
        if (stateA.error == false) {
            toastr.success(msg);
        }
    })
}

function cambiarEstadoRuta(rutaInicial, rutaFinal) {
    $.post("../api/example/transteiner/cambiarEstadoProyecto/", { rutaInicial: rutaInicial, rutaFinal: rutaFinal, proyecto: $("#id_proyecto").val() }, function (returnedData) {
        stateA = JSON.parse(returnedData)
        if (stateA.error == false) {
        }
    })
}

function obtenerUbicacionChofer(id_tarea) {

}