var id_principal = document.getElementById("id_principal")?.value;
var countTeam = 0
var CompanyList = []
let drake = null;
let FORM_CTX = { id_tarea: null, id_proyecto: null, id_formulario: null, totalPorcentaje: null };
window.__FILES_FORM__ = {}; // { [id_pregunta]: File[] }
let kanbanSearchTimer = null;
const FINALIZADO_COLUMN_ID = "finalizado";


document.addEventListener("DOMContentLoaded", () => {
    // Inicializar el filtro de proyecto
    $(".select2").select2()
    setFechasDefaultMesActual();  // ✅ primero fechas
    listMotivo();                 // ✅ luego motivos (y ahí recién filtra)

    $("#searchText").on("input", function () {
        clearTimeout(kanbanSearchTimer);
        kanbanSearchTimer = setTimeout(() => {
            filtrarProyecto();
        }, 250);
    });

    // Inicializar Dragula



});

function pad2(n) { return String(n).padStart(2, "0"); }
function toDateInputValue(date) {
    const d = new Date(date);
    const yyyy = d.getFullYear();
    const mm = pad2(d.getMonth() + 1);
    const dd = pad2(d.getDate());
    return `${yyyy}-${mm}-${dd}`; // formato para <input type="date">
}


function setFechasDefaultMesActual() {
    const today = new Date();
    const startMonth = new Date(today.getFullYear(), today.getMonth(), 1);

    $("#date_start_hidden").val(toDateInputValue(startMonth));
    $("#date_end_hidden").val(toDateInputValue(today));

    $("#modal_date_start").val($("#date_start_hidden").val());
    $("#modal_date_end").val($("#date_end_hidden").val());
}


function openModalFechas() {
    if (!$("#date_start_hidden").val() || !$("#date_end_hidden").val()) {
        setFechasDefaultMesActual();
    } else {
        $("#modal_date_start").val($("#date_start_hidden").val());
        $("#modal_date_end").val($("#date_end_hidden").val());
    }

    const el = document.getElementById("modalFechas");
    if (!el) {
        console.error("❌ No existe el modal #modalFechas en el HTML");
        return;
    }

    if (!window.bootstrap?.Modal) {
        console.error("❌ Bootstrap Modal no está disponible. Revisa el JS cargado (bootstrap.bundle.min.js)");
        return;
    }

    const modal = bootstrap.Modal.getOrCreateInstance(el, { backdrop: "static", keyboard: false });
    modal.show();
}


function applyFechasFromModal() {
    const ds = $("#modal_date_start").val();
    const de = $("#modal_date_end").val();

    if (!ds || !de) {
        Swal.fire({ icon: "warning", title: "Rango incompleto", text: "Seleccione Fecha inicio y Fecha fin." });
        return;
    }
    if (ds > de) {
        Swal.fire({ icon: "warning", title: "Rango inválido", text: "La Fecha inicio no puede ser mayor a la Fecha fin." });
        return;
    }

    $("#date_start_hidden").val(ds);
    $("#date_end_hidden").val(de);

    const el = document.getElementById("modalFechas");
    if (el && window.bootstrap?.Modal) {
        const modal = bootstrap.Modal.getInstance(el);
        if (modal) modal.hide();
    }

    filtrarProyecto();
}

