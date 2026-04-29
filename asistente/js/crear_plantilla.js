var usuarios = [];
var idAdministrador = document.getElementById("idAdministrador")?.value;
var id_empresa = document.getElementById("id_empresa")?.value;
var correos = [];
var areaTrabajo = [];
var contTa = 0;
let CACHE_FORMULARIOS = null;
let PLANTILLA_EDIT = null;

/* CARGAR DE LA PLANTILLA */
(function ($) {

    const idPlantilla = parseInt(document.getElementById("id_plantilla")?.value || "0", 10);

    if (idPlantilla > 0) {
        $("#btnGuardarPlantilla").html('<i class="fas fa-save"></i> Actualizar');

        cargarPlantillaParaEditar(idPlantilla);

        setTimeout(() => {
            const el = document.querySelector('a[href="#shipping-information"]');
            if (el && window.bootstrap) {
                bootstrap.Tab.getOrCreateInstance(el).show(); // NO ejecuta tu onclick
            }
        }, 2000);
    }



    $.get('../api/v1/mantenimientos/all/', function (returnedData) {
        if (!returnedData.error) {
            $("#tipoPlan").empty().append(`<option value="">Seleccionar el Plan de Mantenimiento</option>`);
            returnedData.mantenimientos.forEach(function (data) {
                $("#tipoPlan").append(`<option value="${data.id_plan}">${data.nombre}</option>`);
            });

            // ✅ aplica select2
            $("#tipoPlan").addClass('select2');
            initSelect2(document);
        }
    }, 'json');


}(jQuery))
/* CARGAR DE LA PLANTILLA */

function initSelect2(scope = document) {
    if (!$.fn.select2) return;

    $(scope).find('select.select2').each(function () {
        // ✅ Si ya tiene Select2, NO lo toques
        if ($(this).hasClass('select2-hidden-accessible')) return;

        $(this).select2({ width: '100%' });
    });
}

// ✅ Solo reinicia select2 en UN select (sin tocar los demás)
function ensureSelect2($select) {
    if (!$.fn.select2) return;

    // ✅ si ya está inicializado, NO lo destruyas
    if ($select.hasClass('select2-hidden-accessible')) return;

    $select.select2({ width: '100%' });
}

function cargarPlantillaParaEditar(id) {


    $.get('../api/v1/plantillas/byId', { id_plantilla: id }, function (resp) {

        if (resp.error || !resp.plantilla) {
            Swal.fire("ARMORCAR", resp.msg || "No se pudo cargar la plantilla.", "error");
            return;
        }

        const p = resp.plantilla;
        PLANTILLA_EDIT = p;

        console.log("ESTE ES LA PLANTILLA CARGADA")
        console.log(p)

        $("#templateName").val(p.nombre || "");
        $("#note").val(p.nota || "");

        // ✅ esperar a que cargue tipoPlan (si aún está cargando)
        const setPlan = () => {
            $("#tipoPlan").val(p.id_plan).trigger("change.select2");
        };
        setTimeout(setPlan, 200);

        // limpiar hitos actuales
        $("#contacto").find('[id^="nHito"],[id^="nHR"]').remove();
        cont = 0;

        const hitos = p.hitos || [];
        $("#milestonesNumber").val(hitos.length);

        // crear inputs de hitos
        hitos.forEach((h) => {
            cont++;
            $("#contacto").append(`
                <hr id="nHR${cont}">
                <div class="mb-3 col-md-12" id="nHito${cont}">
                <label class="form-label">Nombre de hito - ${cont}</label>
                <input type="text" class="form-control" placeholder="Hito ${cont}" name="milestone"
                    value="${(h.name || "").replace(/"/g, '&quot;')}">
                </div>

                <div class="mt-2 mb-2" id="ncustomRadio${cont}">
                <div class="form-check form-check-inline d-none">
                    <input type="radio" id="choferHito${cont}" name="checkHito${cont}" class="form-check-input"
                    ${h.role === "C" ? "checked" : ""}>
                    <label class="form-check-label" for="choferHito${cont}">Chofer</label>
                </div>

                <div class="form-check form-check-inline">
                    <input type="radio" id="adminHito${cont}" name="checkHito${cont}" class="form-check-input" checked>
                    <label class="form-check-label" for="adminHito${cont}">Administrador</label>
                </div>
                </div>
            `);
        });


        // ✅ pintar acordeones sin validaciones
        tareasPintar(true);

        // ✅ por cada hito: agregar la cantidad exacta de tareas y rellenar
        hitos.forEach((h, idxHito) => {
            const tareas = h.tareas || [];

            // si no hay tareas, dejamos 1 vacía (ya existe)
            const total = Math.max(1, tareas.length);

            // ya tienes 1 tarea creada (index 0). Agrega las faltantes:
            // for (let i = 1; i < total; i++) {
            //     agragarTask(idxHito); // SIN el segundo parámetro
            // }

            renderTareasDeHito(idxHito, h.tareas || []);



            // // ahora rellena valores
            // for (let i = 0; i < tareas.length; i++) {
            //     const ta = tareas[i];

            //     const $name = $(document.getElementsByName("taskName" + idxHito)[i]);
            //     const $type = $(document.getElementsByName("taskType" + idxHito)[i]);
            //     const $note = $(document.getElementsByName("taskNote" + idxHito)[i]);

            //     $name.val(ta.name || "");
            //     $note.val(ta.note || "");
            //     $type.val(ta.type || "0").trigger("change");

            //     // si es formulario, cargar opciones y asignar el valor
            //     if ((ta.type || "") === "C") {
            //         const $sel = $("#typeFormulario-" + idxHito + "-" + i);
            //         $sel.data("selected", ta.formulario || "");
            //         mostrarForm(idxHito, i); // esto carga lista y reasigna
            //     }
            // }
        });

        initSelect2(document);

    }, 'json').fail(function () {
        Swal.fire("ARMORCAR", "Error de conexión al cargar plantilla.", "error");
    });
}


