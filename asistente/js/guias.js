var id_principal = document.getElementById("id_principal")?.value;
let pagina = 1;
let cantidad = 20;
let q = '';
let totalPaginas = 1;
window.citasCache = window.citasCache || {};

$(document).ready(function () {
    cargarCitas()
});

// Clic en el paginador con el markup de DataTables
$(document).on('click', '#table_paginate a.page-link', function (e) {
    e.preventDefault();

    const $li = $(this).closest('.page-item');
    if ($li.hasClass('disabled') || $li.hasClass('active')) return; // no hacer nada

    // 1) Preferir data-page si existe (lo ponemos al construir el paginador)
    let target = $(this).data('page');

    // 2) Si no hay data-page, derivar del texto (para markup clásico de DT)
    if (target == null) {
        const label = $(this).text().trim().toLowerCase();
        if (label === 'previous') target = pagina - 1;
        else if (label === 'next') target = pagina + 1;
        else {
            const n = parseInt(label, 10);
            if (!Number.isNaN(n)) target = n;
        }
    }

    // Validaciones finales
    if (target == null) return;
    target = Math.min(Math.max(1, target), totalPaginas); // clamp

    if (target === pagina) return; // ya estás en esa página

    pagina = target;
    cargarCitas(); // 👈 recarga con la nueva página
});

// ===== Búsqueda en vivo (palabras) en el input nativo de DataTables =====
$(document).on('keyup', '#table_filter input[type=search]', function () {
    q = $(this).val().trim();
    pagina = 1; // reinicia
    cargarCitas();
});

// (Opcionales) controles de página propios
$('#prevPage').on('click', function () { if (pagina > 1) { pagina--; cargarCitas(); } });
$('#nextPage').on('click', function () { pagina++; cargarCitas(); });

// Paginador propio (delegado)
$(document).on('click', '#paginador a.page-link', function (e) {
    e.preventDefault();
    const target = parseInt($(this).data('page'), 10);
    if (!Number.isNaN(target) && target >= 1) {
        pagina = target;
        cargarCitas();
    }
});
function cargarCitas() {
    $.get('../api/v1/armorcar/getCitasAll', {}, function (returned) {

        if (!returned || returned.error) {
            $('#trackers').html(`<tr><td colspan="14">No hay datos</td></tr>`);
            return;
        }

        // Limpia tbody
        $('#trackers').empty();

        // Destruye DT si existe
        if ($.fn.DataTable.isDataTable('#table')) {
            $('#table').DataTable().clear().destroy();
        }

        // helpers
        const safe = (v, d = "—") => (v === null || v === undefined || v === "" ? d : v);

        const firstOrSelf = (x) => {
            if (!x) return {};
            if (Array.isArray(x)) return x[0] || {};
            return x;
        };

        const getArrFirst = (x) => (Array.isArray(x) ? (x[0] || null) : null);

        (returned.citas || []).forEach(function (data) {
            const citaId = safe(data.id_cita || data.id_citas, 0);
            window.citasCache[String(citaId)] = data;

            // OJO: tu backend manda id_cliente, id_taller, id_vehiculo, id_plan como "objeto o array"
            const cliente = firstOrSelf(data.id_cliente);
            const taller = firstOrSelf(data.id_taller);
            const plan = firstOrSelf(data.id_plan);

            // y además te está mandando "vehiculo" "taller" "planes" como arrays en algunos endpoints
            const vehFromArr = firstOrSelf(data.vehiculo);
            const tallerFromArr = firstOrSelf(data.taller);
            const planFromArr = firstOrSelf(data.planes);

            // elige el mejor disponible
            const vehFinal = Object.keys(vehFromArr).length ? vehFromArr : firstOrSelf(data.id_vehiculo);
            const tallerFinal = Object.keys(tallerFromArr).length ? tallerFromArr : taller;
            const planFinal = Object.keys(planFromArr).length ? planFromArr : plan;

            // vehiculo: modelo / marca / blindaje pueden venir como array u objeto
            const modeloObj = firstOrSelf(vehFinal.modelo);
            const marcaObj = firstOrSelf(vehFinal.marca);
            const blindObj = firstOrSelf(vehFinal.blindaje);

            const nombreCliente = data.cliente[0].nombre || cliente.nombres || cliente.fullname || cliente.razon_social;
            const nombreTaller = safe(tallerFinal.nombre);
            const nombrePlan = safe(planFinal.nombre);

            const placa = safe(vehFinal.placa);
            const anio = safe(vehFinal.anio);
            const codigoArmorcar = safe(vehFinal.codigo_armorcar || vehFinal.codigo_armocar || vehFinal.codigo);
            const modelo = safe(modeloObj.descripcion || modeloObj.nombre);
            const marca = safe(marcaObj.descripcion || marcaObj.nombre);
            const nivelBlindaje = safe(blindObj.descripcion || blindObj.nombre);

            const fechaCita = safe(data.fecha);
            const horaCita = safe(data.hora);
            const motivoCita = safe(data.motivo_cita || data.motivo);
            const estadoCitaVal = safe(data.status || data.estado || "AGENDADO");

            const estadoBadge = `<span class="badge bg-secondary">${estadoCitaVal}</span>`;

            const acciones = `
        <a href="javascript:void(0)" class="action-icon" onclick="openModalEditarCita(${citaId})" title="Editar cita">
          <i class="fs-3 ms-1 ri-edit-2-fill text-primary"></i>
        </a>
        <a onclick="cancelarCita(${safe(data.id_cita || data.id_citas, 0)})" type="button">
          <i class="fs-3 ms-1 ri-delete-bin-fill text-danger"></i>
        </a>
      `;

            $("#trackers").append(`
        <tr>
          <td>${acciones}</td>
          <td>${codigoArmorcar}</td>
          <td>${nombreCliente}</td>
          <td>${nombreTaller}</td>
          <td>${nombrePlan}</td>
          <td>${placa}</td>
          <td>${anio}</td>
          <td>${modelo}</td>
          <td>${marca}</td>
          <td>${nivelBlindaje}</td>
          <td>${fechaCita}</td>
          <td>${horaCita}</td>
          <td>${motivoCita}</td>
          <td>${estadoBadge}</td>
        </tr>
      `);
        });

        // Re-inicializa DataTable
        $("#table").DataTable({
            // Fecha cita = col 10 (0-based) / Hora cita = col 11
            order: [[10, "desc"], [11, "desc"]],
            pageLength: 20,
            lengthChange: false,
            searching: true,
            ordering: true,
            scrollX: true,
            autoWidth: false,
            deferRender: true
        });

    }, 'json').fail(function () {
        Swal.fire("ARMORCAR", "Error de conexión al cargar citas.", "error");
    });
}




