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
window.__FILES_FORM__ = {}; // { [id_pregunta]: File[] }

function refreshDetalleProyecto() {
    cargarInicio();
}

function setBtnLoading(btnOrSelector, loading = true, textLoading = "Guardando...", textDefault = null) {
    const btn = (typeof btnOrSelector === "string")
        ? document.querySelector(btnOrSelector)
        : btnOrSelector;

    if (!btn) return;

    if (!btn.dataset.originalText) btn.dataset.originalText = btn.innerHTML;

    if (loading) {
        btn.disabled = true;
        btn.innerHTML = `
      <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
      ${textLoading}
    `;
    } else {
        btn.disabled = false;
        btn.innerHTML = textDefault ?? btn.dataset.originalText;
    }
}

function blockModal(modalId, block = true) {
    const el = document.getElementById(modalId);
    if (!el) return;

    let overlay = el.querySelector(".__modal_overlay_block");
    if (block) {
        if (!overlay) {
            overlay = document.createElement("div");
            overlay.className = "__modal_overlay_block";
            overlay.style.cssText = `
        position:absolute; inset:0; background:rgba(255,255,255,.65);
        display:flex; align-items:center; justify-content:center;
        z-index:2000; backdrop-filter:blur(1px);
      `;
            overlay.innerHTML = `
        <div class="text-center">
          <div class="spinner-border" role="status"></div>
          <div class="mt-2 fw-semibold">Procesando...</div>
        </div>
      `;
            const content = el.querySelector(".modal-content");
            if (content) content.style.position = "relative";
            if (content) content.appendChild(overlay);
        }
    } else if (overlay) {
        overlay.remove();
    }
}

async function withLoading({ btn, modalId, text = "Guardando..." }, fn) {
    try {
        setBtnLoading(btn, true, text);
        if (modalId) blockModal(modalId, true);
        return await fn();
    } finally {
        if (modalId) blockModal(modalId, false);
        setBtnLoading(btn, false);
    }
}

function getArchivoExtension(path = "") {
    return String(path).split(".").pop().toLowerCase();
}

function esArchivoImagen(path = "") {
    return ["jpg", "jpeg", "png", "gif", "webp", "bmp", "svg"].includes(getArchivoExtension(path));
}

function esArchivoPdf(path = "") {
    return getArchivoExtension(path) === "pdf";
}

function renderAdjuntoCompletado(data, modalState = "complete") {
    const totalAdjuntos = Array.isArray(data.imagenes) ? data.imagenes.length : 0;
    const etiqueta = data["tipo"] === "F" ? "Documento" : "Evidencia";

    return `
      <div class="mb-3 col-lg-6 col-md-6">
        <div class="border border-light rounded p-3 h-100">
          <div class="d-flex align-items-start justify-content-between gap-3">
            <div>
              <h5 class="fw-semibold my-0 mb-1">${data["nombre"]}</h5>
              <p class="text-muted mb-2">${etiqueta} completado${totalAdjuntos === 1 ? "" : "s"}: ${totalAdjuntos}</p>
            </div>
            <span class="badge bg-success-subtle text-success">OK</span>
          </div>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-soft-primary btn-sm" onclick="abrirFotosTarea(${data["id_tarea"]},'${modalState}')">
              <i class="ri-eye-line me-1"></i> Ver archivos
            </button>
          </div>
        </div>
      </div>
    `;
}

(function ($) {
    $.post('../api/v1/armorcar/getHitosByProject', { id_proyecto: id_proyecto }, function (returned) {

        console.log(returned)
        if (returned["error"] == false) {
            let totalPendiente = 0
            let totalRealizado = 0

            returned.data.forEach(function (num_tarea) {
                numero_tarea += parseInt(num_tarea.num_tarea)
            })

            totalPorcentaje = 100 / parseFloat(numero_tarea)
        }
    }, 'json')
    cargarPorcentaje()
    cargarInicio();
}(jQuery))


function cargarPorcentaje() {
    $.post('../api/v1/armorcar/getHitosByProject', { id_proyecto: id_proyecto }, function (returned) {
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
    }, 'json')
}


function pintarInfoGuia(returned) {
    const g = returned?.guias?.[0];
    if (!g) return;

    // 1) Guía / Cliente
    $("#customerName").html(`<i class="ri-user-line me-1"></i> ${g.cliente?.nombre ?? "Cliente"}`);
    $("#customerBooking").html(`<i class="ri-calendar-line me-1"></i> ${g.fecha ?? "-"}`);
    $("#customerMotivo").html(`<i class="ri-file-text-line me-1"></i> ${g.motivo_cita ?? "-"}`);
    $("#customerExportador").html(`<i class="ri-at-line me-1"></i> ${g.cliente?.correo ?? "-"}`);
    $("#customerTipoContenedor").html(`<i class="ri-smartphone-line me-1"></i> ${g.cliente?.celular ?? "-"}`);
    $("#customerFechaEmision").html(`<i class="ri-time-line me-1"></i> ${g.fecha_creacion ?? "-"}`);

    // 2) Vehículo
    const v = g.vehiculo?.[0];
    $("#vehiculoMarca").html(`<i class="ri-trademark-line me-1"></i> ${v?.marca?.[0]?.descripcion ?? "-"}`);
    $("#vehiculoModelo").html(`<i class="ri-caravan-line me-1"></i> ${v?.modelo?.[0]?.descripcion ?? "-"}`);
    $("#vehiculoPlaca").html(`<i class="ri-qr-code-line me-1"></i> ${v?.placa ?? "-"}`);
    $("#vehiculoChasis").html(`<i class="ri-barcode-line me-1"></i> ${v?.chasis ?? "-"}`);
    $("#vehiculoColor").html(`<i class="ri-palette-line me-1"></i> ${v?.color ?? "-"}`);
    $("#customerOrden").html(`<i class="ri-hashtag me-1"></i> ${v.codigo_armorcar ?? "-"}`);

    // 3) Taller + Plan
    const t = g.taller?.[0];
    $("#tallerNombre").html(`<i class="ri-store-2-line me-1"></i> ${t?.nombre ?? "-"}`);
    $("#tallerDireccion").html(`<i class="ri-map-pin-line me-1"></i> ${t?.direccion ?? "-"}`);
    $("#tallerTelefono").html(`<i class="ri-phone-line me-1"></i> ${t?.telefono ?? "-"}`);

    const p = g.planes?.[0];
    $("#planNombre").html(`<i class="ri-shield-check-line me-1"></i> ${p?.nombre ?? "-"}`);
    $("#planCaracteristicas").html(`<i class="ri-list-check-2 me-1"></i> ${p?.caracteristicas ?? "-"}`);
    $("#planTiempo").html(`<i class="ri-timer-line me-1"></i> ${p?.tiempo ?? "-"}`);
}