function cargarFormularios(cb) {
    if (Array.isArray(CACHE_FORMULARIOS)) return cb(CACHE_FORMULARIOS);

    $.get('../api/v1/armorcar/formularios/all', function (resp) {
        if (!resp.error) {
            CACHE_FORMULARIOS = resp.formularios || [];
            cb(CACHE_FORMULARIOS);
        } else {
            CACHE_FORMULARIOS = [];
            cb(CACHE_FORMULARIOS);
            Swal.fire("ARMORCAR", "No se pudieron cargar los formularios.", "error");
        }
    }, 'json').fail(function () {
        CACHE_FORMULARIOS = [];
        cb(CACHE_FORMULARIOS);
        Swal.fire("ARMORCAR", "Error de conexión al cargar formularios.", "error");
    });
}

function renderTareasDeHito(idxHito, tareas = []) {
    const $container = $("#contacto" + idxHito);
    if (!$container.length) return;

    // limpia tareas actuales dentro del hito y vuelve a construir
    $container.empty();

    // si no vienen tareas, deja 1 vacía
    if (!Array.isArray(tareas) || tareas.length === 0) tareas = [{ name: "", type: "0", note: "", formulario: "0" }];

    tareas.forEach((ta, i) => {
        const safeName = (ta.name || "").replace(/"/g, '&quot;');
        const safeNote = (ta.note || "").replace(/"/g, '&quot;');

        $container.append(`
      ${i > 0 ? "<hr>" : ""}

      <div class="mb-3 col-lg-12">
        <label class="form-label">Nombre de tarea</label>
        <input type="text" class="form-control" placeholder="Nombre de tarea"
          name="taskName${idxHito}" value="${safeName}">
      </div>

      <div class="mb-3 col-lg-6">
        <label class="form-label">Tipo de tarea</label>
        <select class="form-select select2 taskType-${idxHito}-${i}" name="taskType${idxHito}"
          onchange="mostrarForm(${idxHito}, ${i})">
          <option value="0">Seleccionar</option>
          <option value="T">Texto</option>
          <option value="P">Fotos</option>
          <option value="F">Documento</option>
          <option value="C">Formulario</option>
          <option value="D">Fecha y Hora</option>
        </select>
      </div>

      <div class="mb-3 col-lg-6 d-none" id="viewFormulario-${idxHito}-${i}">
        <label class="form-label">Lista de Formulario</label>
        <select class="form-select select2" id="typeFormulario-${idxHito}-${i}"></select>
      </div>

      <div class="mb-3 col-lg-6" id="viewNota-${idxHito}-${i}">
        <label class="form-label">Nota</label>
        <textarea class="form-control" rows="4" name="taskNote${idxHito}">${ta.note || ""}</textarea>
      </div>
    `);

        const $type = $(".taskType-" + idxHito + "-" + i);
        $type.val(ta.type || "0").trigger("change"); // 👈 IMPORTANTE

        if ((ta.type || "") === "C") {
            const $sel = $("#typeFormulario-" + idxHito + "-" + i);
            $sel.data("selected", ta.formulario || "");
            mostrarForm(idxHito, i, "C");
        } else {
            // solo por consistencia visual (nota 6/12)
            $("#viewNota-" + idxHito + "-" + i).removeClass("col-lg-12").addClass("col-lg-6");
        }
    });

    initSelect2($container[0]); // solo dentro del hito
}


function guardarPlantilla() {
    const nombre = $('#templateName').val();
    const id_plan = $('#tipoPlan').val();
    const nota = $('#note').val();

    const hitos = capturaHitos();
    if (!hitos) return;

    if (!nombre || !id_plan || !nota) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Campos obligatorios en Crear Plantilla' });
        return;
    }

    const idPlantilla = parseInt(document.getElementById("id_plantilla")?.value || "0", 10);

    const url = (idPlantilla > 0) ? "../api/v1/plantillas/update" : "../api/v1/plantillas/create";
    const payload = (idPlantilla > 0) ? { id_plantilla: idPlantilla, nombre, id_plan, nota, hitos } : { nombre, id_plan, nota, hitos };

    $.post(url, payload, function (resp) {
        if (!resp.error) {
            Swal.fire({ icon: 'success', title: 'Éxito', text: resp.msg, confirmButtonText: 'Aceptar' })
                .then(() => window.location.href = "ver_plantillas.php");
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: resp.msg });
        }
    }, 'json').fail(function () {
        Swal.fire("ARMORCAR", "Error al enviar la plantilla al servidor.", "error");
    });
}