// Llama a esta función DESPUÉS de inicializar DataTable y de obtener meta
function renderDtPaginator(total, pagActual, porPagina) {
    totalPaginas = Math.max(1, Math.ceil(total / porPagina)); // 👈 guardar global


    pagActual = Math.min(Math.max(1, pagActual), totalPaginas);

    const from = total ? ((pagActual - 1) * porPagina + 1) : 0;
    const to = Math.min(pagActual * porPagina, total);

    // === Info estilo DataTables ===
    $('#table_info').text(`Showing ${from} to ${to} of ${total} entries`);

    // === Paginador estilo DataTables ===
    const $ul = $('<ul class="pagination"></ul>');

    // Previous
    $ul.append(`
    <li class="paginate_button page-item previous ${pagActual === 1 ? 'disabled' : ''}" id="table_previous">
      <a aria-controls="table" data-dt-idx="0" tabindex="0" class="page-link" data-page="${pagActual - 1}">Previous</a>
    </li>
  `);

    const maxVisible = 5;
    let start = Math.max(1, pagActual - Math.floor(maxVisible / 2));
    let end = Math.min(totalPaginas, start + maxVisible - 1);
    if ((end - start + 1) < maxVisible) start = Math.max(1, end - maxVisible + 1);

    let idx = 1;
    for (let i = start; i <= end; i++, idx++) {
        $ul.append(`
      <li class="paginate_button page-item ${i === pagActual ? 'active' : ''}">
        <a aria-controls="table" data-dt-idx="${idx}" tabindex="0" class="page-link btn" data-page="${i}">${i}</a>
      </li>
    `);
    }

    // Next
    $ul.append(`
    <li class="paginate_button page-item next ${pagActual === totalPaginas ? 'disabled' : ''}" id="table_next">
      <a aria-controls="table" data-dt-idx="${idx}" tabindex="0" class="page-link" data-page="${pagActual + 1}">Next</a>
    </li>
  `);

    $('#table_paginate').empty().append($ul);
}