function listMotivo() {
    $.get("../api/v1/armorcar/getTemplates", {}, function (returned) {

        if (!returned.error) {
            returned.data.forEach(function (template) {
                $("#motivo").append(`<option value="${template.id_plantilla}">${template.nombre}</option>`);
            });
            filtrarProyecto();
        }
    }, 'json')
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

function escapeTaskHtml(value) {
    return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function formatDateTimeLocal(value) {
    if (!value) return "";
    return String(value).replace(" ", "T").slice(0, 16);
}

function renderSavedFilesList(imagenes) {
    if (!Array.isArray(imagenes) || !imagenes.length) {
        return `<div class="small text-muted mt-2">No hay archivos registrados.</div>`;
    }

    const items = imagenes.map(function (img, index) {
        const raw = img.image || img.imagen || "";
        if (!raw) {
            return "";
        }

        const lower = String(raw).toLowerCase();
        const isImage = /\.(png|jpe?g|gif|webp|bmp|svg)$/.test(lower);
        const safeUrl = escapeTaskHtml(raw);
        const safeLabel = escapeTaskHtml("Archivo " + (index + 1));

        if (isImage) {
            return `
                <a href="${safeUrl}" target="_blank" class="me-2 mb-2 d-inline-block">
                    <img src="${safeUrl}" alt="${safeLabel}" style="width:90px;height:90px;object-fit:cover;border-radius:10px;border:1px solid #dbe2ea;">
                </a>
            `;
        }

        return `
            <a href="${safeUrl}" target="_blank" class="btn btn-sm btn-outline-secondary me-2 mb-2">
                <i class="ri-attachment-2"></i> ${safeLabel}
            </a>
        `;
    }).join("");

    return `<div class="mt-2">${items}</div>`;
}

function renderCompletedTaskBlock(tarea, id_proyecto) {
    const editPct = 0;
    const safeNombre = escapeTaskHtml(tarea.nombre || "");
    const safeValor = escapeTaskHtml(tarea.valor || "");

    if (tarea.tipo == "T") {
        return `
            <div class="alert alert-success py-2 mb-2">
                <div class="fw-bold mb-1">${safeNombre}</div>
                <div class="small">Tarea guardada. Puedes actualizar el contenido desde este mismo modal.</div>
            </div>
            <button type="button" onclick="updateTareaNoImagen(this, ${tarea.id_tarea}, ${tarea.id_hito}, '${tarea.tipo}', ${id_proyecto}, '${editPct}')" class="btn btn-warning">Actualizar</button>
            <div class="mb-2 mt-2">
                <label class="form-label">${safeNombre}</label>
                <textarea id="tarea-${tarea.id_tarea}" class="form-control" placeholder="Complete ${safeNombre}" rows="5">${safeValor}</textarea>
            </div>
            <hr>
        `;
    }

    if (tarea.tipo == "D") {
        return `
            <div class="alert alert-success py-2 mb-2">
                <div class="fw-bold mb-1">${safeNombre}</div>
                <div class="small">Tarea guardada. Puedes actualizar la fecha y hora.</div>
            </div>
            <button type="button" onclick="updateTareaNoImagen(this, ${tarea.id_tarea}, ${tarea.id_hito}, '${tarea.tipo}', ${id_proyecto}, '${editPct}')" class="btn btn-warning">Actualizar</button>
            <div class="mb-2 mt-2">
                <label class="form-label">${safeNombre}</label>
                <input type="datetime-local"
                    id="tarea-${tarea.id_tarea}"
                    class="form-control"
                    value="${escapeTaskHtml(formatDateTimeLocal(tarea.valor))}"
                    placeholder="Seleccione fecha y hora">
            </div>
            <hr>
        `;
    }

    if (tarea.tipo == "P") {
        return `
            <div class="alert alert-success py-2 mb-2">
                <div class="fw-bold mb-1">${safeNombre}</div>
                <div class="small">Archivos registrados. Puedes agregar nuevas imágenes.</div>
            </div>
            ${renderSavedFilesList(tarea.imagenes)}
            <button type="button" onclick="updateTask(this, ${tarea.id_tarea}, ${tarea.id_hito}, '${tarea.tipo}', ${id_proyecto}, '${editPct}')" class="btn btn-warning mt-2">Actualizar imágenes</button>
            <div class="mb-2 mt-2">
                <label class="form-label">${safeNombre}</label>
                <input type="file" accept="image/*" id="tarea-${tarea.id_tarea}" class="form-control">
            </div>
            <hr>
        `;
    }

    if (tarea.tipo == "F") {
        return `
            <div class="alert alert-success py-2 mb-2">
                <div class="fw-bold mb-1">${safeNombre}</div>
                <div class="small">Archivos registrados. Puedes agregar nuevos adjuntos.</div>
            </div>
            ${renderSavedFilesList(tarea.imagenes)}
            <button type="button" onclick="updateTask(this, ${tarea.id_tarea}, ${tarea.id_hito}, '${tarea.tipo}', ${id_proyecto}, '${editPct}')" class="btn btn-warning mt-2">Actualizar archivos</button>
            <div class="mb-2 mt-2">
                <label class="form-label">${safeNombre}</label>
                <input type="file" accept=".doc,.docx,.pdf" id="tarea-${tarea.id_tarea}" class="form-control">
            </div>
            <hr>
        `;
    }

    if (tarea.tipo == "C") {
        return `
            <div class="alert alert-success py-2 mb-2">
                <div class="fw-bold mb-1">${safeNombre}</div>
                <div class="small">El formulario ya fue registrado. Puedes revisar el detalle y editarlo desde aquí.</div>
            </div>
            <button type="button"
                class="btn btn-warning w-100"
                onclick="abrirFormularioDesdeTarea(${tarea.id_tarea}, ${id_proyecto}, '0', true)">
                <i class="ri-file-edit-line"></i> Ver o editar formulario guardado
            </button>
            <hr>
        `;
    }

    if (tarea.tipo == "L") {
        return `
            <div class="alert alert-success d-flex align-items-start gap-2" role="alert">
                <i class="ri-checkbox-circle-line fs-4"></i>
                <div class="flex-grow-1">
                    <div class="fw-bold">${safeNombre}</div>
                    <div class="small">La ubicación ya fue guardada.</div>
                    ${tarea.valor ? `<div class="small mt-1"><b>Detalle:</b> ${safeValor}</div>` : ""}
                    <div class="small mt-2 text-muted">La edición de ubicación en Kanban no está disponible porque el endpoint de actualización no existe en este módulo.</div>
                </div>
            </div>
            <hr>
        `;
    }

    return `
        <div class="alert alert-success d-flex align-items-start gap-2" role="alert">
            <i class="ri-checkbox-circle-line fs-4"></i>
            <div class="flex-grow-1">
                <div class="fw-bold">${safeNombre}</div>
                <div class="small">Esta tarea ya fue completada.</div>
            </div>
        </div>
        <hr>
    `;
}
async function filtrarProyecto() {
    try {
        const motivo = $("#motivo").val();
        const date_start = $("#date_start_hidden").val();
        const date_end = $("#date_end_hidden").val();

        const searchText = ($("#searchText").val() || "").toLowerCase().trim();

        if (!date_start || !date_end) {
            // si por algo viene vacío, lo seteamos al default y seguimos
            setFechasDefaultMesActual();
        }
        if ($("#date_start_hidden").val() > $("#date_end_hidden").val()) {
            Swal.fire({ icon: "warning", title: "Rango inválido", text: "La Fecha inicio no puede ser mayor a la Fecha fin." });
            return;
        }

        // ✅ limpiar y resetear
        $("#listHitos").empty();
        CompanyList = [];

        // ✅ destruir dragula anterior
        if (drake) {
            drake.destroy();
            drake = null;
        }

        const returnedId = await postJSON("../api/v1/armorcar/getTemplateById/", {
            id_plantilla: motivo,
            date_start: $("#date_start_hidden").val(),
            date_end: $("#date_end_hidden").val(),

        });

        if (!returnedId || returnedId.error) return;

        console.log("ESTE ES EL ARRAY DE TEMPLATE")
        console.log(returnedId)
        // Helpers
        const safe = (v, d = "—") => (v === null || v === undefined || v === "" ? d : v);
        const first = (x) => (Array.isArray(x) ? (x[0] || {}) : (x || {}));

        // ✅ Pintar columnas
        (returnedId.proyecto || []).forEach((hitos) => {
            $("#listHitos").append(`
        <div class="tasks" id="tasksList-${hitos.id_hitoPlantilla}">
          <div class="d-flex task-header justify-content-between align-items-center">
            <h5 class="m-0">${safe(hitos.nombre, "Hito")}</h5>
            <span class="counter" id="totalProject-${hitos.id_hitoPlantilla}">0</span>
          </div>

          <div id="task-list-${hitos.id_hitoPlantilla}"
               data-name="${safe(hitos.nombre, "")}"
               class="task-list-items">
          </div>
        </div>
      `);

            const container = document.getElementById(`task-list-${hitos.id_hitoPlantilla}`);
            if (container) CompanyList.push(container);
        });

        $("#listHitos").append(`
        <div class="tasks" id="tasksList-${FINALIZADO_COLUMN_ID}">
          <div class="d-flex task-header justify-content-between align-items-center">
            <h5 class="m-0">Finalizado</h5>
            <span class="counter" id="totalProject-${FINALIZADO_COLUMN_ID}">0</span>
          </div>
          <div id="task-list-${FINALIZADO_COLUMN_ID}"
               data-name="Finalizado"
               class="task-list-items">
          </div>
        </div>
      `);

        // ✅ Pintar cards
        let totalFinalizados = 0;
        await Promise.all(
            (returnedId.proyecto || []).map(async (hitos) => {
                let totalProyect = 0;
                const $list = $("#task-list-" + hitos.id_hitoPlantilla);
                $list.empty();

                const cardsHito = await Promise.all(
                    (hitos.listProject || []).map(async (project) => {
                        // ✅ cards SOLO del hito actual
                        if (!project?.proyectosTask) return null;
                        if (hitos.nombre !== project.proyectosTask.nombre) return null;

                        const returnedProject = await postJSON("../api/v1/armorcar/getHitosByProjectKanban", {
                            id_proyecto: project.proyectosTask.id_proyecto,
                        });
                        if (!returnedProject || returnedProject.error) return null;

                        const cita = (returnedProject.guias && returnedProject.guias[0]) || {};
                        const cliente = cita.cliente || [];
                        const plan = first(cita.planes);
                        const taller = first(cita.taller);
                        const vehic = first(cita.vehiculo);

                        const clienteNombre = safe(cliente[0]?.nombre);
                        const placa = safe(vehic.placa);
                        const codigoArmorcar = safe(vehic.codigo_armocar || vehic.codigo_armorcar);
                        const modeloDesc = safe(first(vehic.modelo).descripcion || vehic.modelo?.descripcion);
                        const marcaDesc = safe(first(vehic.marca).descripcion || vehic.marca?.descripcion);
                        const planNombre = safe(plan.nombre);
                        const tallerNombre = safe(taller.nombre);
                        const motivoTxt = safe(cita.motivo_cita);



                        const rawPct = first(returnedProject.proyecto).porcentaje;
                        const pct = Number.isFinite(Number(rawPct)) ? Math.round(Number(rawPct)) : 0;
                        console.log("ESTE ES EL pct" + pct)
                        const isDone = pct >= 100;

                        // ✅ filtro por texto (cliente/placa/código/plan/marca/modelo)
                        const searchBlob = [
                            clienteNombre, placa, codigoArmorcar, modeloDesc, marcaDesc, planNombre, tallerNombre, motivoTxt
                        ].join(" ").toLowerCase();

                        if (searchText && !searchBlob.includes(searchText)) return null;

                        const estadoTxt = safe(cita.status || "AGENDADO");
                        const badgeCompletado = isDone ? `<span class="badge bg-success ms-1">Completado</span>` : "";

                        const estadoBadge = isDone
                            ? `<span class="badge bg-success">Completado</span>`
                            : `<span class="badge bg-secondary">${estadoTxt}</span>`;

                        let stringPlantilla = "";
                        if (pct <= 0 || isNaN(pct)) {
                            stringPlantilla = `
                <button class="btn btn-light btn-sm me-2" type="button"
                        onclick="cambiarPlantilla(${first(returnedProject.proyecto).id_proyecto})">
                  <i class="ri-swap-line"></i> Plantilla
                </button>`;
                        }

                        const html = `
              <div class="card kanban-card border-0 shadow-sm mb-0"
                   data-search="${searchBlob.replace(/"/g, '&quot;')}">
                <div class="card-body">

                  <input type="hidden" name="hito" value="${project.proyectosTask.id_hito}">
                  <input type="hidden" name="proyecto" value="${project.proyectosTask.id_proyecto}">

                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                      <p class="kanban-title">
                        ${clienteNombre} ${badgeCompletado}
                      </p>
                      <div class="kanban-sub">${motivoTxt}</div>
                    </div>
                    <div>${estadoBadge}</div>
                  </div>

                  <div class="mt-2 kanban-meta">
                    <div><i class="mdi mdi-car-info"></i> Placa: <b>${placa}</b> · Código: <b>${codigoArmorcar}</b></div>
                    <div>Marca: <b>${marcaDesc}</b> · Modelo: <b>${modeloDesc}</b></div>
                    <div>Plan: <b>${planNombre}</b> · Taller: <b>${tallerNombre}</b></div>
                  </div>

                  <div class="mt-2">
                    <div class="d-flex justify-content-between small text-muted">
                      <span>Progreso</span><span><b>${isNaN(pct) ? 0 : pct}%</b></span>
                    </div>
                    <div class="kanban-progress">
                      <div style="width:${Math.min(100, isNaN(pct) ? 0 : pct)}%"></div>
                    </div>
                  </div>

                  <div class="mt-3 d-flex justify-content-end gap-2">
                    ${stringPlantilla}
                    <a class="btn btn-outline-info btn-sm"
                       href="detalle_proyecto.php?id_proyecto=${project.proyectosTask.id_proyecto}">
                      <i class="uil-clipboard-alt"></i> Ver
                    </a>

                    <button type="button" class="btn btn-primary btn-sm"
                            onclick="viewTareas(${project.proyectosTask.id_hito}, ${project.proyectosTask.id_proyecto})">
                      <i class="uil-clipboard-alt"></i> Tareas
                    </button>
                  </div>

                </div>
              </div>
            `;

                        return { isDone, html };
                    })
                );

                const cardsPendientes = cardsHito.filter((item) => item && !item.isDone);
                const cardsFinalizados = cardsHito.filter((item) => item && item.isDone);

                totalProyect += cardsPendientes.length;
                totalFinalizados += cardsFinalizados.length;

                $list.append(cardsPendientes.map(x => x.html).join(""));
                $("#totalProject-" + hitos.id_hitoPlantilla).text(totalProyect);
            })
        );

        const $finalizados = $("#task-list-" + FINALIZADO_COLUMN_ID);
        $finalizados.empty();

        const finalizadosHtml = [];
        await Promise.all(
            (returnedId.proyecto || []).map(async (hitos) => {
                const cardsHito = await Promise.all(
                    (hitos.listProject || []).map(async (project) => {
                        if (!project?.proyectosTask) return null;
                        if (hitos.nombre !== project.proyectosTask.nombre) return null;

                        const returnedProject = await postJSON("../api/v1/armorcar/getHitosByProjectKanban", {
                            id_proyecto: project.proyectosTask.id_proyecto,
                        });
                        if (!returnedProject || returnedProject.error) return null;

                        const cita = (returnedProject.guias && returnedProject.guias[0]) || {};
                        const cliente = cita.cliente || [];
                        const plan = first(cita.planes);
                        const taller = first(cita.taller);
                        const vehic = first(cita.vehiculo);

                        const clienteNombre = safe(cliente[0]?.nombre);
                        const placa = safe(vehic.placa);
                        const codigoArmorcar = safe(vehic.codigo_armocar || vehic.codigo_armorcar);
                        const modeloDesc = safe(first(vehic.modelo).descripcion || vehic.modelo?.descripcion);
                        const marcaDesc = safe(first(vehic.marca).descripcion || vehic.marca?.descripcion);
                        const planNombre = safe(plan.nombre);
                        const tallerNombre = safe(taller.nombre);
                        const motivoTxt = safe(cita.motivo_cita);

                        const rawPct = first(returnedProject.proyecto).porcentaje;
                        const pct = Number.isFinite(Number(rawPct)) ? Math.round(Number(rawPct)) : 0;
                        const isDone = pct >= 100;

                        const searchBlob = [
                            clienteNombre, placa, codigoArmorcar, modeloDesc, marcaDesc, planNombre, tallerNombre, motivoTxt
                        ].join(" ").toLowerCase();

                        if (!isDone) return null;
                        if (searchText && !searchBlob.includes(searchText)) return null;

                        const estadoTxt = safe(cita.status || "AGENDADO");
                        const estadoBadge = `<span class="badge bg-success">Completado</span>`;

                        return `
              <div class="card kanban-card border-0 shadow-sm mb-0"
                   data-search="${searchBlob.replace(/"/g, '&quot;')}">
                <div class="card-body">
                  <input type="hidden" name="hito" value="${project.proyectosTask.id_hito}">
                  <input type="hidden" name="proyecto" value="${project.proyectosTask.id_proyecto}">

                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                      <p class="kanban-title">
                        ${clienteNombre} <span class="badge bg-success ms-1">Completado</span>
                      </p>
                      <div class="kanban-sub">${motivoTxt}</div>
                    </div>
                    <div>${estadoBadge}</div>
                  </div>

                  <div class="mt-2 kanban-meta">
                    <div><i class="mdi mdi-car-info"></i> Placa: <b>${placa}</b> · Código: <b>${codigoArmorcar}</b></div>
                    <div>Marca: <b>${marcaDesc}</b> · Modelo: <b>${modeloDesc}</b></div>
                    <div>Plan: <b>${planNombre}</b> · Taller: <b>${tallerNombre}</b></div>
                    <div>Estado: <b>${estadoTxt}</b></div>
                  </div>

                  <div class="mt-2">
                    <div class="d-flex justify-content-between small text-muted">
                      <span>Progreso</span><span><b>100%</b></span>
                    </div>
                    <div class="kanban-progress">
                      <div style="width:100%"></div>
                    </div>
                  </div>

                  <div class="mt-3 d-flex justify-content-end gap-2">
                    <a class="btn btn-outline-info btn-sm"
                       href="detalle_proyecto.php?id_proyecto=${project.proyectosTask.id_proyecto}">
                      <i class="uil-clipboard-alt"></i> Ver
                    </a>

                    <button type="button" class="btn btn-primary btn-sm"
                            onclick="viewTareas(${project.proyectosTask.id_hito}, ${project.proyectosTask.id_proyecto})">
                      <i class="uil-clipboard-alt"></i> Tareas
                    </button>
                  </div>
                </div>
              </div>
            `;
                    })
                );

                finalizadosHtml.push(...cardsHito.filter(Boolean));
            })
        );

        $finalizados.append(finalizadosHtml.join(""));
        $("#totalProject-" + FINALIZADO_COLUMN_ID).text(totalFinalizados);

        // ✅ Inicializar Dragula UNA SOLA VEZ
        if (typeof dragula === "undefined") {
            console.error("❌ Dragula no está cargado.");
            return;
        }

        drake = dragula(CompanyList, {
            moves: function (el, source, handle) {
                return !handle.closest("button, a, input, select, textarea, label");
            },
        });

        // feedback visual
        drake.on("over", function (el, container) {
            container.classList.add("drag-over");
        });
        drake.on("out", function (el, container) {
            container.classList.remove("drag-over");
        });

        drake.on("drop", async function (el, target) {
            if (target) target.classList.remove("drag-over");

            let totalPorcentaje = 0;
            let numero_tarea = 0;

            const targetName = $(target).data("name");
            const id_hito = $(el).find('input[name="hito"]').val();
            const id_proyecto = $(el).find('input[name="proyecto"]').val();

            try {
                const returned = await postJSON("../api/v1/armorcar/getHitosByProject", { id_proyecto });

                if (!returned || returned.error) return;

                (returned.data || []).forEach((t) => (numero_tarea += parseInt(t.num_tarea || 0)));
                totalPorcentaje = numero_tarea > 0 ? (100 / parseFloat(numero_tarea)) : 0;

                const returnedDropData = await postJSON("../api/v1/armorcar/dropKanban", {
                    id_hito,
                    id_proyecto,
                    nombre_hitoDestino: targetName,
                    totalPorcentaje,
                });

                if (!returnedDropData || returnedDropData.error) return;

                await filtrarProyecto();
                toastr.success("Tarea movida con éxito.");
            } catch (e) {
                console.error(e);
            }
        });

    } catch (error) {
        console.error(error);
    }
}



/* AGREGAR PLANTILLA A PROYECTO */
function agregarPlantilla(id_proyecto) {
    id_plantilla = $("#selectTemplate" + id_proyecto).val();
    $.post('../api/v1/armorcar/createProject', {
        id_proyecto: id_proyecto,
        id_plantilla: id_plantilla
    }, function (proyecto) {
        if (proyecto["error"] == false) {
            SweetAlert("url_success", proyecto["msg"], "proyectos.php");
        } else {
            SweetAlert("error", proyecto["msg"]);
        }
    }, 'json');
}
/* AGREGAR PLANTILLA A PROYECTO */

/* CAMBIAR PLANTILLA DEL PROYECTO */
function cambiarPlantilla(id_proyecto, id_tipo) {

    $("#modalTrackers").text("")
    //$("#cuerpoDelete").remove(); 
    $("#modalTrackers").append(
        `<button type="button" class="btn btn-outline-info rounded-pill hide" data-bs-toggle="modal" data-bs-target="#scrollable-modal2" id="modal2"><i class="ri-add-line"></i> ADD NEW</button>
    <div class="modal fade" id="scrollable-modal2" tabindex="-1" role="dialog" aria-labelledby="scrollableModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableModalTitle">Cambiar Plantilla</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-hidden="true" id="guardar"></button>
                </div>
                <div class="modal-body">
                    <div class="col-sm-12 col-lg-12">
                        <h3 class="header-title mb-3 mt-3">Elegir plantilla</h3>
                        <label for="agreements" class="form-label">Proyecto</label>
                    </div>
                    <div class="col-sm-12 col-lg-12" id="cuerpo">
                        <select id="selectTemplate${id_proyecto}" class="form-select">
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary" onclick="cambiar(${id_proyecto})">Guardar</button>
                </div>
            </div>
        </div>
    </div>`
    );

    document.getElementById('modal2').style.display = 'none';
    document.getElementById('modal2').click();
    $("#modal2").remove();

    //$("#cuerpoDelete").remove();
    /* TRAER LAS PLANTILLA DISPONIBLES */
    $.get('../api/v1/armorcar/getTemplates', {}, function (proyecto) {

        if (proyecto["error"] == false) {
            $("#selectTemplate" + id_proyecto).text("")
            proyecto['data'].forEach(function (member) {
                $("#selectTemplate" + id_proyecto).append(`
                    <option value="${member["id_plantilla"]}">${member["nombre"]}</option>
                `);
            });
        }
    }, 'json');
    /* TRAER LAS PLANTILLA DISPONIBLES */
}
/* CAMBIAR PLANTILLA DEL PROYECTO */

function cambiar(id_proyecto) {
    var id_plantilla = $("#selectTemplate" + id_proyecto).val();

    //limpiar proyecto
    $.post('../api/v1/armorcar/deleteProjectTemplate', {
        id_proyecto: id_proyecto,
        id_plantilla: id_plantilla
    }, function (proyecto) {
        if (proyecto["error"] == false) {
            //SweetAlert("url_success", proyecto["msg"], "trackers.php");

            /* AGREGAR NUEVA PLANTILLA A PROYECTO */
            $.post('../api/v1/armorcar/createProject', {
                id_proyecto: id_proyecto,
                id_plantilla: id_plantilla
            }, function (proyecto) {
                if (proyecto["error"] == false) {
                    filtrarProyecto()
                } else {
                    SweetAlert("error", proyecto["msg"]);
                }
            }, 'json');
            /* AGREGAR NUEVA PLANTILLA A PROYECTO */

        } else {
            //SweetAlert("error", proyecto["msg"]); 
        }
    }, 'json');
}


function filtro() {
    var dateStart = $("#date_start").val();
    var dateEnd = $("#date_end").val();
    if (dateStart == "" || dateEnd == "") {
        SweetAlert("error", "Debes seleccionar un rango de fechas válido");
    } else {
        if (dateStart > dateEnd) {
            SweetAlert("error", "La fecha inicio no debe ser mayor a la fecha final");
        } else {
            $.post('../api/v1/armorcar/obtenerProjectsTracker/', { dateStart: dateStart, dateEnd: dateEnd }, function (returned) {
                var stringPlantilla;
                if (returned["error"] == false) {
                    $('#table').dataTable().fnClearTable();
                    $('#table').dataTable().fnDraw();
                    $('#table').dataTable().fnDestroy();
                    returned["data"].forEach(function (data) {
                        if ((parseInt(data["porcentaje"]) == "0") || (data["porcentaje"] == "")) {
                            stringPlantilla = `<a onclick="cambiarPlantilla(${data["id_proyecto"]})" class="action-icon" title="register template"> <i class="ri-swap-line"></i></a>`;
                        } else {
                            stringPlantilla = '';
                        }

                        if (data["estado"] == 'A') {
                            var etiqueta = "<h5><span class='badge badge-info-lighten'><i class='mdi mdi-bitcoin'></i> Ongoing </span></h5>"
                        } else if (data["estado"] == 'C') {
                            var etiqueta = "<h5><span class='badge badge-success-lighten'><i class='mdi mdi-bitcoin'></i> Completed </span></h5>"
                        } else if (data["estado"] == 'E') {
                            var etiqueta = "<h5><span class='badge badge-danger-lighten'><i class='mdi mdi-bitcoin'></i> Cancelled </span></h5>"
                        }
                        var milestone;
                        if (data["porcentaje"] == "0") {
                            milestone = "<h4><span class='badge badge-info-lighten'><i class='mdi mdi-bitcoin'></i> Creado </span></h4>";
                        } else if (data["porcentaje"] == "100") {
                            milestone = "<h4><span class='badge badge-success-lighten'><i class='mdi mdi-bitcoin'></i> Completado </span></h4>";
                        }
                        else if (data["porcentaje"] < "100" || data["porcentaje"] > "0") {
                            milestone = "<h4><span class='badge badge-secondary-lighten'><i class='mdi mdi-bitcoin'></i> En proceso </span></h4>";
                        }
                        if (data["id_plantilla"] == "") {
                            $("#trackers").append(`
                                <tr>
    
                                    <td>
                                        <a onclick="agregarPlantilla(${data["id_proyecto"]})" class="font-18 botones" title="register template"> <i class="ri-save-3-line"></i></a> 
                                        <!--a href="javascript:void(0);" class="action-icon"> <i class="mdi mdi-square-edit-outline"></i></!--a>
                                        <a onclick="deleteProject(${data["id_proyecto"]})" class="font-18 botones"> <i class="mdi mdi-delete text-danger"></i></a>
                                    </td>
    
                                    <td style="width:300px;">
                                        <select id="selectTemplate${data["id_proyecto"]}" class="form-select">
                                        </select>
                                    </td>
                                    <td>
                                        ${data["info_lead"][0]["firstName"] + " " + data["info_lead"][0]["lastName"]}
                                    </td>
                                    <td>
                                        ${data["info_lead"][0]["addres"]}
                                    </td>
                                    <td>
                                        ${etiqueta}
                                    </td>
                                    <td>
                                        <div role="progressbar2" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100" style="--value:0"></div>
                                    </td>
                                    <td>
                                        ${data["fecha_creacion"]}  
                                    </td>
                                    <td>
                                        ${data["created_at"]}  
                                    </td>
    
                                </tr>
                            `);
                            $.get('../api/v1/armorcar/getTemplates/' + id_empresa, function (proyect) {
                                //proyect = JSON.parse(returnedDa);
                                //console.log(proyecto);
                                if (proyect["error"] == false) {
                                    proyect['data'].forEach(function (membe) {
                                        $("#selectTemplate" + data["id_proyecto"]).append(`
                                            <option value="${membe["id_plantilla"]}">${membe["nombre"]}</option>
                                        `);
                                    });
                                }
                            }, 'json');
                        } else {
                            var chasis = ""
                            var generador = ""
                            if (data["info_lead"][0]["chasis"] == "N") {
                                chasis = "No"
                            } else {
                                chasis = "Si"
                            }

                            if (data["info_lead"][0]["generador"] == "N") {
                                generador = "No"
                            } else {
                                generador = "Si"
                            }
                            $("#trackers").append(`
                            <tr>
    
                                <td>
                                    ${stringPlantilla}
                                    <a href="detalle_proyecto.php?id_proyecto=${data["id_proyecto"]}" class="text-info botones" title="view project"> Ver </a>
                                    <!-- <a onclick="deleteProject(${data["id_proyecto"]})" class="font-18 botones"> <i class="mdi mdi-delete text-danger"></i></a> -->
                                </td>
    
                                <td>
                                    ${data["plantilla"][0]["nombre"]}
                                </td>
                                <td>
                                    ${data["info_lead"][0]["booking"]}
                                </td>
                                <td>
                                    ${data["info_lead"][0]["orden"]}
                                </td>
                                <td>
                                    ${data["info_lead"][0]["cliente"]}
                                </td>
                                <td>
                                    ${data["info_lead"][0]["chofer"]}
                                </td>
                                <td>
                                    ${data["info_lead"][0]["fecha_emision"]}
                                </td>
                                <td>
                                    ${data["info_lead"][0]["punto_llegada"]}
                                </td>
                                <td>
                                    ${data["info_lead"][0]["tipo_ctner"]}
                                </td>
                                <td>
                                    ${data["info_lead"][0]["tipo_viaje"]}
                                </td>
                                <td>
                                    ${data["info_lead"][0]["terminal"]}
                                </td>
                                <td>
                                    ${chasis}
                                </td>
                                <td>
                                    ${generador}
                                </td>
    
                                <td>
                                    ${milestone}
                                </td>
                                <td>
                                    <div role="progressbar2" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100" style="--value:${parseFloat(data["porcentaje"]).toFixed()}"></div>
                                </td>
                                <td>
                                    ${data["created_at"]}  
                                </td>
    
                            </tr>
                        `);
                        }
                    });
                    $("#table").DataTable({
                        responsive: true,
                        "language": {
                            "url": "//cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json"
                        },
                    });
                } else {
                    $("#trackers").append(`
                        <tr>
                            <td>No data available in table</td>
                        <tr>
                    `);
                }
            }, 'json');
        }
    }
}

function deleteProject(id_proyecto) {
    swal({
        title: "Guardian Solar",
        text: "Are you sure you want to delete project?",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#27b394",
        confirmButtonText: "Yes",
        cancelButtonText: 'No',
        closeOnConfirm: false
    }, function () {
        $.post('../api/v1/armorcar/deleteProjectComplete', {
            id_proyecto: id_proyecto
        }, function (returnedData) {
            proyecto = JSON.parse(returnedData);
            if (proyecto["error"] == false) {
                SweetAlert("url_success", proyecto["msg"], "trackers.php");
            }
        });
    });

}


function buscar() {

    var consulta = '';

    var id_state = $('#id_state').val();
    var id_office = $('#id_office').val();
    var id_team = $('#id_team').val();
    //var id_date      = $('#fechaActiva').val();
    var id_closer = $('#id_closer').val();
    var id_template = $('#id_template').val();


    if (id_state != "0") {
        consulta = ` AND p.estado = '${id_state}'`;
    }

    if (id_office != "0") {
        consulta = consulta + ` AND e.id_oficina = '${id_office}'`;
    }

    if (id_team != "0") {
        consulta = consulta + ` AND e.id_equipo = '${id_team}'`;
    }

    if ($('#fechaActiva').is(':checked')) {
        var fecha1 = $('#fecha1').val();
        var fecha2 = $('#fecha2').val();

        //fecha2 = new Date(fecha2);
        //fecha2 = fecha2.getFullYear()+"-"+(fecha2.getMonth()+1)+"-"+(fecha2.getDate()+1);

        consulta = consulta + ` AND p.created_at BETWEEN '${fecha1}' AND '${fecha2}'`;
    }

    if (id_closer != "0") {
        consulta = consulta + ` AND l.id_usuario = '${id_closer}'`;
    }

    if (id_template != "0") {
        consulta = consulta + ` AND p.id_plantilla = '${id_template}'`;
    }


    $.get('../api/v1/armorcar/getPermisos/' + id_principal, {}, function (returnedDat) {
        proyecto = JSON.parse(returnedDat);
        //console.log(proyecto);
        if (proyecto["error"] == false) {
            proyecto['data'].forEach(function (member) {
                //console.log(member);
                if (member["permiso"] == "Project_Management") {
                    //+member["levels"]+"&"+id_principal

                    $.post('../api/v1/armorcar/obtenerProjectsTrackerFiltro/', {
                        levels: member["levels"],
                        id_principal: id_principal,
                        consulta: consulta,
                    }, function (returned) {
                        console.log(returned);
                        var stringPlantilla;
                        if (returned["error"] == false) {

                            $("#table_wrapper").remove();
                            $("#basic-datatable-preview").append(`
                            <table id="table" class="table w-100 nowrap">
                                <thead>
                                    <tr>
                                        <th style="width: 125px;">Action</th>
                                        <th style="width:300px;">Template</th>
                                        <th>Customer</th>
                                        <th>Address</th>
                                        <th>Status</th>
                                        <th style="width: 125px;" >Progress</th>
                                        <th>Date</th>
                                        <th>Date Create</th> 
                                    </tr>
                                </thead>
                            
                                <tbody id="trackers">

                                </tbody>
                            </table> 
                            `);

                            returned["data"].forEach(function (data) {

                                if ((parseInt(data["porcentaje"]) == "0") || (data["porcentaje"] == "")) {
                                    stringPlantilla = `<a onclick="cambiarPlantilla(${data["id_proyecto"]}, '${data["plantilla"][0]["validar_ruta"]}')" class="action-icon" title="register template"> <i class="ri-swap-line"></i></a>`;
                                } else {
                                    stringPlantilla = '';
                                }

                                if (data["estado"] == 'A') {
                                    var etiqueta = "<h5><span class='badge badge-info-lighten'><i class='mdi mdi-bitcoin'></i> Ongoing </span></h5>"
                                } else if (data["estado"] == 'C') {
                                    var etiqueta = "<h5><span class='badge badge-success-lighten'><i class='mdi mdi-bitcoin'></i> Completed </span></h5>"
                                } else if (data["estado"] == 'E') {
                                    var etiqueta = "<h5><span class='badge badge-danger-lighten'><i class='mdi mdi-bitcoin'></i> Cancelled </span></h5>"
                                }

                                if (data["id_plantilla"] == "") {
                                    //if(data["porcentaje"] == "0"){ 

                                    $("#trackers").append(`
                                        <tr>

                                            <td>
                                                <a onclick="agregarPlantilla(${data["id_proyecto"]})" class="action-icon" title="register template"> <i class="ri-save-3-line"></i></a> 
                                                <!--a href="javascript:void(0);" class="action-icon"> <i class="mdi mdi-square-edit-outline"></i></!--a>
                                                <a onclick="deleteProject(${data["id_proyecto"]})" class="action-icon"> <i class="mdi mdi-delete text-danger"></i></a>
                                            </td>
                                        
                                            <td style="width:300px;">
                                                <select id="selectTemplate${data["id_proyecto"]}" class="form-select">
                                                </select>
                                            </td>
                                            <td>
                                                ${data["info_lead"][0]["firstName"] + " " + data["info_lead"][0]["lastName"]}
                                            </td>
                                            <td>
                                                ${data["info_lead"][0]["addres"]}
                                            </td>
                                            <td>
                                                ${etiqueta}
                                            </td>
                                            <td>
                                                <div role="progressbar2" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100" style="--value:0"></div>
                                            </td>
                                            <td>
                                                ${data["fecha_creacion"]}  
                                            </td>
                                            <td>
                                                ${data["created_at"]}  
                                            </td>

                                        </tr>
                                    `);
                                    $.get('../api/example/bluenergy/getTemplates/' + id_empresa, function (returnedDat) {
                                        proyecto = JSON.parse(returnedDat);
                                        //console.log(proyecto);
                                        if (proyecto["error"] == false) {
                                            proyecto['data'].forEach(function (member) {
                                                $("#selectTemplate" + data["id_proyecto"]).append(`
                                                    <option value="${member["id_plantilla"]}">${member["nombre"]}</option>
                                                `);
                                            });
                                        }
                                    });
                                } else {
                                    $("#trackers").append(`
                                        <tr>

                                            <td>
                                                ${stringPlantilla}
                                                <a href="detalle_proyecto.php?id_proyecto=${data["id_proyecto"]}" class="text-info" title="view project"> View </a>
                                                <a onclick="deleteProject(${data["id_proyecto"]})" class="action-icon"> <i class="mdi mdi-delete text-danger"></i></a>
                                            </td>

                                            <td style="width:300px;">
                                                ${data["plantilla"][0]["nombre"]}
                                            </td>
                                            <td>
                                                ${data["info_lead"][0]["firstName"] + " " + data["info_lead"][0]["lastName"]}
                                            </td>
                                            <td>
                                                ${data["info_lead"][0]["addres"]}
                                            </td>
                                            <td>
                                                ${etiqueta}
                                            </td>
                                            <td>
                                                <div role="progressbar2" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100" style="--value:${data["porcentaje"]}"></div>
                                            </td>
                                            <td>
                                                ${data["fecha_creacion"]}
                                            </td>
                                            <td>
                                                ${data["created_at"]}  
                                            </td>

                                        </tr>
                                    `);
                                }
                            });

                            $("#table").DataTable({
                                "order": [[7, "desc"]],
                                "ordering": true,
                                "scrollX": true,
                            });


                        } else {
                            $("#leads").append(`
                                <tr>
                                    <td>No data available in table</td>
                                <tr>
                            `);
                        }
                    }, 'json');

                }
            });
        }
    });
}

function viewTareas(id_hito, id_proyecto) {
    let totalPorcentaje = 0
    let numero_tarea = 0
    $.post('../api/v1/armorcar/getHitosByProject', { id_proyecto: id_proyecto }, function (returned) {
        if (returned["error"] == false) {

            returned.data.forEach(function (num_tarea) {
                numero_tarea += parseInt(num_tarea.num_tarea)
            })

            totalPorcentaje = 100 / parseFloat(numero_tarea)
            FORM_CTX.totalPorcentaje = totalPorcentaje;


            $("#alert").text("")

            $.post('../api/v1/armorcar/geTareasByHitos', { id_hito: id_hito }, function (returned) {

                if (returned["error"] == false) {
                    var task = ""
                    returned.data.forEach(function (tarea) {
                        if (tarea.estado == "A") {
                            if (tarea.tipo == "T") {
                                task += `
                                <button type="button" onclick="updateTareaNoImagen(this, ${tarea.id_tarea}, ${tarea.id_hito}, '${tarea.tipo}', ${id_proyecto}, '${totalPorcentaje}')" class="btn btn-info">Guardar</button>
                                                                                
                                <div class="mb-2 mt-2">
                                    <label for="simpleinput" class="form-label">${tarea.nombre}</label>
                                    <textarea id="tarea-${tarea.id_tarea}" class="form-control" placeholder="Complete ${tarea.nombre}" rows="5"></textarea>
                                </div>
                                <hr>
                            `
                            } else if (tarea.tipo == "L") {
                                task += `
                                <button type="button" onclick="updateTareaUbicacion(this, ${tarea.id_tarea}, ${tarea.id_hito}, '${tarea.tipo}', ${id_proyecto}, '${totalPorcentaje}', '${tarea.nombre}')" class="btn btn-info">Guardar</button>
                                <div class="mb-2 mt-2 row">
                                    <div class="col-lg-12 col-md-12 mt-2">
                                        <label for="simpleinput" class="form-label">Dirección de Ubicación del Chofer</label>
                                        <input type="text" id="direccion-${tarea.id_tarea}" class="form-control" placeholder="Complete la dirección">
                                    </div>
                                    <div class="col-lg-6 col-md-6 mt-2">
                                        <label for="simpleinput" class="form-label">Latitud</label>
                                        <input type="text" id="latitude-${tarea.id_tarea}" class="form-control" placeholder="Complete la latitud">
                                    </div>
                                    <div class="col-lg-6 col-md-6 mt-2">
                                        <label for="simpleinput" class="form-label">Longitud</label>
                                        <input type="text" id="longitude-${tarea.id_tarea}" class="form-control" placeholder="Complete la longitud">
                                    </div>
                                    <div class="mt-2 mb-2 col-lg-12 col-md-12">
                                        <div id="mapTarea-${tarea.id_tarea}" style="height:300px;width:100%;"></div>
                                    </div>
                                </div>                               
                                <hr>
                                
                            `
                                initMapTarea(tarea.id_tarea)
                            } else if (tarea.tipo == "P") {
                                console.log(tarea.id_tarea)
                                task += `
                                <button type="button" onclick="updateTask(this, ${tarea.id_tarea}, ${tarea.id_hito}, '${tarea.tipo}', ${id_proyecto}, '${totalPorcentaje}')" class="btn btn-info">Guardar</button>
                                                                                
                                <div class="mb-2 mt-2">
                                    <label for="simpleinput" class="form-label">${tarea.nombre}</label>
                                    <input type="file" accept="image/*" id="tarea-${tarea.id_tarea}" class="form-control" placeholder="Complete ${tarea.nombre}">
                                </div>
                                <hr>
                            `
                            } else if (tarea.tipo == "F") {
                                console.log(tarea.id_tarea)
                                task += `
                                <button type="button" onclick="updateTask(this, ${tarea.id_tarea}, ${tarea.id_hito}, '${tarea.tipo}', ${id_proyecto}, '${totalPorcentaje}')" class="btn btn-info">Guardar</button>
                                                                                
                                <div class="mb-2 mt-2">
                                    <label for="simpleinput" class="form-label">${tarea.nombre}</label>
                                    <input type="file" accept=".doc,.docx,.pdf" id="tarea-${tarea.id_tarea}" class="form-control" placeholder="Complete ${tarea.nombre}">
                                </div>
                                <hr>
                            `
                            } else if (tarea.tipo == "T") {
                                task += `
                                <button type="button" onclick="updateTareaNoImagen(this, ${tarea.id_tarea}, ${tarea.id_hito}, '${tarea.tipo}', ${id_proyecto}, '${totalPorcentaje}')" class="btn btn-info">Guardar</button>
                                                                                
                                <div class="mb-2 mt-2">
                                    <label for="simpleinput" class="form-label">${tarea.nombre}</label>
                                    <textarea id="simpleinput" class="form-control" placeholder="Complete ${tarea.nombre}" rows="5"> </textarea>
                                </div>
                                <hr>
                            `
                            } else if (tarea.tipo == "C") {
                                // ✅ FORMULARIO
                                task += `
                                    <div class="mb-2">
                                    <label class="form-label">${tarea.nombre}</label>
                                    <button type="button"
                                        class="btn btn-warning w-100"
                                        onclick="abrirFormularioDesdeTarea(${tarea.id_tarea}, ${id_proyecto}, '${totalPorcentaje}')">
                                        <i class="ri-file-list-3-line"></i> Llenar un formulario
                                    </button>
                                    </div>
                                    <hr>
                                `;
                            } else if (tarea.tipo == "D") {
                                task += `
                                    <button type="button"
                                        onclick="updateTareaNoImagen(this, ${tarea.id_tarea}, ${tarea.id_hito}, '${tarea.tipo}', ${id_proyecto}, '${totalPorcentaje}')"
                                        class="btn btn-info">Guardar</button>

                                    <div class="mb-2 mt-2">
                                        <label class="form-label">${tarea.nombre}</label>
                                        <input type="datetime-local"
                                            id="tarea-${tarea.id_tarea}"
                                            class="form-control"
                                            placeholder="Seleccione fecha y hora">
                                    </div>
                                    <hr>
                                `;
                            }
                        } else if (tarea.estado == "C") {
                            task += renderCompletedTaskBlock(tarea, id_proyecto);
                            return;
                        }
                    })
                    $("#alert").append(`
                        <!-- Button trigger modal -->
                        <button type="button" class="btn btn-primary d-none" id="btnTarea" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
                        Launch static backdrop modal
                        </button>
                
                        <!-- Modal -->
                        <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
                            <div class="modal-dialog modal-xl modal-lg modal-centered">
                                <div class="modal-content">
                                <div class="modal-header">
                                    <h3 class="modal-title fw-bold" id="staticBackdropLabel">Completar Tareas</h3>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div>
                                        ${task}
                                    </div>
                                </div>
                                </div>
                            </div>
                        </div>
                    `)
                    $("#btnTarea").click()
                }
            }, 'json')

        }
    }, 'json')

}

/* UPDATE TAREAS NO IMAGENES */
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
                await filtrarProyecto();
                toastr.success("Tarea guardada");
            } else {
                SweetAlert("error", proyecto["msg"]);
            }
        }
    });
}