function tareasPintar(skipValidations = false) {
    let templateName = $('#templateName').val();
    let milestonesNumber = $('#milestonesNumber').val();

    if (!skipValidations) {
        if (templateName == "") {
            SweetAlert("error", "Nombre de plantilla es obligatorio.");
            document.getElementById("templateInfo").click();
            return;
        }
        if (milestonesNumber == 0) {
            SweetAlert("error", "El número de hitos es un campo obligatorio.");
            document.getElementById("templateInfo").click();
            return;
        }
        if (validadHito()) {
            SweetAlert("error", "El nombre de los hitos es un campo obligatorio");
            document.getElementById("templateInfo").click();
            return;
        }
    }

    var inputs = document.getElementById("formulario").milestone;
    let totalHitos = inputs?.length;

    $("#accordionFlushExample").remove();
    $("#tareas").append(`<div class="accordion accordion-flush" id="accordionFlushExample"></div>`);

    if (totalHitos === undefined) totalHitos = 1;

    for (let step = 0; step < totalHitos; step++) {

        const nombreHito = (inputs.length === undefined) ? inputs.value : inputs[step].value;

        $("#accordionFlushExample").append(`
        <div class="accordion-item">
          <h2 class="accordion-header" id="flush-heading-${step}">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
              data-bs-target="#flush-collapse-${step}" aria-expanded="false" aria-controls="flush-collapse-${step}">
              ${nombreHito}
            </button>
          </h2>

          <div id="flush-collapse-${step}" class="accordion-collapse collapse" aria-labelledby="flush-heading-${step}"
            data-bs-parent="#accordionFlushExample">
            <div class="accordion-body">

              <form id="formulario${step}" class="needs-validation" novalidate>
                <div class="row g-2" id="contacto${step}">


                </div>

                <a class="btn btn-secondary mb-3" onclick="agragarTask(${step})">
                    Agregar tarea
                </a>

              </form>

            </div>
          </div>
        </div>
        `);
    }

    initSelect2(document);
}




/* VALIDA QUE UN HITO SEA INSTALACION */
function validaInstalacion() {
    var radio = true;
    var customRadio = document.getElementById("formulario").customRadio;
    //datos radio
    if (customRadio.length == undefined) {
        if (customRadio.checked) {
            radio = false;
        }
    } else {
        for (let step = 0; step < customRadio.length; step++) {
            if (customRadio[step].checked == true) {
                radio = false;
            }
        }
    }

    return radio;
}
/* VALIDA QUE UN HITO SEA INSTALACION */


