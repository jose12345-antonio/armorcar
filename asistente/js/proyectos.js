var id_principal = document.getElementById("id_principal")?.value;

$(document).ready(function () {

    filtro()

});

/* AGREGAR PLANTILLA A PROYECTO */
function agregarPlantilla(id_proyecto) {
    id_plantilla = $("#selectTemplate" + id_proyecto).val();
    $.post('../api/v1/armorcar/createProject', {
        id_proyecto: id_proyecto,
        id_plantilla: id_plantilla
    }, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            SweetAlert("url_success", proyecto["msg"], "proyectos.php");
        } else {
            SweetAlert("error", proyecto["msg"]);
        }
    });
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
    $.post('../api/v1/armorcar/getTemplatesG', { id_tipo: id_tipo }, function (returnedDat) {
        proyecto = JSON.parse(returnedDat);

        if (proyecto["error"] == false) {
            $("#selectTemplate" + id_proyecto).text("")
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
    $.post('../api/v1/armorcar/deleteProjectTemplate', {
        id_proyecto: id_proyecto,
        id_plantilla: id_plantilla
    }, function (returnedData) {
        proyecto = JSON.parse(returnedData);
        if (proyecto["error"] == false) {
            //SweetAlert("url_success", proyecto["msg"], "trackers.php");

            /* AGREGAR NUEVA PLANTILLA A PROYECTO */
            $.post('../api/v1/armorcar/createProject', {
                id_proyecto: id_proyecto,
                id_plantilla: id_plantilla
            }, function (returnedData) {
                proyecto = JSON.parse(returnedData);
                if (proyecto["error"] == false) {
                    SweetAlert("url_success", proyecto["msg"], "proyectos2.php");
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
                        // helpers seguros
                        const safe = (v, d = '—') => (v === null || v === undefined || v === '' ? d : v);

                        // -------- fuentes de CITA (vienen en data.info_lead[0])
                        const lead = (data.info_lead && data.info_lead[0]) ? data.info_lead[0] : {};

                        const clienteNombre = safe(
                            (lead.cliente && lead.cliente[0]?.nombre) || lead.cliente?.nombre || lead.cliente || ''
                        );

                        const placa = safe((lead.vehiculo && lead.vehiculo[0]?.placa) || lead.vehiculo?.placa || '');
                        const plan = safe((lead.planes && lead.planes[0]?.nombre) || lead.planes?.nombre || '');
                        const taller = safe((lead.taller && lead.taller[0]?.nombre) || lead.taller?.nombre || '');

                        const fecha = safe(lead.fecha);
                        const hora = safe(lead.hora);
                        const motivo = safe(lead.motivo_cita);

                        const estadoVal = safe(lead.status || 'AGENDADO');
                        const estado = `<span class="badge bg-secondary">${estadoVal}</span>`;

                        // -------- plantillas / hitos / tareas / progreso
                        const numHitos = Number(data.num_hito || (data.hitos ? data.hitos.length : 0) || 0);

                        // suma de tareas desde cada hito (acepta num_tarea o num_tareas)
                        const numTareas = (data.hitos || []).reduce((acc, h) => {
                            const n = parseInt(h.num_tarea ?? h.num_tareas ?? 0, 10);
                            return acc + (isNaN(n) ? 0 : n);
                        }, 0);

                        const porcentaje = Number(parseFloat(data.porcentaje || 0).toFixed());
                        let milestone = '';
                        if (porcentaje === 0) milestone = "<span class='badge badge-info-lighten'>Creado</span>";
                        else if (porcentaje === 100) milestone = "<span class='badge badge-success-lighten'>Completado</span>";
                        else milestone = "<span class='badge badge-secondary-lighten'>En proceso</span>";

                        const progreso = `
                            <div role="progressbar2" aria-valuenow="${porcentaje}" aria-valuemin="0" aria-valuemax="100" style="--value:${porcentaje}"></div>
                        `;

                        // acciones
                        const acciones = `
                        <a href="seguimiento_proyecto.php?id_proyecto=${data.id_proyecto}" class="text-info botones d-none" title="ver">Ver</a>
                        ${(parseInt(data.porcentaje) <= 0 || data.porcentaje === "") ?
                                `<a onclick="cambiarPlantilla(${data.id_proyecto}, '${data.plantilla?.[0]?.validar_ruta ?? ''}')" class="action-icon ms-2" title="cambiar plantilla"><i class="ri-swap-line"></i></a>`
                                : ''}`;

                        $("#trackers").append(`
                            <tr>
                            <td>${acciones}</td>
                            <td>${clienteNombre}</td>
                            <td>${progreso}</td>
                            <td>${placa}</td>
                            <td>${plan}</td>
                            <td>${taller}</td>
                            <td>${fecha}</td>
                            <td>${hora}</td>
                            <td>${motivo}</td>
                            <td>${estado}</td>
                            <td>${numHitos}</td>
                            <td>${numTareas}</td>
                            <td>${safe(data.updated_at || data.created_at)}</td>
                            </tr>
                        `);
                    });


                    $("#table").DataTable({
                        order: [[5, "desc"], [6, "desc"]], // 5=Fecha, 6=Hora
                        scrollX: true,
                        responsive: true,
                        language: { url: "//cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json" }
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
        // var id_principal = document.getElementById("id_principal")?.value;
        // $.get('../api/example/bluenergy/getPermisos/' + id_principal, {}, function (returnedDat) {
        //     proyecto = JSON.parse(returnedDat);
        //     if (proyecto["error"] == false) {
        //         proyecto['data'].forEach(function (member) {
        //             if (member["permiso"] == "Project_Management") {
        //                 $.post('../api/example/bluenergy/obtenerProjectsTracker/',{dateStart: dateStart, dateEnd: dateEnd}, function (returnedData) {
        //                     returned = JSON.parse(returnedData);
        //                     var stringPlantilla;
        //                     if (returned["error"] == false) {
        //                         $('#table').dataTable().fnClearTable();
        //                         $('#table').dataTable().fnDraw();
        //                         $('#table').dataTable().fnDestroy();
        //                         returned["data"].forEach(function (data) {
        //                             if ((parseInt(data["porcentaje"]) == "0") || (data["porcentaje"] == "")) {
        //                                 stringPlantilla = `<a onclick="cambiarPlantilla(${data["id_proyecto"]})" class="action-icon" title="register template"> <i class="ri-swap-line"></i></a>`;
        //                             } else {
        //                                 stringPlantilla = '';
        //                             }

        //                             if (data["estado"] == 'A') {
        //                                 var etiqueta = "<h5><span class='badge badge-info-lighten'><i class='mdi mdi-bitcoin'></i> Ongoing </span></h5>"
        //                             } else if (data["estado"] == 'C') {
        //                                 var etiqueta = "<h5><span class='badge badge-success-lighten'><i class='mdi mdi-bitcoin'></i> Completed </span></h5>"
        //                             } else if (data["estado"] == 'E') {
        //                                 var etiqueta = "<h5><span class='badge badge-danger-lighten'><i class='mdi mdi-bitcoin'></i> Cancelled </span></h5>"
        //                             }
        //                             if (data["id_plantilla"] == "") {
        //                                 $("#trackers").append(`
        //                                     <tr>

        //                                         <td>
        //                                             <a onclick="agregarPlantilla(${data["id_proyecto"]})" class="font-18 botones" title="register template"> <i class="ri-save-3-line"></i></a> 
        //                                             <!--a href="javascript:void(0);" class="action-icon"> <i class="mdi mdi-square-edit-outline"></i></!--a>
        //                                             <a onclick="deleteProject(${data["id_proyecto"]})" class="font-18 botones"> <i class="mdi mdi-delete text-danger"></i></a>
        //                                         </td>

        //                                         <td style="width:300px;">
        //                                             <select id="selectTemplate${data["id_proyecto"]}" class="form-select">
        //                                             </select>
        //                                         </td>
        //                                         <td>
        //                                             ${data["info_lead"][0]["firstName"] + " " + data["info_lead"][0]["lastName"]}
        //                                         </td>
        //                                         <td>
        //                                             ${data["info_lead"][0]["addres"]}
        //                                         </td>
        //                                         <td>
        //                                             ${etiqueta}
        //                                         </td>
        //                                         <td>
        //                                             <div role="progressbar2" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100" style="--value:0"></div>
        //                                         </td>
        //                                         <td>
        //                                             ${data["fecha_creacion"]}  
        //                                         </td>
        //                                         <td>
        //                                             ${data["created_at"]}  
        //                                         </td>

        //                                     </tr>
        //                                 `);
        //                                 $.get('../api/example/transteiner/getTemplates/' + id_empresa, function (returnedDa) {
        //                                     proyect = JSON.parse(returnedDa);
        //                                     //console.log(proyecto);
        //                                     if (proyect["error"] == false) {
        //                                         proyect['data'].forEach(function (membe) {
        //                                             $("#selectTemplate" + data["id_proyecto"]).append(`
        //                                                 <option value="${membe["id_plantilla"]}">${membe["nombre"]}</option>
        //                                             `);
        //                                         });
        //                                     }
        //                                 });
        //                             } else {
        //                                 var chasis = ""
        //                             var generador = ""
        //                             if (data["info_lead"][0]["chasis"] == "N") {
        //                                 chasis = "No"
        //                             } else {
        //                                 chasis = "Si"
        //                             }

        //                             if (data["info_lead"][0]["generador"] == "N") {
        //                                 generador = "No"
        //                             } else {
        //                                 generador = "Si"
        //                             }
        //                             $("#trackers").append(`
        //                                 <tr>

        //                                     <td>
        //                                         ${stringPlantilla}
        //                                         <a href="seguimiento_proyecto.php?id_proyecto=${data["id_proyecto"]}" class="text-info botones" title="view project"> view </a>
        //                                         <!-- <a onclick="deleteProject(${data["id_proyecto"]})" class="font-18 botones"> <i class="mdi mdi-delete text-danger"></i></a> -->
        //                                     </td>

        //                                     <td>
        //                                         ${data["plantilla"][0]["nombre"]}
        //                                     </td>
        //                                     <td>
        //                                         ${data["info_lead"][0]["booking"]}
        //                                     </td>
        //                                     <td>
        //                                         ${data["info_lead"][0]["orden"]}
        //                                     </td>
        //                                     <td>
        //                                         ${data["info_lead"][0]["cliente"]}
        //                                     </td>
        //                                     <td>
        //                                         ${data["info_lead"][0]["chofer"]}
        //                                     </td>
        //                                     <td>
        //                                         ${data["info_lead"][0]["fecha_emision"]}
        //                                     </td>
        //                                     <td>
        //                                         ${data["info_lead"][0]["punto_llegada"]}
        //                                     </td>
        //                                     <td>
        //                                         ${data["info_lead"][0]["tipo_ctner"]}
        //                                     </td>
        //                                     <td>
        //                                         ${data["info_lead"][0]["tipo_viaje"]}
        //                                     </td>
        //                                     <td>
        //                                         ${data["info_lead"][0]["terminal"]}
        //                                     </td>
        //                                     <td>
        //                                         ${chasis}
        //                                     </td>
        //                                     <td>
        //                                         ${generador}
        //                                     </td>

        //                                     <td>
        //                                         ${milestone}
        //                                     </td>
        //                                     <td>
        //                                         <div role="progressbar2" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100" style="--value:${parseFloat(data["porcentaje"]).toFixed()}"></div>
        //                                     </td>
        //                                     <td>
        //                                         ${data["created_at"]}  
        //                                     </td>

        //                                 </tr>
        //                             `);
        //                             }
        //                         });
        //                         $("#table").DataTable({
        //                             "order": [[6, "desc"]],
        //                             "ordering": true
        //                         });
        //                     } else {
        //                         $("#trackers").append(`
        //                             <tr>
        //                                 <td>No data available in table</td>
        //                             <tr>
        //                         `);
        //                     }
        //                 });
        //             }
        //         });
        //     }
        // });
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
                    }, function (returnedData) {
                        var returned = JSON.parse(returnedData)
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
                                    $.get('../api/v1/armorcar/getTemplates/' + id_empresa, function (returnedDat) {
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
                                                <a href="seguimiento_proyecto.php?id_proyecto=${data["id_proyecto"]}" class="text-info" title="view project"> View </a>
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