/* UPDATE TAREAS NO IMAGENES */

function initMapTarea(id_tarea) {

    // let message = "Esta aplicación necesita acceder a su ubicación para proporcionarle mejores servicios. ¿Desea permitir el acceso a su ubicación?";
    // if (confirm(message)) {
    //     getLocation();
    // } else {
    //     console.log("pERMISOS FUERON DENEGADOS POR EL USUARIO")
    // }

    navigator.geolocation.getCurrentPosition((position) => {
        let lat = position.coords.latitude;
        let long = position.coords.longitude;

        let latitude = position.coords.latitude;
        let longitude = position.coords.longitude;


        document.getElementById("latitude-" + id_tarea).value = latitude;
        document.getElementById("longitude-" + id_tarea).value = longitude;

        var locationA = { lat: parseFloat(latitude), lng: parseFloat(longitude) }; // Coordenadas de ejemplo
        mapTarea = new google.maps.Map(document.getElementById('mapTarea-' + id_tarea), {
            zoom: 14,
            center: locationA
        });

        // // directionsDisplay.setMap(mapTarea);

        new google.maps.Marker({
            position: locationA,
            map: mapTarea,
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

function getAddress(lat, lng, id_tarea) {
    const apiKey = 'AIzaSyAO-o5grVvaS5wwq6CFZ3-VBOMBzSclCEg';
    fetch(`https://maps.googleapis.com/maps/api/geocode/json?latlng=${lat},${lng}&key=${apiKey}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'OK') {
                let address = data.results[0].formatted_address;
                console.log(address)
                document.getElementById("direccion-" + id_tarea).value = address;
            } else {
                console.log("No se pudo obtener la direcciÃ³n.");
            }
        })
        .catch(error => {
            console.error('Error al obtener la direcciÃ³n:', error);
            console.log("Error al obtener la direcciÃ³n.");
        });
}

/* UPDATE TAREAS UBICACION */
function updateTareaUbicacion(btn, id_tarea, id_hito, tipo, id_proyecto, totalPorcentaje, nameHito) {
    return withLoading({ btn, modalId: "staticBackdrop", text: "Guardando ubicación..." }, async () => {

        const direccion = $("#direccion-" + id_tarea).val();
        const latitud = $("#latitude-" + id_tarea).val();
        const longitud = $("#longitude-" + id_tarea).val();

        if (!direccion) return;

        const proyecto = await $.post('../api/v1/armorcar/updateTareaLocationKanban', {
            id_tarea,
            valor: "",
            id_proyecto,
            totalPorcentaje,
            direccion,
            latitude: latitud,
            longitude: longitud,
            nameHito
        }, null, 'json');

        if (proyecto["error"] == false) {
            $("#staticBackdrop").modal("hide");
            await filtrarProyecto();
            toastr.success("Tarea completada");
        } else {
            SweetAlert("error", proyecto["msg"]);
        }
    });
}

/* UPDATE TAREAS NO IMAGENES */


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
            await filtrarProyecto();
            toastr.success("Tarea completada");
        } else {
            SweetAlert("error", proyecto["msg"]);
        }
    });
}


async function abrirFormularioDesdeTarea(id_tarea, id_proyecto, totalPorcentaje, cargarGuardado = false) {
    try {
        FORM_CTX = { id_tarea, id_proyecto, id_formulario: null };
        window.__FILES_FORM__ = {};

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

        let respuestasGuardadas = null;
        if (cargarGuardado) {
            const savedResp = await postJSON("../api/v1/armorcar/getFormularioRegistradoByTarea", { id_tarea });
            if (savedResp && !savedResp.error) {
                respuestasGuardadas = savedResp.data;
            }
        }

        $("#formularioBody").html(renderFormularioHTML(form, preguntas, respuestasGuardadas));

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
function renderFormularioHTML(formulario, preguntas, respuestasGuardadas = null) {
    const safe = (v, d = "") => (v === null || v === undefined ? d : v);
    const respuestas = Array.isArray(respuestasGuardadas?.preguntas) ? respuestasGuardadas.preguntas : [];
    const respuestasMap = {};

    respuestas.forEach((item) => {
        respuestasMap[String(item.id_pregunta)] = item;
    });

    let html = `
    <input type="hidden" id="frm_id_formulario" value="${safe(formulario.id_formulario)}">
    <input type="hidden" id="frm_id_tarea" value="${safe(FORM_CTX.id_tarea)}">
    <input type="hidden" id="frm_id_proyecto" value="${safe(FORM_CTX.id_proyecto)}">
  `;

    preguntas.forEach((p, idx) => {
        const idp = p.id_pregunta;
        const tipo = String(p.tipo || "").toUpperCase(); // "ABIERTA" / "CERRADA" o "A"/"C"
        const opciones = Array.isArray(p.opciones) ? p.opciones : [];
        const saved = respuestasMap[String(idp)] || null;
        const savedText = saved?.respuesta_texto || "";
        const savedOptions = Array.isArray(saved?.opciones) ? saved.opciones : [];
        const savedSelected = savedOptions.find((op) => Number(op.marcado) === 1);
        const existingFiles = Array.isArray(saved?.archivos) ? saved.archivos : [];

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
          placeholder="Escriba su respuesta...">${safe(savedText)}</textarea>
      `;
        } else if (tipo === "ARCHIVO" || tipo === "FILE" || tipo === "F") {
            html += `
                <input class="form-control mt-2"
                type="file"
                multiple
                accept="image/*,application/pdf"
                data-id_pregunta="${idp}"
                data-tipo="ARCHIVO"
                data-existing-count="${existingFiles.length}"
                data-existing-files='${safe(JSON.stringify(existingFiles.map((file) => file.ruta || "")))}'
                onchange="handleArchivosPregunta(this)"
                />
                <div class="mt-2" id="preview_arch_${idp}">
                    ${existingFiles.length ? `
                        <div class="small text-muted mb-2">Archivos ya guardados:</div>
                        ${existingFiles.map((file, index) => `
                            <a href="${safe(file.ruta || '')}" target="_blank" class="btn btn-sm btn-outline-secondary me-2 mb-2">
                                <i class="ri-attachment-2"></i> Archivo ${index + 1}
                            </a>
                        `).join("")}
                    ` : ""}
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
                    const checked = savedSelected && Number(savedSelected.id_opcion) === Number(op.id_opcion) ? "checked" : "";
                    html += `
            <div class="form-check">
              <input class="form-check-input mb-2 h5"
                type="radio"
                name="preg_${idp}"
                value="${op.id_opcion}"
                data-id_pregunta="${idp}"
                data-tipo="CERRADA"
                id="op_${op.id_opcion}"
                ${checked}>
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
                        const existingCount = Number(fileInput.data("existing-count") || 0);
                        const existingFilesRaw = fileInput.attr("data-existing-files") || "[]";
                        let existingFiles = [];

                        try {
                            existingFiles = JSON.parse(existingFilesRaw);
                            if (!Array.isArray(existingFiles)) existingFiles = [];
                        } catch (e) {
                            existingFiles = [];
                        }

                        // ✅ si quieres que sea obligatorio:
                        if (!hasFiles && existingCount <= 0) {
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

                $("#formularioBody input[type='file'][data-tipo='ARCHIVO']").each(function () {
                    const idp = Number($(this).data("id_pregunta"));
                    if (archivosPorPregunta[idp]?.length) return;

                    const existingFilesRaw = $(this).attr("data-existing-files") || "[]";
                    try {
                        const existingFiles = JSON.parse(existingFilesRaw);
                        if (Array.isArray(existingFiles) && existingFiles.length) {
                            archivosPorPregunta[idp] = existingFiles;
                        }
                    } catch (e) {
                        // ignora parse inválido
                    }
                });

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

                    // ✅ actualizar kanban/lista
                    await filtrarProyecto();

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

                await filtrarProyecto();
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


function handleArchivosPregunta(input) {
    const idp = Number(input.dataset.id_pregunta);
    const files = Array.from(input.files || []);

    // inicializa
    if (!window.__FILES_FORM__[idp]) window.__FILES_FORM__[idp] = [];

    // agrega (puedes cambiarlo a reemplazar si quieres)
    window.__FILES_FORM__[idp] = window.__FILES_FORM__[idp].concat(files);

    // limpiar input para poder volver a seleccionar el mismo archivo
    input.value = "";

    renderPreviewArchivos(idp);
}

function renderPreviewArchivos(idp) {
    const cont = document.getElementById(`preview_arch_${idp}`);
    if (!cont) return;

    const files = window.__FILES_FORM__[idp] || [];
    if (!files.length) {
        cont.innerHTML = `<div class="text-muted small">No hay archivos seleccionados.</div>`;
        return;
    }

    cont.innerHTML = files.map((f, idx) => {
        const isImg = f.type.startsWith("image/");
        const url = isImg ? URL.createObjectURL(f) : null;

        return `
      <div class="d-flex align-items-center gap-2 border rounded p-2 mb-2">
        <div style="width:56px;height:56px;display:flex;align-items:center;justify-content:center;overflow:hidden;border-radius:8px;background:#f1f3f5;">
          ${isImg
                ? `<img src="${url}" style="width:100%;height:100%;object-fit:cover;" />`
                : `<i class="ri-file-pdf-2-line" style="font-size:28px;"></i>`
            }
        </div>
        <div class="flex-grow-1">
          <div class="fw-semibold">${escapeHtml(f.name)}</div>
          <div class="text-muted small">${Math.round(f.size / 1024)} KB</div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeArchivoPregunta(${idp}, ${idx})">
          <i class="ri-delete-bin-6-line"></i>
        </button>
      </div>
    `;
    }).join("");
}

function removeArchivoPregunta(idp, idx) {
    const files = window.__FILES_FORM__[idp] || [];
    files.splice(idx, 1);
    window.__FILES_FORM__[idp] = files;
    renderPreviewArchivos(idp);
}

function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, s => ({
        "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;"
    }[s]));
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


function setBtnLoading(btnOrSelector, loading = true, textLoading = "Guardando...", textDefault = null) {
    const btn = (typeof btnOrSelector === "string")
        ? document.querySelector(btnOrSelector)
        : btnOrSelector;

    if (!btn) return;

    // Guarda texto original solo la primera vez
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

    // overlay simple dentro del modal
    let overlay = el.querySelector(".__modal_overlay_block");
    if (block) {
        if (!overlay) {
            overlay = document.createElement("div");
            overlay.className = "__modal_overlay_block";
            overlay.style.cssText = `
        position:absolute; inset:0; background:rgba(255,255,255,.65);
        display:flex; align-items:center; justify-content:center;
        z-index: 2000; backdrop-filter: blur(1px);
      `;
            overlay.innerHTML = `
        <div class="text-center">
          <div class="spinner-border" role="status"></div>
          <div class="mt-2 fw-semibold">Procesando...</div>
        </div>
      `;
            // modal-content debe ser position:relative
            const content = el.querySelector(".modal-content");
            if (content) content.style.position = "relative";
            if (content) content.appendChild(overlay);
        }
    } else {
        if (overlay) overlay.remove();
    }
}

// Wrapper: ejecuta async y gestiona loading + bloqueo
async function withLoading({ btn, modalId, text = "Guardando..." }, fn) {
    try {
        setBtnLoading(btn, true, text);
        if (modalId) blockModal(modalId, true);
        const r = await fn();
        return r;
    } finally {
        if (modalId) blockModal(modalId, false);
        setBtnLoading(btn, false);
    }
}