/* AGREGAR PLANTILLA A PROYECTO */
function agregarPlantilla(id_proyecto) {
    id_plantilla = $("#selectTemplate" + id_proyecto).val();
    $.post('../api/example/transteiner/createProject', {
        id_proyecto: id_proyecto,
        id_plantilla: id_plantilla
    }, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            SweetAlert("url_success", proyecto["msg"], "trackers.php");
        } else {
            SweetAlert("error", proyecto["msg"]);
        }
    });
}
/* AGREGAR PLANTILLA A PROYECTO */


/* MOSTRAR DATOS DE ASIGNACIÓN DE GUÍA */
function modalAsignar(id_guia, motivo) {
    $("#vehiculoList-" + id_guia).empty()
    $("#choferList-" + id_guia).empty()
    $("#alert").text("")


    $("#alert").append(`
        <!-- Button trigger modal -->
        <button type="button" id="btnAsignar" class="btn btn-primary d-none" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
        Launch static backdrop modal
        </button>

        <!-- Modal -->
        <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Asignar chofer y vehículo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="mb-3 col-md-12">
                        <label for="inputEmail4" class="form-label">Vehículo</label>
                        <select class="form-select select2" data-toggle="select2" id="vehiculoList-${id_guia}">
                        </select>
                    </div>
                    <div class="mb-3 col-md-12">
                        <label for="inputEmail4" class="form-label">Chofer</label>
                        <select class="form-select select2" data-toggle="select2" id="choferList-${id_guia}">
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" onclick="guardarAsignacion(${id_guia}, '${motivo}')">Guardar</button>
            </div>
            </div>
        </div>
        </div>
    `)



    $.get('../api/example/transteiner/getVehiculos', {}, function (returnedData) {
        returned = JSON.parse(returnedData)

        if (returned["error"] == false) {
            $("#vehiculoList-" + id_guia).append(`<option value="">Seleccionar vehículo</option>`)
            returned.data.forEach(function (data) {
                $("#vehiculoList-" + id_guia).append(`<option value="${data.id_vehiculo}">${data.nombre}</option>`)
            })
        } else {
            $("#vehiculoList-" + id_guia).append(`<option value="">No existen datos</option>`)
        }

    })

    $.get('../api/example/transteiner/getChoferes', {}, function (returnedData) {
        returned = JSON.parse(returnedData)

        if (returned["error"] == false) {
            $("#choferList-" + id_guia).append(`<option value="">Seleccionar chofer</option>`)
            returned.data.forEach(function (data) {
                $("#choferList-" + id_guia).append(`<option value="${data.id_usuario}">${data.nombres} ${data.apellidos}</option>`)
            })
        } else {
            $("#choferList-" + id_guia).append(`<option value="">No existen datos</option>`)
        }

    })

    $("#btnAsignar").click()
}

/* MOSTRAR DATOS DE ASIGNACIÓN DE GUÍA */
function modalAsignarEdit(id_guia, id_vehiculo, id_chofer, id_asignacion) {

    console.log(id_chofer)
    console.log(id_vehiculo)
    $("#vehiculoList-" + id_guia).empty()
    $("#choferList-" + id_guia).empty()
    $("#alert").text("")


    $("#alert").append(`
        <!-- Button trigger modal -->
        <button type="button" id="btnAsignar" class="btn btn-primary d-none" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
        Launch static backdrop modal
        </button>

        <!-- Modal -->
        <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Asignar chofer y vehículo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="mb-3 col-md-12">
                        <label for="inputEmail4" class="form-label">Vehículo</label>
                        <select class="form-select select2" data-toggle="select2" id="vehiculoList-${id_guia}">
                        </select>
                    </div>
                    <div class="mb-3 col-md-12">
                        <label for="inputEmail4" class="form-label">Chofer</label>
                        <select class="form-select select2" data-toggle="select2" id="choferList-${id_guia}">
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" onclick="actualizarAsignacion(${id_guia}, ${id_asignacion})">Actualizar</button>
            </div>
            </div>
        </div>
        </div>
    `)



    $.get('../api/example/transteiner/getVehiculos', {}, function (returnedData) {
        returned = JSON.parse(returnedData)

        if (returned["error"] == false) {
            $("#vehiculoList-" + id_guia).append(`<option value="">Seleccionar vehículo</option>`)
            returned.data.forEach(function (data) {
                $("#vehiculoList-" + id_guia).append(`<option value="${data.id_vehiculo}">${data.nombre}</option>`)
            })
            $("#vehiculoList-" + id_guia).val(id_vehiculo)
        } else {
            $("#vehiculoList-" + id_guia).append(`<option value="">No existen datos</option>`)
        }
    })

    $.get('../api/example/transteiner/getChoferes', {}, function (returnedData) {
        returned = JSON.parse(returnedData)

        if (returned["error"] == false) {
            $("#choferList-" + id_guia).append(`<option value="">Seleccionar chofer</option>`)
            returned.data.forEach(function (data) {
                $("#choferList-" + id_guia).append(`<option value="${data.id_usuario}">${data.nombres} ${data.apellidos}</option>`)
            })
            $("#choferList-" + id_guia).val(id_chofer)
        } else {
            $("#choferList-" + id_guia).append(`<option value="">No existen datos</option>`)
        }

    })


    $("#btnAsignar").click()
}