function cargarInicio() {
    cargarPorcentaje()
    var stepItem = 'text-success';
    $.post('../api/v1/armorcar/getHitosByProject', { id_proyecto: id_proyecto }, function (returned) {
        pintarInfoGuia(returned);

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
                <li class="nav-item" role="presentation" style="width:50%">
                    <a href="#completed" data-bs-toggle="tab" aria-expanded="false" class="nav-link py-1 active text-center" aria-selected="true" role="tab" tabindex="-1" id="completed-tab">
                        Tarea completada
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:50%">
                    <a href="#toDo" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-1 text-center" aria-selected="false" role="tab" id="toDo-tab">
                        Tarea por completar
                    </a>
                </li>
                <!--li class="nav-item" role="presentation" style="width:20%">
                    <a href="#files" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-3" aria-selected="false" role="tab">
                        Archivos
                    </a>
                </li-->
                <!--li class="nav-item" role="presentation" style="width:20%">
                    <a href="#info" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-3" aria-selected="false" role="tab">
                        Información
                    </a>
                </li-->
                <!--li class="nav-item" role="presentation" style="width:20%">
                    <a href="#notes" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-3" aria-selected="false" role="tab">
                        Notas
                    </a>
                </li-->
            </ul>

                `)

            } else {

                $("#cuadroList").append(`
                
                <ul class="nav nav-tabs nav-bordered" role="tablist" style="width:100%">
                <li class="nav-item" role="presentation" style="width:50%">
                    <a href="#completed" data-bs-toggle="tab" aria-expanded="false" class="nav-link py-1 text-center active" aria-selected="true" role="tab" tabindex="-1">
                        Tarea completada
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:50%">
                    <a href="#toDo" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-1 text-center" aria-selected="false" role="tab">
                        Tarea por completar
                    </a>
                </li>
                <!--li class="nav-item" role="presentation" style="width:20%">
                    <a href="#files" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-1" aria-selected="false" role="tab">
                        Archivos
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#info" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-1" aria-selected="false" role="tab">
                        Información
                    </a>
                </li>
                <li class="nav-item" role="presentation" style="width:20%">
                    <a href="#notes" data-bs-toggle="tab" aria-expanded="true" class="nav-link py-1" aria-selected="false" role="tab">
                        Notas
                    </a>
                </li-->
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
                      <a href="#" class="fw-bold">
                        <span class="text-center h6">${data["nombre"]}</span>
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
                        <span class="text-center h6">${data["nombre"]} </span>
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
                          <span class="text-center h6">${data["nombre"]} <span class="text-center fecha-step text-dark fw-bold" id="fechas${data["id_hito"]}"> ${data["fecha_finalizacion"]} </span> </span>
                        </a>
                      </div>
                    `);
                    } else {
                        if (data["install_date"]) {
                            $("#items").append(`
                        <div onclick="verDetalle(${data["id_hito"]})" class="step-item" id="item${data["id_hito"]}" ${data["nombre"] === 'Installation Scheduled' ? `onHover="showNotification(${data["id_hito"]})"` : ''}>
                          <a href="#">
                            <span class="text-center h6">${data["nombre"]} <span class="text-center fecha-step text-dark fw-bold" id="fechas${data["id_hito"]}"> ${data["fecha_estimada"]} </span> </span>
                          </a>
                        </div>
                      `);
                        } else if (data["porcentaje"] == 100) {
                            $("#items").append(`
                        <div onclick="verDetalle(${data["id_hito"]})" class="step-item text-success" id="item${data["id_hito"]}" ${data["nombre"] === 'Installation Scheduled' ? `onHover="showNotification(${data["id_hito"]})"` : ''}>
                          <a href="#">
                            <span class="text-center h6">${data["nombre"]} <span class="text-center fecha-step text-dark fw-bold" id="fechas${data["id_hito"]}"> ${data["fecha_finalizacion"]} </span> </span>
                          </a>
                        </div>
                      `);
                        } else {
                            $("#items").append(`
                        <div onclick="verDetalle(${data["id_hito"]})" class="step-item" id="item${data["id_hito"]}" ${data["nombre"] === 'Installation Scheduled' ? `onmouseover="showNotification(${data["id_hito"]})"` : ''}>
                          <a href="#">
                            <span class="text-center h6">${data["nombre"]} </span>
                          </a>
                        </div>
                      `);
                        }
                    }
                }
                if (contador == returned["data"].length) {
                    $("#items").append(`
                      <div class="step-item text-primary" id="endFinish">
                          <span class="text-center h6">End</span>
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
            });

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
    }, 'json');
}