/* VALIDA QUE EL NOMBRE DE LOS HITOS NO ESTE VACIOS */
function validadHito() {
    var resp = false;

    var inputs = document.getElementById("formulario").milestone;
    //si es un solo hito
    if (inputs.length == undefined) {
        if (inputs.value == "") {
            resp = true;
        }
        //si son varios hitos
    } else {
        for (let step = 0; step < inputs.length; step++) {
            if (inputs[step].value == "") {
                resp = true;
                break;
            }
        }
    }
    return resp;
}
/* VALIDA QUE EL NOMBRE DE LOS HITOS NO ESTE VACIOS */


function capturaHitos() {
    const hitos = [];

    const form = document.getElementById("formulario");
    const nameHitos = form.milestone;

    const totalHitos = (nameHitos.length === undefined) ? 1 : nameHitos.length;

    for (let step = 0; step < totalHitos; step++) {

        const nombreHito = (nameHitos.length === undefined) ? nameHitos.value : nameHitos[step].value;

        const radioChofer = document.querySelector(`#choferHito${step + 1}`)?.checked ?? true;
        const radioAdmin = document.querySelector(`#adminHito${step + 1}`)?.checked ?? false;

        const nombreTarea = document.getElementsByName("taskName" + step);
        const nombreTipo = document.getElementsByName("taskType" + step);
        const nota = document.getElementsByName("taskNote" + step);
        const formulario = document.getElementsByName("typeFormulario" + step);

        const tareas = [];
        for (let i = 0; i < nombreTarea.length; i++) {
            const tipo = nombreTipo[i].value;

            if (nombreTarea[i].value === "" || tipo === "0") {
                Swal.fire("ARMORCAR", `Datos vacíos en el hito #${step + 1}`, "error");
                return null;
            }

            let idForm = "";
            if (tipo === "C") {
                idForm = $("#typeFormulario-" + step + "-" + i).val() || "";
                if (!idForm) {
                    Swal.fire("ARMORCAR", `Seleccione un formulario en el hito #${step + 1} (tarea #${i + 1})`, "warning");
                    return null;
                }
            }


            tareas.push({
                name: nombreTarea[i].value,
                type: tipo,
                note: nota[i].value,
                formulario: (tipo === "C") ? idForm : "0"
            });
        }


        hitos.push({
            name: nombreHito,
            role: radioAdmin ? "A" : "C", // Admin o Chofer
            tareas
        });
    }

    return hitos;
}



/* ============================ HITO ============================ */
var cont = 0;

/* AGREGAR HITO DE 1 */
function agragarHito() {
    cont = cont + 1;
    $("#contacto").append(` 
    <hr id="nHR${cont}">
    <div class="mb-3 col-md-12" id="nHito${cont}">
        <label for="milestone" class="form-label">Nombre de hito - ${cont}</label>
        <input type="text" class="form-control" id="milestone" placeholder="Hito ${cont}" name="milestone">
    </div>
    <!-- VALIDAR SI EL HITO LO TIENE QUE LLENAR EL CHOFER O EL ADMINISTRADOR-->
    <div class="mt-2 mb-2">
        <div class="form-check form-check-inline d-none">
            <input type="radio" id="choferHito${cont}" name="checkHito${cont}" class="form-check-input">
            <label class="form-check-label" for="choferHito">Chofer</label>
        </div>
        <div class="form-check form-check-inline">
            <input type="radio" id="adminHito${cont}" name="checkHito${cont}" class="form-check-input"  checked>
            <label class="form-check-label" for="adminHito${cont}">Administrador</label>
        </div>
    </div>
    `);

    $("#milestonesNumber").val(cont);
}
/* AGREGAR HITO DE 1 */