/* GUARDAR ASIGNACIÓN DE GUÍA */
function guardarAsignacion(id_guia, motivo) {

    var vehiculo = $("#vehiculoList-" + id_guia).val()
    var chofer = $("#choferList-" + id_guia).val()

    if (vehiculo == "" || chofer == "") {
        SweetAlert("error", "Todos los campos son obligatorios")
    } else {

        $.post('../api/example/transteiner/crearAsignacionGuia', {
            vehiculo: vehiculo,
            chofer: chofer,
            motivo: motivo,
            id_guia: id_guia
        }, function (returnedData) {
            returned = JSON.parse(returnedData)

            if (returned["error"] == false) {
                SweetAlert("url_success", returned["msg"], "guias.php")
            } else {
                SweetAlert("error", returned["msg"])
            }

        })

    }

}

/* GUARDAR ASIGNACIÓN DE GUÍA */
function actualizarAsignacion(id_guia, id_asignacion) {

    var vehiculo = $("#vehiculoList-" + id_guia).val()
    var chofer = $("#choferList-" + id_guia).val()

    if (vehiculo == "" || chofer == "") {
        SweetAlert("error", "Todos los campos son obligatorios")
    } else {
        $.post('../api/example/transteiner/actualizarAsignacionGuia', {
            vehiculo: vehiculo,
            chofer: chofer,
            id_guia: id_guia,
            id_asignacion: id_asignacion
        }, function (returnedData) {
            returned = JSON.parse(returnedData)

            if (returned["error"] == false) {
                SweetAlert("url_success", returned["msg"], "guias.php")
            } else {
                SweetAlert("error", returned["msg"])
            }

        })

    }

}

function viewMaps(latitude, longitude) {

    $("#alert").text("")

    $("#alert").append(`
     <!-- Button trigger modal -->
        <button type="button" id="btnMaps" class="btn btn-primary d-none" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
        Launch static backdrop modal
        </button>

        <!-- Modal -->
        <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-lg">
            <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">PUNTO DE PREPARACIÓN DE GUÍA</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-lg-12 col-md-12">
                        <div id="gmaps" class="gmaps" style="height: 800px"></div> 
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cerrar</button>
            </div>
            </div>
        </div>
        </div>
    `)

    const myLatLng = { lat: latitude, lng: longitude };
    const map = new google.maps.Map(document.getElementById("gmaps"), {
        zoom: 4,
        center: myLatLng,
    });

    new google.maps.Marker({
        position: myLatLng,
        map,
        title: "Ubicación!",
    });

    // marker.setMap(map);

    // window.initMap = initMap;

    $("#btnMaps").click()

}


/* CAMBIAR PLANTILLA DEL PROYECTO */
function cambiarPlantilla(id_proyecto) {

    //$("#cuerpoDelete").remove();
    $("#selectTemplate" + id_proyecto).text("")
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
    $.get('../api/example/transteiner/getTemplates', function (returnedDat) {
        proyecto = JSON.parse(returnedDat);
        //console.log(proyecto);
        if (proyecto["error"] == false) {
            proyecto['data'].forEach(function (member) {
                $("#selectTemplate" + id_proyecto).append(`
                    <option value="${member["id_plantilla"]}">${member["nombre"]}</option>
                `);
            });
        }
    });
    /* TRAER LAS PLANTILLA DISPONIBLES */
}
/* CAMBIAR PLANTILLA DEL PROYECTO */