function verInstaller(id_manager) {
    $.post('../api/v1/armorcar/getInstallerById', {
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

    $('#modal').click();
    $('#submit').click(function () {
        var itemForm = document.getElementById('itemForm'); // getting the parent container of all the checkbox inputs
        var checkBoxes = itemForm.querySelectorAll('input[type="checkbox"]'); // get all the check box

        var checboxName = document.getElementsByClassName('checboxName');
        resultRoles = [];
        for (let step = 0; step < checboxName.length; step++) {
            resultRoles.push(checboxName[step].id); // almacenar los IDs en el array
        }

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

                $.post('../api/v1/transteiner/guardarImagenExtra', {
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
            });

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
    $.post('../api/v1/armorcar/geTareasByHitos', { id_hito: id }, function (returned) {

        if (returned["error"] == false) {

            $("#taskCompleted").text("");
            $("#taskToDo").text("");

            var completadas = 0;
            var hacer = 0;
            var activeTab = null;

            // ✅ Mensaje que se mostrará en tareas pendientes cuando ya exista progreso
            const badgeCompletada = `
        
      `;

            // ==========================================================
            // 1) Primero contamos completadas y pendientes (para usarlo
            //    al renderizar y decidir si mostramos el mensaje)
            // ==========================================================
            returned["data"].forEach(function (t) {
                if (t.estado === "C") completadas++;
                if (t.estado === "A") hacer++;
            });

            // Helper: muestra la etiqueta SOLO si hay progreso y aún hay pendientes
            const mostrarBadge = () => (completadas > 0 && hacer > 0) ? badgeCompletada : "";

            // ==========================================================
            // 2) Render
            // ==========================================================
            if (porcentaje == 100) {

                returned["data"].forEach(function (data) {

                    // =================== COMPLETADAS ===================
                    if (data["estado"] == "C") {

                        if (data["tipo"] == "P" || data["tipo"] == "F") {

                            if (data.imagenes.length != 0) {
                                $("#taskCompleted").append(renderAdjuntoCompletado(data, "complete"));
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

                            $("#taskCompleted").append(`
                <div class="mb-3 col-lg-6">
                  <label class="form-label">${data["nombre"]}</label>
                  <div class="row">
                    <div class="col-lg-10 col-md-10">
                      <input type="datetime-local" class="form-control" disabled value="${data["valor"] || ""}">
                    </div>
                    <div class="col-lg-2 col-md-10 d-flex align-items-center">
                      <span class="badge bg-success">OK</span>
                    </div>
                  </div>
                </div>
              `);

                        } else if (data["tipo"] == "D") {

                            $("#taskToDo").append(`
                <div class="mb-3 col-lg-12">
                  <label class="form-label"></label>
                  <a class="btn btn-primary" onclick="updateTareaNoImagen(this, ${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
                </div>
                <div class="mb-3 col-lg-6">
                  <label class="form-label">${data["nombre"]}</label>
                  <input type="datetime-local" id="tare${data["id_tarea"]}" class="form-control" value="${data["valor"]}">
                </div>
              `);

                        } else if (data["tipo"] == "C") {

                            $("#taskCompleted").append(`
                <div class="mb-3 col-lg-6 col-md-6">
                  <div class="border border-light rounded p-2">
                    <h5 class="fw-semibold my-0 mb-2">${data["nombre"]}</h5>
                    <button type="button" class="btn btn-success w-100" onclick="verFormularioRegistrado(${data.id_tarea})">
                      <i class="ri-eye-line me-1"></i> Aquí puedes ver tu formulario registrado
                    </button>
                  </div>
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
                            //initMapTareaCompleted(data["id_tarea"]);
                        }
                    }
                });

            } else {

                returned["data"].forEach(function (data) {

                    // =================== COMPLETADAS ===================
                    if (data["estado"] == "C") {

                        if (data["tipo"] == "F") {
                            if (data.imagenes && data.imagenes.length) {
                                $("#taskCompleted").append(renderAdjuntoCompletado(data, "complete"));
                            } else {
                                $("#taskCompleted").append(` 
                  <div class="mb-3 col-lg-12">
                    <label class="form-label"></label>
                    <a class="btn btn-primary" onclick="updateTaskCompleted(${data["id_tarea"]},${data["id_hito"]})"> Guardar </a>
                  </div>
                  <div class="mb-3 col-lg-6">
                    <label class="form-label">${data["nombre"]}</label>
                    <input type="file" id="tare${data["id_tarea"]}" name="tare${data["id_tarea"]}" multiple="multiple" class="form-control" accept="application/pdf,.doc,.docx">
                  </div>
                `);
                            }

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

                        } else if (data["tipo"] == "D") {

                            $("#taskCompleted").append(`
                <div class="mb-3 col-lg-6">
                  <label class="form-label">${data["nombre"]}</label>
                  <div class="row">
                    <div class="col-lg-10 col-md-10">
                      <input type="datetime-local" class="form-control" disabled value="${data["valor"] || ""}">
                    </div>
                    <div class="col-lg-2 col-md-10 d-flex align-items-center">
                      <span class="badge bg-success">OK</span>
                    </div>
                  </div>
                </div>
              `);

                        } else if (data["tipo"] == "C") {

                            $("#taskCompleted").append(`
                <div class="mb-3 col-lg-6 col-md-6">
                  <div class="border border-light rounded p-2">
                    <h5 class="fw-semibold my-0 mb-2">${data["nombre"]}</h5>
                    <button type="button" class="btn btn-success w-100" onclick="verFormularioRegistrado(${data.id_tarea})">
                      <i class="ri-eye-line me-1"></i> Aquí puedes ver tu formulario registrado
                    </button>
                  </div>
                </div>
              `);
                        }

                        // =================== PENDIENTES ===================
                    } else if (data["estado"] == "A") {

                        activeTab = "toDo";

                        if (data["tipo"] == "F") {
                            $("#taskToDo").append(`
                                <div class="row">
                                <div class="col-lg-6">
                                    <div class="">
                                    <a class="btn btn-primary" onclick="updateTask(this, ${data["id_tarea"]}, ${data["id_hito"]}, '${data.tipo}', ${id_proyecto}, '${totalPorcentaje}')"> Guardar </a>
                                    </div>
                                    <div class="mb-2">
                                    <label class="form-label">${data["nombre"]}</label>
                                    <input type="file" id="tarea-${data["id_tarea"]}" name="tarea-${data["id_tarea"]}" multiple="multiple" class="form-control" accept="application/pdf,.doc,.docx">
                                    <p style="font-size: 10px;">${"Nota: " + data["nota"] || "Nota: Subir archivo en PDF."}</p>    

                                    ${mostrarBadge()}
                                    </div>
                                </div>
                                </div>
                                <hr>
                            `);

                        } else if (data["tipo"] == "T") {

                            $("#taskToDo").append(`
                <div class="row">
                  <div class="col-lg-12">
                    <div class="">
                      <a class="btn btn-primary" onclick="updateTareaNoImagen(this, ${data["id_tarea"]}, ${data["id_hito"]}, '${data.tipo}', ${id_proyecto}, '${totalPorcentaje}')"> Guardar </a>
                    </div>
                    <div class="mb-2">
                      <label class="form-label">${data["nombre"]}</label>
                      <textarea id="tarea-${data.id_tarea}" class="form-control" placeholder="Complete ${data.nombre}" rows="5"></textarea>
                      <p style="font-size: 10px;">${"Nota: " + data["nota"] || "Nota: Describir la tarea."}</p>    

                      ${mostrarBadge()}
                    </div>
                  </div>
                </div>
                <hr>
              `);

                        } else if (data["tipo"] == "P") {

                            $("#taskToDo").append(`
                <div class="row">
                  <div class="col-lg-6">
                    <div class="">
                      <a class="btn btn-primary" onclick="updateTask(this, ${data["id_tarea"]}, ${data["id_hito"]}, '${data.tipo}', ${id_proyecto}, '${totalPorcentaje}')"> Guardar </a>
                    </div>
                    <div class="mb-2">
                      <label class="form-label">${data["nombre"]}</label>
                      <input type="file" id="tarea-${data["id_tarea"]}" class="form-control" multiple="multiple" accept="image/*">
                      <p style="font-size: 10px;">${"Nota: " + data["nota"] || "Nota: Subir fotos en jpg, png o jpeg."}</p>    

                      ${mostrarBadge()}
                    </div>
                  </div>
                </div>
                <hr>
              `);

                        } else if (data["tipo"] == "D") {

                            $("#taskToDo").append(`
                <div class="row">
                  <div class="col-lg-6">
                    <div class="">
                      <a class="btn btn-primary" onclick="updateTareaNoImagen(this, ${data["id_tarea"]}, ${data["id_hito"]}, '${data.tipo}', ${id_proyecto}, '${totalPorcentaje}')"> Guardar </a>
                    </div>
                    <div class="mb-2">
                      <label class="form-label">${data["nombre"]}</label>
                      <input type="datetime-local" id="tarea-${data["id_tarea"]}" class="form-control">
                      <p style="font-size: 10px;">${"Nota: " + data["nota"] || "Nota: seleccionar fecha y hora."}</p>

                      ${mostrarBadge()}
                    </div>
                  </div>
                </div>
                <hr>
              `);

                        } else if (data.tipo == "C") {

                            $("#taskToDo").append(`
                <div class="row">
                  <div class="col-lg-6">
                    <div class="mb-2">
                      <label class="form-label">${data["nombre"]}</label>
                      <button type="button"
                        class="btn btn-warning w-100"
                        onclick="abrirFormularioDesdeTarea(${data.id_tarea}, ${id_proyecto}, '${totalPorcentaje}')">
                        <i class="ri-file-list-3-line"></i> Llenar un formulario
                      </button>
                      <p style="font-size: 10px;">${"Nota: " + data["nota"] || "Nota: seleccionar fecha y hora."}</p>

                      ${mostrarBadge()}
                    </div>
                  </div>
                </div>
                <hr>
              `);
                        }
                    }
                });
            }

            // =================== Mensajes vacíos ===================
            if (completadas == 0) {
                $("#taskCompleted").append(`
          <div class="mb-3 col-lg-12 text-center">
            <label class="form-label">No data</label>
          </div>
        `);
            }

            // ✅ Si no hay tareas por hacer -> mostrar listo
            if (hacer == 0) {
                $("#taskToDo").append(`
          <div class="col-12">
            <div class="alert alert-success d-flex align-items-center justify-content-center gap-2 mb-3 text-center" role="alert">
              <i class="ri-checkbox-circle-fill fs-4"></i>
              <span class="fw-semibold">¡Listo!</span>
              <span>Ya se completaron las tareas del hito seleccionado.</span>
            </div>
          </div>
        `);
            }

            // =================== Tabs ===================
            if (activeTab === "toDo") {
                var tab = new bootstrap.Tab(document.querySelector('#toDo-tab'));
                tab.show();
            } else {
                $('#toDo-tab').removeClass('active');
                $('#completed-tab').addClass('active').tab('show');
            }

            tareas = returned["data"];
        }

    }, 'json');
}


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
// function updateTask(id_tarea, id_hito, tipo, id_proyecto, totalPorcentaje) {
//     const $inputArchivos = document.querySelector("#tare" + id_tarea)
//     const archivosParaSubir = $inputArchivos.files

//     if (!archivosParaSubir || !archivosParaSubir.length) {
//         return;
//     }

//     for (var i = 0; i < archivosParaSubir.length; i++) {
//         var fileSize = Math.round((archivosParaSubir[i].size / 1024));
//         if (fileSize >= 10 * 1024) {
//             SweetAlert("warning", "File too Big, please select a file less than 10mb.");
//             return false;
//         }
//     }

//     const formData = new FormData();
//     for (const archivo of archivosParaSubir) {
//         formData.append("archivos[]", archivo);
//     }

//     $.ajax({
//         type: 'POST',
//         data: formData,
//         url: 'cargar_imagenes.php',
//         cache: false,
//         contentType: false,
//         processData: false,
//         success: function (returnedImagen) {
//             if (returnedImagen["response"] == "success") {
//                 $.post('../api/v1/armorcar/updateTaskImageKanban', {
//                     imagen: returnedImagen["data"],
//                     id_tarea: id_tarea,
//                     id_hito: id_hito,
//                     id_proyecto: id_proyecto,
//                     totalPorcentaje: totalPorcentaje
//                 }, function (proyecto) {


//                     if (proyecto["error"] == false) {
//                         $("#staticBackdrop").modal("hide")

//                         cargarInicio()

//                         toastr.success("Tarea Completada");
//                     } else {
//                         SweetAlert("error", proyecto["msg"]);
//                     }
//                 }, 'json');
//             } else {
//                 SweetAlert("error", "La imagen no es valida ingresa otra.");
//             }
//         }
//     })
// }
/* UPDATE IMAGEN TAREA */

function updateTask(btn, id_tarea, id_hito, tipo, id_proyecto, totalPorcentaje) {
    return withLoading({ btn, modalId: "staticBackdrop", text: "Subiendo archivo..." }, async () => {

        const input = document.querySelector("#tarea-" + id_tarea);
        const archivosParaSubir = input?.files;

        if (!archivosParaSubir || !archivosParaSubir.length) return;

        for (let i = 0; i < archivosParaSubir.length; i++) {
            const fileSize = Math.round((archivosParaSubir[i].size / 1024));
            if (fileSize >= 10 * 1024) {
                SweetAlert("warning", "File too Big, please select a file less than 10mb.");
                return;
            }
        }

        const formData = new FormData();
        for (const archivo of archivosParaSubir) formData.append("archivos[]", archivo);

        const returnedImagen = await $.ajax({
            type: 'POST',
            data: formData,
            url: 'cargar_imagenes.php',
            cache: false,
            contentType: false,
            processData: false,
            dataType: "json"
        });

        if (returnedImagen["response"] != "success") {
            SweetAlert("error", "El archivo no es válido, intenta otro.");
            return;
        }

        const proyecto = await $.post('../api/v1/armorcar/updateTaskImageKanban', {
            imagen: returnedImagen["data"],
            id_tarea,
            id_hito,
            id_proyecto,
            totalPorcentaje
        }, null, 'json');

        if (proyecto["error"] == false) {
            $("#staticBackdrop").modal("hide");
            refreshDetalleProyecto();
            toastr.success("Tarea completada");
        } else {
            SweetAlert("error", proyecto["msg"]);
        }
    });
}


function updateTareaNoImagen(btn, id_tarea, id_hito, tipo, id_proyecto, totalPorcentaje) {
    return withLoading({ btn, modalId: "staticBackdrop", text: "Guardando..." }, async () => {
        if (tipo == "T" || tipo == "D") {
            const val = $("#tarea-" + id_tarea).val();
            if (!val) return;

            const proyecto = await $.post('../api/v1/armorcar/guardarTarea', {
                id_tarea,
                valor: val,
                id_hito,
                totalPorcentaje,
                id_proyecto
            }, null, 'json');

            if (proyecto["error"] == false) {
                $("#staticBackdrop").modal("hide");
                refreshDetalleProyecto();
                toastr.success("Tarea guardada");
            } else {
                SweetAlert("error", proyecto["msg"]);
            }
        }
    });
}

function postJSON(url, data) {
    return $.ajax({
        url,
        method: "POST",
        data,
        dataType: "json",
        timeout: 20000,
        error: function (xhr) {
            console.log("❌ AJAX ERROR URL:", url);
            console.log("STATUS:", xhr.status);
            console.log("CONTENT-TYPE:", xhr.getResponseHeader("content-type"));
            console.log("RESPONSE TEXT:\n", xhr.responseText);
        }
    });
}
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
                        const extension = getArchivoExtension(dat["image"]);
                        if (esArchivoPdf(dat["image"])) {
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
                        } else if (!esArchivoImagen(dat["image"])) {
                            $("#galeria").append(`
                                <div class='portfolio-box' align='center'>
                                    <div class="d-flex flex-column align-items-center justify-content-center border rounded bg-light" style="width:300px;height:200px;margin:0 auto;">
                                        <i class="ri-file-text-line" style="font-size:48px;"></i>
                                        <div class="mt-2 fw-semibold text-uppercase">${extension}</div>
                                    </div>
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
                        const extension = getArchivoExtension(dat["image"]);
                        if (esArchivoPdf(dat["image"])) {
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
                        } else if (!esArchivoImagen(dat["image"])) {
                            $("#galeria").append(`
                                <div class='portfolio-box' align='center'>
                                    <div class="d-flex flex-column align-items-center justify-content-center border rounded bg-light" style="width:150px;height:150px;text-align:center;margin:0 auto; padding:1px;">
                                        <i class="ri-file-text-line" style="font-size:42px;"></i>
                                        <div class="mt-2 fw-semibold text-uppercase">${extension}</div>
                                    </div>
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
        const modalEl = document.getElementById("bs-example-modal-lg");
        if (modalEl && window.bootstrap && bootstrap.Modal) {
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        }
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


async function abrirFormularioDesdeTarea(id_tarea, id_proyecto, totalPorcentaje) {
    try {
        FORM_CTX = { id_tarea, id_proyecto, id_formulario: null };

        // ✅ esconder modal de tareas (si está abierto)
        const tareasEl = document.getElementById("staticBackdrop");
        if (tareasEl) {
            const tareasModal = bootstrap.Modal.getInstance(tareasEl);
            if (tareasModal) tareasModal.hide();
        }

        // ✅ abrir modal formulario
        const modalEl = document.getElementById("modalFormulario");
        const modal = new bootstrap.Modal(modalEl, { backdrop: "static", keyboard: false });

        $("#formularioBody").html("");
        $("#formularioLoading").removeClass("d-none");
        $("#modalFormularioTitle").text("Formulario");
        modal.show();

        // ✅ llamar API (la que ya tienes)
        const resp = await postJSON("../api/v1/armorcar/getFormularioByTarea", { id_tarea });

        $("#formularioLoading").addClass("d-none");

        // OJO: tu API devuelve {error:false, formulario:{}, preguntas:[]}
        if (!resp || resp.error) {
            $("#formularioBody").html(`<div class="alert alert-danger">No se pudo cargar el formulario.</div>`);
            return;
        }

        const form = resp.data.formulario || {};
        const preguntas = Array.isArray(resp.data.preguntas) ? resp.data.preguntas : [];

        FORM_CTX.id_formulario = form.id_formulario || null;
        FORM_CTX.totalPorcentaje = totalPorcentaje;
        $("#modalFormularioTitle").text(form.nombre_formulario || "Formulario");

        $("#formularioBody").html(renderFormularioHTML(form, preguntas));

        // ✅ guardar
        $("#btnGuardarFormulario").off("click").on("click", guardarRespuestasFormulario);

    } catch (e) {
        console.error(e);
        $("#formularioLoading").addClass("d-none");
        $("#formularioBody").html(`<div class="alert alert-danger">Error cargando formulario.</div>`);
    }
}

/* ============================
   2) RENDER FORMULARIO (ABIERTA => textarea rows=5, CERRADA => radios)
   ============================ */
function renderFormularioHTML(formulario, preguntas) {
    const safe = (v, d = "") => (v === null || v === undefined ? d : v);

    let html = `
    <input type="hidden" id="frm_id_formulario" value="${safe(formulario.id_formulario)}">
    <input type="hidden" id="frm_id_tarea" value="${safe(FORM_CTX.id_tarea)}">
    <input type="hidden" id="frm_id_proyecto" value="${safe(FORM_CTX.id_proyecto)}">
  `;

    preguntas.forEach((p, idx) => {
        const idp = p.id_pregunta;
        const tipo = String(p.tipo || "").toUpperCase(); // "ABIERTA" / "CERRADA" o "A"/"C"
        const opciones = Array.isArray(p.opciones) ? p.opciones : [];

        html += `
      <div class="border rounded p-2 mb-3">
        <div class="fw-bold h4">${idx + 1}. ${safe(p.nombre_pregunta, "")}</div>
        ${p.descripcion ? `<div class="text-muted small h5">${p.descripcion}</div>` : ""}
    `;

        // ✅ ABIERTA
        if (tipo === "ABIERTA" || tipo === "A") {
            html += `
        <textarea class="form-control mt-2"
          rows="5"
          name="preg_${idp}"
          data-id_pregunta="${idp}"
          data-tipo="ABIERTA"
          placeholder="Escriba su respuesta..."></textarea>
      `;
        } else if (tipo === "ARCHIVO" || tipo === "FILE") {
            html += `
            <div class="mt-2">
            <input class="form-control"
                type="file"
                name="preg_${idp}"
                id="file_${idp}"
                data-id_pregunta="${idp}"
                data-tipo="ARCHIVO"
                accept="image/*,.pdf"
                multiple>
            <div class="mt-2" id="preview_arch_${idp}"></div>
            </div>
        `;
        }
        // ✅ CERRADA
        else if (tipo === "CERRADA" || tipo === "C") {
            if (!opciones.length) {
                html += `<div class="alert alert-warning mt-2 mb-0">Esta pregunta cerrada no tiene opciones.</div>`;
            } else {
                html += `<div class="mt-2">`;
                opciones.forEach((op) => {
                    html += `
            <div class="form-check">
              <input class="form-check-input mb-2 h5"
                type="radio"
                name="preg_${idp}"
                value="${op.id_opcion}"
                data-id_pregunta="${idp}"
                data-tipo="CERRADA"
                id="op_${op.id_opcion}">
              <label class="form-check-label mb-2 h5" for="op_${op.id_opcion}">
                ${safe(op.opcion)}
              </label>
            </div>
          `;
                });
                html += `</div>`;
            }
        } else {
            html += `<div class="alert alert-secondary mt-2 mb-0">Tipo no reconocido: <b>${safe(p.tipo)}</b></div>`;
        }

        html += `</div>`;
    });

    return html;
}

/* ============================
   3) GUARDAR FORMULARIO
   - Crea registro en: formularios_proyecto (id_tarea, id_proyecto, id_formulario, created_at)
   - Guarda cada respuesta en: preguntas_proyecto (id_formulario_proyecto, id_pregunta, tipo, respuesta_texto)
   - Si fue cerrada, guarda marcado en: opciones_proyecto (id_pregunta_proyecto, id_opcion, marcado=1)
   ============================ */
async function guardarRespuestasFormulario() {
    const btn = document.getElementById("btnGuardarFormulario");

    return withLoading(
        { btn, modalId: "modalFormulario", text: "Guardando formulario..." },
        async () => {
            try {
                const id_formulario = $("#frm_id_formulario").val();
                const id_tarea = $("#frm_id_tarea").val();
                const id_proyecto = $("#frm_id_proyecto").val();

                const respuestas = [];
                let preguntaNoRespondida = null;

                /* ==========================
                   VALIDAR TODAS LAS PREGUNTAS
                   ========================== */
                $("#formularioBody .border").each(function () {
                    const $bloque = $(this);

                    const textarea = $bloque.find("textarea");
                    const radios = $bloque.find("input[type='radio']");
                    const fileInput = $bloque.find("input[type='file'][data-tipo='ARCHIVO']");

                    // 🔹 ARCHIVO
                    if (fileInput.length) {
                        const idp = Number(fileInput.data("id_pregunta"));
                        const hasFiles = (window.__FILES_FORM__?.[idp] || []).length > 0;

                        // ✅ si quieres que sea obligatorio:
                        if (!hasFiles) {
                            preguntaNoRespondida = $bloque.find(".fw-bold").text();
                            return false; // break each
                        }

                        respuestas.push({
                            id_pregunta: idp,
                            tipo: "ARCHIVO",
                            respuesta_texto: "Archivos adjuntos",
                        });
                    }

                    // 🔹 ABIERTA
                    if (textarea.length) {
                        const val = textarea.val().trim();
                        if (!val) {
                            preguntaNoRespondida = $bloque.find(".fw-bold").text();
                            return false; // break each
                        }

                        respuestas.push({
                            id_pregunta: Number(textarea.data("id_pregunta")),
                            tipo: "ABIERTA",
                            respuesta_texto: val,
                        });
                    }

                    // 🔹 CERRADA
                    if (radios.length) {
                        const marcado = radios.filter(":checked");
                        if (!marcado.length) {
                            preguntaNoRespondida = $bloque.find(".fw-bold").text();
                            return false; // break each
                        }

                        respuestas.push({
                            id_pregunta: Number(marcado.data("id_pregunta")),
                            tipo: "CERRADA",
                            id_opcion: Number(marcado.val()),
                        });
                    }
                });

                // ❌ FALTA RESPUESTA
                if (preguntaNoRespondida) {
                    Swal.fire({
                        icon: "warning",
                        title: "Formulario incompleto",
                        html: `
              <p>Debes responder todas las preguntas.</p>
              <p><b>No respondida:</b><br>${preguntaNoRespondida}</p>
            `,
                        confirmButtonText: "Entendido",
                    });
                    return;
                }

                /* ==========================
                   1) SUBIR ARCHIVOS (si hay)
                   ========================== */
                let archivosPorPregunta = {}; // { id_pregunta: [rutas...] }

                // Solo subimos si realmente hay archivos cargados
                const entries = Object.entries(window.__FILES_FORM__ || {});
                if (entries.length) {
                    for (const [idpStr, files] of entries) {
                        const idp = Number(idpStr);
                        if (!files || !files.length) continue;

                        const fd = new FormData();
                        for (const f of files) fd.append("archivos[]", f);

                        const up = await $.ajax({
                            url: "cargar_imagenes.php",
                            type: "POST",
                            data: fd,
                            processData: false,
                            contentType: false,
                            dataType: "json",
                        });

                        if (!up || up.response !== "success") {
                            throw new Error("No se pudo subir archivos de la pregunta " + idp);
                        }

                        // ✅ SOLO rutas (array)
                        // Ej: ["formularios/xxx.jpg","formularios/yyy.pdf"]
                        archivosPorPregunta[idp] = Array.isArray(up.data) ? up.data : [];
                    }
                }

                /* ==========================
                   2) GUARDAR FORMULARIO + RUTAS
                   ========================== */
                const resp = await postJSON("../api/v1/armorcar/guardarFormularioProyecto", {
                    id_formulario,
                    id_tarea,
                    id_proyecto,
                    totalPorcentaje: FORM_CTX.totalPorcentaje ?? 0,
                    respuestas: JSON.stringify(respuestas),

                    // ✅ rutas por pregunta (solo ruta)
                    archivos: JSON.stringify(archivosPorPregunta),
                });

                if (!resp || resp.error) {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: resp?.msg || "No se pudo guardar el formulario",
                    });
                    return;
                }

                Swal.fire({
                    icon: "success",
                    title: "Formulario guardado",
                    text: "El formulario fue registrado correctamente",
                    confirmButtonText: "Aceptar",
                }).then(async (r) => {
                    if (!r.isConfirmed) return;

                    // ✅ actualizar detalle/lista
                    refreshDetalleProyecto();

                    // ✅ cerrar modal formulario
                    const formEl = document.getElementById("modalFormulario");
                    if (formEl) {
                        const formModal = bootstrap.Modal.getInstance(formEl);
                        if (formModal) formModal.hide();
                    }

                    // ✅ cerrar/minimizar modal tareas también
                    const tareasEl = document.getElementById("staticBackdrop");
                    if (tareasEl) {
                        const tareasModal = bootstrap.Modal.getInstance(tareasEl);
                        if (tareasModal) tareasModal.hide();
                    }

                    // ✅ opcional: limpiar memoria de archivos del formulario
                    window.__FILES_FORM__ = {};
                });


                /* ==========================
                   3) CERRAR / MOSTRAR MODALES
                   ========================== */
                // cerrar modal formulario
                const formEl = document.getElementById("modalFormulario");
                const formModal = bootstrap.Modal.getInstance(formEl);
                if (formModal) formModal.hide();

                // volver a mostrar modal tareas
                const tareasEl = document.getElementById("staticBackdrop");
                if (tareasEl) {
                    const tareasModal = new bootstrap.Modal(tareasEl, {
                        backdrop: "static",
                        keyboard: false,
                    });
                    tareasModal.show();
                }

                refreshDetalleProyecto();
            } catch (e) {
                console.error(e);
                Swal.fire({
                    icon: "error",
                    title: "Error inesperado",
                    text: e?.message || "Ocurrió un error al guardar el formulario",
                });
            }
        }
    );
}


function verFormularioRegistrado(id_tarea) {
    const modalEl = document.getElementById("modalFormularioRegistrado");
    const modal = new bootstrap.Modal(modalEl);

    $("#modalFormularioTitle").text("Formulario registrado");
    $("#modalFormularioBody").html(`
    <div class="text-center py-4">
      <div class="spinner-border" role="status"></div>
      <div class="mt-2">Cargando...</div>
    </div>
  `);

    modal.show();

    $.post('../api/v1/armorcar/getFormularioRegistradoByTarea', { id_tarea }, function (res) {
        if (res.error) {
            $("#modalFormularioBody").html(`
        <div class="alert alert-warning d-flex align-items-center gap-2" role="alert">
          <i class="ri-error-warning-fill fs-4"></i>
          <div>${res.message || "No se encontró información del formulario para esta tarea."}</div>
        </div>
      `);
            return;
        }

        const f = res.data;

        $("#modalFormularioTitle").text(`${f.formulario.nombre}`);

        f.preguntas.forEach((p, idx) => {
            html += `
        <div class="border rounded p-3 mb-3">
          <div class="fw-semibold mb-2">${idx + 1}. ${p.pregunta}</div>
      `;

            // respuesta texto
            if (p.respuesta_texto && p.respuesta_texto.trim() !== "") {
                html += `<div class="mb-2"><span class="badge bg-primary">Respuesta</span> ${p.respuesta_texto}</div>`;
            }

            // opciones marcadas
            // opciones (mostrar checks bloqueados)
            if (Array.isArray(p.opciones) && p.opciones.length > 0) {
                const inputType = (p.tipo === "U" || p.tipo === "R") ? "radio" : "checkbox";

                html += `<div class="mt-2"><span class="badge bg-success">Opciones</span></div>`;

                p.opciones.forEach((o, i) => {
                    const checked = Number(o.marcado) === 1 ? "checked" : "";
                    const idIn = `opt_${p.id_pregunta_proyecto}_${o.id_opcion}_${i}`;
                    const name = `grp_${p.id_pregunta_proyecto}`; // para radios

                    html += `
                    <div class="form-check mt-2">
                        <input class="form-check-input"
                            type="${inputType}"
                            name="${name}"
                            id="${idIn}"
                            ${checked}
                            disabled>
                        <label class="form-check-label" for="${idIn}">
                        ${o.opcion}
                        </label>
                    </div>
                    `;
                });
            }



            html += `</div>`;
        });

        $("#modalFormularioBody").html(html);

    }, 'json')
        .fail(function () {
            $("#modalFormularioBody").html(`
      <div class="alert alert-danger">Error de conexión con el servidor.</div>
    `);
        });
}


function badgeEstadoTarea(estado) {
    if (estado === "C") return `<span class="badge bg-success ms-2"><i class="ri-checkbox-circle-fill me-1"></i>Completada</span>`;
    if (estado === "A") return `<span class="badge bg-warning text-dark ms-2"><i class="ri-time-line me-1"></i>Pendiente</span>`;
    return `<span class="badge bg-secondary ms-2">${estado}</span>`;
}

function bannerTareaCompletada(nombre) {
    return `
    <div class="alert alert-success d-flex align-items-center justify-content-between gap-2 py-2 mb-2">
      <div class="d-flex align-items-center gap-2">
        <i class="ri-checkbox-circle-fill fs-4"></i>
        <div class="fw-semibold">Tarea completada:</div>
        <div>${nombre ?? ""}</div>
      </div>
      <span class="badge bg-success">OK</span>
    </div>
  `;
}


async function subirArchivosFormulario() {
    const archivosPorPregunta = {}; // { id_pregunta: [rutas...] }

    const entries = Object.entries(window.__FILES_FORM__ || {});
    for (const [idp, files] of entries) {
        if (!files || !files.length) continue;

        // ✅ reutiliza tu cargar_imagenes.php
        const fd = new FormData();
        for (const f of files) fd.append("archivos[]", f);

        const resp = await $.ajax({
            url: "cargar_imagenes.php",
            type: "POST",
            data: fd,
            processData: false,
            contentType: false,
            dataType: "json",
        });

        if (!resp || resp.response !== "success") {
            throw new Error("No se pudo subir archivos de la pregunta " + idp);
        }

        // resp.data debe ser array de rutas (como ya lo usas en updateTask)
        archivosPorPregunta[idp] = resp.data;
    }

    return archivosPorPregunta;
}