/* AGREGAR HITO POR VALOR */
function agregarHito_valor() {
    //alert("Entro funcion");
    if ($("#milestonesNumber").val() != "") {
        var num_module = parseInt($("#milestonesNumber").val());
        //alert("Entro al if");
        if (num_module > cont) {
            num_module = num_module - cont;
            for (let step = 0; step < num_module; step++) {
                cont = cont + 1;
                $("#contacto").append(` 
                <hr id="nHR${cont}">
                <div class="mb-3 col-md-12" id="nHito${cont}">
                    <label for="milestone" class="form-label">Nombre de hito - ${cont}</label>
                    <input type="text" class="form-control" id="milestone" placeholder="Hito - ${cont}" name="milestone">
                </div>
                <!-- VALIDAR SI EL HITO LO TIENE QUE LLENAR EL CHOFER O EL ADMINISTRADOR-->
                <div class="mt-2 mb-2">
                    <div class="form-check form-check-inline d-none">
                        <input type="radio" id="choferHito${cont}" name="checkHito${cont}" class="form-check-input">
                        <label class="form-check-label" for="choferHito${cont}">Chofer</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input type="radio" id="adminHito${cont}" name="checkHito${cont}" class="form-check-input"  checked>
                        <label class="form-check-label" for="adminHito${cont}">Administrador</label>
                    </div>
                </div>
                `);

            }
        } else if (num_module < cont) {
            var num_module = cont - num_module;
            for (let step = 0; step < num_module; step++) {
                eliminarHito();
            }
        }
        $("#milestonesNumber").val(cont);
    } else {
        //SweetAlert("error", "el nuemero de modulos no debe de ser 0");
    }
}
/* AGREGAR HITO POR VALOR */


/* ELIMINAR ULTIMO HITO */
function eliminarHito() {
    var num_module = parseInt($("#milestonesNumber").val());
    if (num_module >= 1) {
        $("#nHito" + cont).remove();
        $("#nManager" + cont).remove();
        $("#nHR" + cont).remove();
        $("#ncustomRadio" + cont).remove();
        $("#correosContenedor" + cont).remove();

        cont = cont - 1;
    }
    $("#milestonesNumber").val(cont);
}
/* ELIMINAR ULTIMO HITO */

/* ============================ HITO ============================ */


/* ============================ TASK ============================ */

//var contTask = 0;

function agragarTask(numero) {
    // cuántos taskName existen ya (ese será el nuevo índice)
    const contTask = document.getElementsByName("taskName" + numero).length;

    $("#contacto" + numero).append(`
    <hr>

    <div class="mb-3 col-lg-12">
      <label class="form-label">Nombre de tarea</label>
      <input type="text" class="form-control" placeholder="Nombre de tarea" name="taskName${numero}">
    </div>

    <div class="mb-3 col-lg-6">
      <label class="form-label">Tipo de tarea</label>
      <select class="form-select select2 taskType-${numero}-${contTask}" name="taskType${numero}"
        onchange="mostrarForm(${numero}, ${contTask})">
        <option value="0">Seleccionar</option>
        <option value="T">Texto</option>
        <option value="P">Fotos</option>
        <option value="F">Documento</option>
        <option value="C">Formulario</option>
        <option value="D">Fecha y Hora</option>
      </select>
    </div>

    <div class="mb-3 col-lg-6 d-none" id="viewFormulario-${numero}-${contTask}">
      <label class="form-label">Lista de Formulario</label>
      <select class="form-select select2" id="typeFormulario-${numero}-${contTask}"></select>
    </div>

    <div class="mb-3 col-lg-6" id="viewNota-${numero}-${contTask}">
      <label class="form-label">Nota</label>
      <textarea class="form-control" rows="4" name="taskNote${numero}"></textarea>
    </div>
  `);

    initSelect2($("#contacto" + numero)[0]); // solo ese hito
}



function validarCrearPlantilla() {
    const nombre = $('#templateName').val().trim();
    const idPlan = $('#tipoPlan').val();
    const nota = $('#note').val().trim();
    const num = parseInt($('#milestonesNumber').val() || "0", 10);

    if (!nombre || !idPlan || !nota || num <= 0) return false;

    // ✅ valida que los nombres de hitos no estén vacíos
    if (validadHito()) return false;

    return true;
}

function irAHitos(e) {
    // Si estás editando y quieres saltarte validaciones, puedes permitirlo aquí con idPlantilla>0 si deseas.
    if (!validarCrearPlantilla()) {
        if (e) { e.preventDefault(); e.stopPropagation(); }

        Swal.fire({
            icon: "warning",
            title: "Campos incompletos",
            text: "Complete todos los campos en 'Crear Plantilla' antes de ingresar a 'Hitos'."
        });

        // te regresa al tab de Crear Plantilla
        document.getElementById("templateInfo").click();
        return false;
    }

    // ✅ Si todo OK, recién pinta tareas y deja navegar
    tareasPintar();
    if (PLANTILLA_EDIT && Array.isArray(PLANTILLA_EDIT.hitos)) {
        PLANTILLA_EDIT.hitos.forEach((h, idx) => {
            renderTareasDeHito(idx, h.tareas || []);
        });
    }
    return true;
}