function cambiar(id_proyecto) {
    var id_plantilla = $("#selectTemplate" + id_proyecto).val();

    //limpiar proyecto
    $.post('../api/example/transteiner/deleteProjectTemplate', {
        id_proyecto: id_proyecto,
        id_plantilla: id_plantilla
    }, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            //SweetAlert("url_success", proyecto["msg"], "trackers.php");

            /* AGREGAR NUEVA PLANTILLA A PROYECTO */
            $.post('../api/example/transteiner/createProject', {
                id_proyecto: id_proyecto,
                id_plantilla: id_plantilla
            }, function (returnedData) {
                proyecto = JSON.parse(returnedData);
                if (proyecto["error"] == false) {
                    SweetAlert("url_success", proyecto["msg"], "trackers.php");
                } else {
                    SweetAlert("error", proyecto["msg"]);
                }
            });
            /* AGREGAR NUEVA PLANTILLA A PROYECTO */

        } else {
            //SweetAlert("error", proyecto["msg"]); 
        }
    });
}


// function filtro() {
//     var fecha1 = $("#fecha1").val();
//     var fecha2 = $("#fecha2").val();
//     var estado = $("#id_filtro").val();
//     if (fecha1 == "" || fecha2 == "") {
//         SweetAlert("error", "You must select a valid date range");
//     } else {
//         var id_principal = document.getElementById("id_principal")?.value;
//         $.get('../api/example/bluenergy/getPermisos/' + id_principal, {}, function (returnedDat) {
//             proyecto = JSON.parse(returnedDat);
//             if (proyecto["error"] == false) {
//                 proyecto['data'].forEach(function (member) {
//                     if (member["permiso"] == "Project_Management") {
//                         $.get('../api/example/bluenergy/obtenerProjectsFilter/' + member["levels"] + "&" + id_principal + "&" + fecha1 + "&" + fecha2 + "&" + estado, function (returnedData) {
//                             returned = JSON.parse(returnedData);
//                             var stringPlantilla;
//                             if (returned["error"] == false) {
//                                 $('#table').dataTable().fnClearTable();
//                                 $('#table').dataTable().fnDraw();
//                                 $('#table').dataTable().fnDestroy();
//                                 returned["data"].forEach(function (data) {
//                                     if ((parseInt(data["porcentaje"]) == "0") || (data["porcentaje"] == "")) {
//                                         stringPlantilla = `<a onclick="cambiarPlantilla(${data["id_proyecto"]})" class="action-icon" title="register template"> <i class="ri-swap-line"></i></a>`;
//                                     } else {
//                                         stringPlantilla = '';
//                                     }

//                                     if (data["estado"] == 'A') {
//                                         var etiqueta = "<h5><span class='badge badge-info-lighten'><i class='mdi mdi-bitcoin'></i> Ongoing </span></h5>"
//                                     } else if (data["estado"] == 'C') {
//                                         var etiqueta = "<h5><span class='badge badge-success-lighten'><i class='mdi mdi-bitcoin'></i> Completed </span></h5>"
//                                     } else if (data["estado"] == 'E') {
//                                         var etiqueta = "<h5><span class='badge badge-danger-lighten'><i class='mdi mdi-bitcoin'></i> Cancelled </span></h5>"
//                                     }
//                                     if (data["id_plantilla"] == "") {
//                                         $("#trackers").append(`
//                                             <tr>

//                                                 <td>
//                                                     <a onclick="agregarPlantilla(${data["id_proyecto"]})" class="font-18 botones" title="register template"> <i class="ri-save-3-line"></i></a> 
//                                                     <!--a href="javascript:void(0);" class="action-icon"> <i class="mdi mdi-square-edit-outline"></i></!--a>
//                                                     <a onclick="deleteProject(${data["id_proyecto"]})" class="font-18 botones"> <i class="mdi mdi-delete text-danger"></i></a>
//                                                 </td>