function mostrarForm(numero, cont, tipoForced = null) {
    const tipo = tipoForced ?? $(".taskType-" + numero + "-" + cont).val();

    const $viewForm = $("#viewFormulario-" + numero + "-" + cont);
    const $sel = $("#typeFormulario-" + numero + "-" + cont);
    const $viewNota = $("#viewNota-" + numero + "-" + cont);

    if (tipo === "C") {
        $viewForm.removeClass("d-none");
        $viewNota.removeClass("col-lg-6").addClass("col-lg-12");

        // ✅ Inicializa select2 SOLO si aún no existe (sin destroy)
        ensureSelect2($sel);

        // loading
        $sel.prop("disabled", true);
        $sel.empty().append(`<option value="">Cargando formularios...</option>`).trigger("change");

        const selectedWanted = $sel.data("selected") || $sel.val() || "";

        cargarFormularios(function (list) {
            $sel.empty().append(`<option value="">Seleccione un formulario</option>`);
            list.forEach(function (f) {
                $sel.append(`<option value="${f.id_formulario}">${f.nombre_formulario}</option>`);
            });

            $sel.prop("disabled", false);

            if (selectedWanted) {
                $sel.val(selectedWanted);
            } else {
                $sel.val(""); // deja en placeholder
            }

            // ✅ refresca select2 sin destruirlo
            $sel.trigger("change");
        });

    } else {
        // ✅ solo ocultar (NO vaciar, NO destroy, NO tocar select2)
        $viewForm.addClass("d-none");

        // // opcional: si quieres limpiar valor cuando NO es formulario, solo limpia value:
        // $sel.val("").trigger("change");

        $viewNota.removeClass("col-lg-12").addClass("col-lg-6");
    }
}




/* ELIMINAR ULTIMO TASK */
function eliminarTask(numero) {

    //se obtiene la cantidad de DIVs en el formulario
    var eliminar = document.getElementById("formulario" + numero);
    var divs = eliminar.querySelectorAll('div');

    //si hay mas de 4 div, se eliminaran los 3 ultimos
    var total = divs.length;
    if (total > 4) {
        let eliminarTotal = total - 4;
        var count = 0;
        for (item of divs) {
            if (count > eliminarTotal) {
                console.log("Se removerá el div:", item);
                item.remove();
            }
            count += 1;
        }
    }
}
/* ELIMINAR ULTIMO TASK */

/* VALIDA QUE EL NOMBRE DE LAS TAREAS NO ESTE VACIOS */
function validadTask() {

    var tareas = [];

    //var resp = false;
    var inputs = document.getElementById("formulario").milestone.length;

    for (let step = 0; step < inputs; step++) {

        var taskName = document.getElementById("formulario" + step).taskName;
        var taskType = document.getElementById("formulario" + step).taskType;
        var taskNote = document.getElementById("formulario" + step).taskNote;

        //se validad que haya mas de un objeto
        if (taskName.length) {
            for (let for2 = 0; for2 < taskName.length; for2++) {
                if (taskName[for2].value == "") {
                    tareas.push({ name: "Milestones " + (step + 1), taskNumb: for2 + 1, taskName: "Name" });
                    //resp = true;
                    break;
                }
            }

            for (let for3 = 0; for3 < taskType.length; for3++) {
                if (taskType[for3].value == "0") {
                    tareas.push({ name: "Milestones " + (step + 1), taskNumb: for3 + 1, taskName: "Type" });
                    //resp = true;
                    break;
                }
            }
        } else {
            if (taskName.value == "") {
                tareas.push({ name: "Milestones " + (step + 1), taskNumb: 0, taskName: "Name" });
                break;
            }
            if (taskType.value == "0") {
                tareas.push({ name: "Milestones " + (step + 1), taskNumb: 0, taskName: "Type" });
                //resp = true;
                break;
            }
        }

    }
    return tareas;
}
/* VALIDA QUE EL NOMBRE DE LAS TAREAS NO ESTE VACIOS */

/* ============================ TASK ============================ */