//                                                 <td style="width:300px;">
//                                                     <select id="selectTemplate${data["id_proyecto"]}" class="form-select">
//                                                     </select>
//                                                 </td>
//                                                 <td>
//                                                     ${data["info_lead"][0]["firstName"] + " " + data["info_lead"][0]["lastName"]}
//                                                 </td>
//                                                 <td>
//                                                     ${data["info_lead"][0]["addres"]}
//                                                 </td>
//                                                 <td>
//                                                     ${etiqueta}
//                                                 </td>
//                                                 <td>
//                                                     <div role="progressbar2" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100" style="--value:0"></div>
//                                                 </td>
//                                                 <td>
//                                                     ${data["fecha_creacion"]}  
//                                                 </td>
//                                                 <td>
//                                                     ${data["created_at"]}  
//                                                 </td>

//                                             </tr>
//                                         `);
//                                         $.get('../api/example/transteiner/getTemplates/' + id_empresa, function (returnedDa) {
//                                             proyect = JSON.parse(returnedDa);
//                                             //console.log(proyecto);
//                                             if (proyect["error"] == false) {
//                                                 proyect['data'].forEach(function (membe) {
//                                                     $("#selectTemplate" + data["id_proyecto"]).append(`
//                                                         <option value="${membe["id_plantilla"]}">${membe["nombre"]}</option>
//                                                     `);
//                                                 });
//                                             }
//                                         });
//                                     } else {
//                                         $("#trackers").append(`
//                                             <tr>

//                                                 <td>
//                                                     ${stringPlantilla}
//                                                     <a href="install_tracker.php?id_proyecto=${data["id_proyecto"]}" class="text-info botones" title="view project"> <i class="mdi mdi-eye text-info"></i></a>
//                                                     <a onclick="deleteProject(${data["id_proyecto"]})" class="font-18 botones"> <i class="mdi mdi-delete text-danger"></i></a>
//                                                 </td>

//                                                 <td style="width:300px;">
//                                                     ${data["plantilla"][0]["nombre"]}
//                                                 </td>
//                                                 <td>
//                                                     ${data["info_lead"][0]["firstName"] + " " + data["info_lead"][0]["lastName"]}
//                                                 </td>
//                                                 <td>
//                                                     ${data["info_lead"][0]["addres"]}
//                                                 </td>
//                                                 <td>
//                                                     ${etiqueta}
//                                                 </td>
//                                                 <td>
//                                                     <div role="progressbar2" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100" style="--value:${data["porcentaje"]}"></div>
//                                                 </td>
//                                                 <td>
//                                                     ${data["fecha_creacion"]}
//                                                 </td>
//                                                 <td>
//                                                     ${data["created_at"]}  
//                                                 </td>

//                                             </tr>
//                                         `);
//                                     }
//                                 });
//                                 $("#table").DataTable({
//                                     "order": [[6, "desc"]],
//                                     "ordering": true
//                                 });
//                             } else {
//                                 $("#trackers").append(`
//                                     <tr>
//                                         <td>No data available in table</td>
//                                     <tr>
//                                 `);
//                             }
//                         });
//                     }
//                 });
//             }
//         });
//     }
// }

function deleteGuia(id_guia) {
    swal({
        title: "TALLER MECÁNICO",
        text: "¿Deseas eliminar esta cita?",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#27b394",
        confirmButtonText: "Sí",
        cancelButtonText: 'No',
        closeOnConfirm: false
    }, function () {
        $.post('../api/example/transteiner/deleteGuia', {
            id_guia: id_guia
        }, function (returnedData) {
            proyecto = JSON.parse(returnedData);
            if (proyecto["error"] == false) {
                SweetAlert("url_success", proyecto["msg"], "guias.php");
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


    $.get('../api/example/bluenergy/getPermisos/' + id_principal, {}, function (returnedDat) {
        proyecto = JSON.parse(returnedDat);
        //console.log(proyecto);
        if (proyecto["error"] == false) {
            proyecto['data'].forEach(function (member) {
                //console.log(member);
                if (member["permiso"] == "Project_Management") {
                    //+member["levels"]+"&"+id_principal

                    $.post('../api/example/bluenergy/obtenerProjectsTrackerFiltro/', {
                        levels: member["levels"],
                        id_principal: id_principal,
                        consulta: consulta,
                    }, function (returnedData) {
                        var returned = JSON.parse(returnedData)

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
                                                <a href="install_tracker.php?id_proyecto=${data["id_proyecto"]}" class="text-info" title="view project"> View </a>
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
                    });

                }
            });
        }
    });
} 
