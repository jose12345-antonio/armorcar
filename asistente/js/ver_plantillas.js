var categoryList = ""
var c = 0
var contTarea = 0
var contT = 0
var i = 0

$(document).ready(function () {

    $.get('../api/v1/armorcar/all/', {}, function (returnedData) {

        if (returnedData["error"] == false) {

            // ✅ Limpia por si recargas o vuelves a entrar
            $("#Producto-data").empty();

            returnedData["plantillas"].forEach(function (plantilla) {

                const estadoHtml = badgeEstado(plantilla["estado"]);
                const defectoHtml = iconoDefecto(plantilla["defecto"]);

                // ✅ Escapar comillas simples en nombre para onclick
                const nombreSeguro = String(plantilla["nombre"] ?? "").replaceAll("'", "\\'");

                $("#Producto-data").append(`
          <tr>
            <td class="align-middle">${plantilla['nombre'] ?? ""}</td>

            <td class="text-center align-middle">
              ${defectoHtml}
            </td>

            <td class="text-center align-middle">
              ${plantilla["cantidad_hito"] ?? 0}
            </td>

            <td class="align-middle">
              ${plantilla['nota'] ?? ""}
            </td>

            <td class="text-center align-middle">
              ${plantilla['fecha_creacion'] ?? ""}
            </td>

            <td class="text-center align-middle">
              ${estadoHtml}
            </td>

            <td class="text-center align-middle">
              <div class="d-flex justify-content-center align-items-center gap-2">
                <!--a href="javascript:void(0)" onclick="editarPlantilla(${plantilla['id_plantilla']}, '${nombreSeguro}')" title="Editar" class="btn btn-primary">
                  <i class="ri-edit-2-fill"></i>
                </a-->
                <a href="crear_plantilla.php?id_plantilla=${plantilla['id_plantilla']}" title="Editar" class="btn btn-primary">
                  <i class="ri-edit-2-fill"></i>
                </a>

                <a href="javascript:void(0)" onclick="eliminar(${plantilla['id_plantilla']})" title="Eliminar" class="btn btn-danger">
                  <i class="ri-delete-bin-fill"></i>
                </a>

                <a href="javascript:void(0)" onclick="abrirModal(${plantilla['id_plantilla']}, '${nombreSeguro}')" title="Ver" class="btn btn-info">
                  <i class="ri-eye-fill"></i>
                </a>
              </div>
            </td>
          </tr>
        `);
            });

            // ✅ Destruir si ya existe (evita duplicados)
            if ($.fn.DataTable.isDataTable("#templateDatatable")) {
                $("#templateDatatable").DataTable().destroy();
            }

            $("#templateDatatable").DataTable({
                order: [[2, "desc"]],
                ordering: true,
                scrollX: true,
                responsive: false,
                autoWidth: false,
                columnDefs: [
                    { targets: [1, 2, 4, 5, 6], className: "text-center align-middle" },
                    { targets: [3], className: "align-middle col-comentario" }, // ✅ Comentario 35%
                    { targets: [0], className: "align-middle col-nombre" } // ✅ Comentario 35%
                ],
            });


        } else {
            SwalError("Existió un error. Por favor actualice la ventana.");
        }

    }, 'json');

});


function badgeEstado(estado) {
    if (estado === "A") {
        return `<span class="badge rounded-pill bg-success">Activo</span>`;
    }
    if (estado === "E") {
        return `<span class="badge rounded-pill bg-danger">Inactivo</span>`;
    }
    return `<span class="badge rounded-pill bg-secondary">Sin estado</span>`;
}

function iconoDefecto(defecto) {
    const esDefecto = (defecto !== "false" && defecto !== false && defecto !== 0 && defecto !== "0" && defecto !== null);
    return esDefecto
        ? `<i class="fs-3 ri-checkbox-circle-line text-success"></i>`
        : `<i class="fs-3 ri-close-circle-line text-danger"></i>`;
}
function abrirModal(id_plantilla, nombre_plantilla) {
    $("#alert").text("");
    $("#alert").append(`
        <button id="modal" type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bs-example-modal-lg" data-bs-whatever="@mdo" style="display:none;">Open modal for @mdo</button>
        <div class="modal fade" id="bs-example-modal-lg" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title text-dark" id="myLargeModalLabel">Hitos y tareas</h4>
                        <button id="modalClose" type="button" class="btn btn-danger btn-sm" data-bs-dismiss="modal" aria-label="Close"><i class="ri-close-line"></i></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-xxl-12 col-lg-12 col-md-12 col-sm-12">
                                <div class="mb-4">
                                    <label for="">Nombre de plantilla</label>
                                    <input class="form-control" id="nombrePlantilla" value="${nombre_plantilla}" readOnly>
                                </div>
                            </div>
                        </div>
                        <div class="tab-content">
                            <div class="tab-pane show active" id="card-accordions-preview" role="tabpanel">
                                <div class="accordion" id="CardaccordionExample">
                                    
                                </div>
                            </div>

                            <div class="tab-pane code" id="card-accordions-code" role="tabpanel">
                                <button class="btn-copy-clipboard" data-clipboard-action="copy">Copy</button>
                            </div>
                        </div>
                        
                    </div>
                </div>
            </div>
        </div>
    `);

    $.post('../api/v1/armorcar/getHitosByPlantilla', { id_plantilla: id_plantilla }, function (proyecto) {
        //console.log(proyecto);
        if (proyecto["error"] == false) {
            var i = 0;
            proyecto['data'].forEach(function (member) {
                var nota = "";
                if (member["nota"] != "") {
                    var nota = `<h5 class='card-title'><strong>Note:</strong> ${member["nota"]} </h5>`;
                }
                //agregar nombre del manager hito


                $("#CardaccordionExample").append(`
                    <div class="card accordion mb-0">
                        <div class="accordion-item m-2" id="Cardheading${i}">
                            <h5 class='m-0 accordion-header'>    
                                <a class="custom-accordion-title accordion-button d-block pt-2 pb-2 text-dark fs-4" data-bs-toggle="collapse" href="#Cardcollapse${i}" aria-expanded="false" aria-controls="Cardcollapse${i}">
                                    ${member["nombre"]}
                                </a>
                            </h5> 
                        </div>
                        <div id="Cardcollapse${i}" class="collapse" aria-labelledby="Cardheading${i}" data-bs-parent="#CardaccordionExample" style="">
                            <div class="card">
                                <div class="card-body">
                                ${nota}
                                    <div class="table-responsive">
                                        <table class="table table-centered table-striped dt-responsive nowrap w-100">
                                            <thead>
                                                <tr>
                                                    <th>Nombre</th>
                                                    <th>Nota</th>
                                                    <th>Fecha creacion</th>
                                                    <th>Tipo</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tarea${i}">
                                                
                                            </tbody>
                                        </table>
                                    </div> 
                                </div>
                            </div>
                        </div>
                    </div>
                `);
                var c = i;

                $.post('../api/v1/armorcar/getTareasByHito', { id_hitoPlantilla: member["id_hitoPlantilla"] }, function (proyect) {

                    //console.log(proyect);
                    if (proyect["error"] == false) {

                        proyect['data'].forEach(function (mem) {
                            var tipo;
                            if (mem["tipo"] == "F") {
                                tipo = `<p class="text-info"><i class="ri-file-upload-line"></i>Documento</p>`;
                            } else if (mem["tipo"] == "T") {
                                tipo = `<p class="text-info"><i class="ri-file-edit-line"></i>Texto</p>`;
                            } else if (mem["tipo"] == "C") {
                                tipo = `<p class="text-info"><i class="ri-file-edit-line"></i>Formulario</p>`;
                            } else if (mem["tipo"] == "P") {
                                tipo = `<p class="text-info"><i class="ri-image-fill"></i>Fotos</p>`;
                            } else if (mem["tipo"] == "L") {
                                tipo = `<p class="text-info"><i class="mdi mdi-bus-marker"></i>Ubicación</p>`;
                            } else if (mem["tipo"] == "D") {
                                tipo = `<p class="text-info"><i class="mdi mdi-calendar-range"></i>Fecha y Hora</p>`;
                            }
                            $("#tarea" + c).append(`
                                <tr>
                                    <td>${mem["nombre"]}</td>
                                    <td>${mem["nota"]}</td>
                                    <td>${mem["fecha_creacion"]}</td>
                                    <td>${tipo}</td>
                                </tr>
                            `);
                        });
                    }
                }, 'json');

                i = i + 1;
            });
        }
    }, 'json');



    $("#modal").click();
}

function editarPlantilla(id_plantilla, nombre_plantilla) {
    $("#alert").text("");
    $("#alert").append(`
        <button id="modal" type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bs-example-modal-lg" data-bs-whatever="@mdo" style="display:none;">Open modal for @mdo</button>
        <div class="modal fade" id="bs-example-modal-lg" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title text-dark" id="myLargeModalLabel">Hitos y tareas</h4>
                        <button id="modalClose" type="button" class="btn btn-danger btn-sm" data-bs-dismiss="modal" aria-label="Close"><i class="ri-close-fill"></i></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-xxl-12 col-lg-12 col-md-12 col-sm-12">
                                <div class="mb-4">
                                    <label for="">Nombre de plantilla</label>
                                    <input class="form-control" id="nombrePlantilla" value="${nombre_plantilla}">
                                </div>
                            </div>
                        </div>
                        <div class="tab-content">
                            <div class="tab-pane show active" id="card-accordions-preview" role="tabpanel">
                                <div class="accordion" id="accordionFlushExample">
                                    
                                </div>
                            </div>

                            <div class="tab-pane code" id="card-accordions-code" role="tabpanel">
                                <button class="btn-copy-clipboard" data-clipboard-action="copy">Copy</button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-primary" onclick="guardarTareas()">Editar plantilla</button>
                    </div>
                </div>
            </div>
        </div>
    `);

    $.post('../api/v1/armorcar/getHitosByPlantilla', { id_plantilla: id_plantilla }, function (proyecto) {

        //console.log(proyecto);
        if (proyecto["error"] == false) {
            hitosList = proyecto["data"]
            proyecto['data'].forEach(function (member, index) {
                var nota = "";
                var check = ""
                if (member["nota"] != "") {
                    var nota = `<h5 class='card-title'><strong>Note:</strong> ${member["nota"]} </h5>`;
                }

                if (member.aux == "true" && member.aux_2 == "false") {
                    check = `
                    <div class="form-check me-2">
                        <input type="radio" id="customRadio1-${i}" name="customRadio${i}" class="form-check-input me-1 customRadio${i}" checked>
                        <label class="form-check-label" for="customRadio1">Chófer</label>
                    </div>
                    <div class="form-check me-2">
                        <input type="radio" id="customRadio2-${i}" name="customRadio2${i}" class="form-check-input me-1 customRadio2${i}">
                        <label class="form-check-label" for="customRadio2">Administrador</label>
                    </div>
                    `
                } else if (member.aux_2 == "true" && member.aux == "false") {
                    check = `
                    <div class="form-check me-2">
                        <input type="radio" id="customRadio1-${i}" name="customRadio${i}" class="form-check-input me-1 customRadio${i}">
                        <label class="form-check-label" for="customRadio1">Chófer</label>
                    </div>
                    <div class="form-check me-2">
                        <input type="radio" id="customRadio2-${i}" name="customRadio${i}" class="form-check-input me-1 customRadio2${i}" checked>
                        <label class="form-check-label" for="customRadio2">Administrador</label>
                    </div>
                    `

                }
                if (index != 0) {
                    $("#accordionFlushExample").append(`
                            <div class="accordion-item m-2" id="Cardheading${i}">
                                <h3 class='m-0 accordion-header'>    
                                    <input class="form-control hitoPlantilla" type="hidden" name="hitoPlantilla" value="${member["id_hitoPlantilla"]}">
                                    <a class="custom-accordion-title fw-normal accordion-button d-block pt-2 pb-2 collapsed text-dark fs-4" data-bs-toggle="collapse" href="#Cardcollapse${i}" aria-expanded="false" aria-controls="Cardcollapse${i}">
                                        ${member["nombre"]}
                                    </a>
                                </h3>
                            </div> 
                            <div id="Cardcollapse${i}" class="collapse accordion-collapse" aria-labelledby="Cardheading${i}" data-bs-parent="#CardaccordionExample" style="">
                                <div class="card">
                                    <div class="card-body">
                                        <div id="buttonView${i}">
                                        </div>
                                        <div class="mt-2 mb-2 d-flex justify-content-center align-items-center" id="listCheck${i}">
                                            ${check}
                                        </div> 
                                        <div class="table-responsive">
                                            <table class="table table-centered table-striped dt-responsive nowrap w-100">
                                                <thead>
                                                    <tr class="text-center text-dark">
                                                        <th>Tareas a realizar</th>
                                                        <th>Nota</th>
                                                        <th>Tipo</th>
                                                        <th></th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tarea${i}">
                                                    
                                                </tbody>
                                            </table>
                                        </div> 
                                    </div>
                                </div>
                            </div>
                    `);
                } else {
                    $("#accordionFlushExample").append(`
                    <div class="accordion-item m-2" id="Cardheading${i}">
                        <h3 class='m-0 accordion-header'>    
                            <input class="form-control hitoPlantilla" type="hidden" name="hitoPlantilla" value="${member["id_hitoPlantilla"]}">
                            <a class="custom-accordion-title fw-normal accordion-button d-block pt-2 pb-2 collapsed text-dark fs-4" data-bs-toggle="collapse" href="#Cardcollapse${i}" aria-expanded="false" aria-controls="Cardcollapse${i}">
                                ${member["nombre"]}
                            </a>
                        </h3>
                    </div>
                    <div id="Cardcollapse${i}" class="collapse accordion-collapse" aria-labelledby="Cardheading${i}" data-bs-parent="#CardaccordionExample" style="">
                        <div class="card">
                            <div class="card-body">
                                <div class="mt-2 mb-2 d-flex justify-content-center align-items-center">
                                ${check}
                                </div> 
                                <div id="buttonView${i}">
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-centered table-striped dt-responsive nowrap w-100">
                                        <thead>
                                            <tr class="text-center text-dark">
                                                <th>Tareas a realizar</th>
                                                <th>Nota</th>
                                                <th>Tipo</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody id="tarea${i}">
                                            
                                        </tbody>
                                    </table>
                                </div> 
                            </div>
                        </div>
                    </div>
    `);
                }


                var c = i;
                $.post('../api/v1/armorcar/getTareasByHito', { id_hitoPlantilla: member["id_hitoPlantilla"] }, function (proyect) {
                    if (proyect["error"] == false) {

                        proyect['data'].forEach(function (mem, indexTarea) {

                            $("#tarea" + c).append(`
                            <tr id="tr-${contTarea}"> 
                                <td> 
                                    <div class="mb-3 col-md-12"> 
                                        <input class="form-control idTareaPlantilla${c}" type="hidden" name="idTareaPlantilla${c}" id="idTareaPlantilla-${c}-${indexTarea}" value="${mem["id_tareaPlantilla"]}">
                                        <textarea class="form-control tareasHito${indexTarea}" name="tareasHito${indexTarea}" id="tareasHito-${c}-${indexTarea}" rows="1">${mem["nombre"]}</textarea>
                                    </div>
                                </td>
                                <td>
                                    <div class="mb-3 col-md-12"> 
                                        <textarea class="form-control areaTarea${contTarea}" rows="1" id="areaTarea-${c}-${indexTarea}" name="areaTarea${contTarea}">${mem["nota"]}</textarea>
                                    </div>
                                </td> 
                                <td>                        
                                    <div class="mb-3 col-md-12">
                                            <select class="form-select tipo${contTarea}" id="tipo-${c}-${indexTarea}" name="tipo${contTarea}" onchange="mostrarForm(${c}, ${indexTarea}, '${mem.formulario}')">
                                                <option value="0">Select</option>
                                                <option value="T">Texto</option>
                                                <option value="F">Documento</option>
                                                <option value="C">Checklist</option>
                                                <option value="P">Fotos</option>
                                                <option value="L">Ubicación</option>
                                                <option value="D">Fecha y Hora</option>
                                            </select>
                                            <select class="form-select mt-2 typeFormulario${contTarea}" id="typeFormulario-${c}-${indexTarea}" name="typeFormulario${contTarea}">
                                            </select>
                                        </div>
                                    </div>
                                </td>
                                <td><button class="btn btn-danger" onclick="eliminarTarea(${contTarea}, ${mem.id_tareaPlantilla})"><i class="ri-delete-bin-fill"></i></button></td> 
                            </tr>
                            `);
                            $(".areaTarea" + contTarea).val(mem["area"])
                            // $("#areaTarea" + contTarea).select2()
                            $(".tipo" + contTarea).val(mem["tipo"])
                            // $("#tipo" + contTarea).select2()

                            contTarea = contTarea + 1
                            mostrarForm(c, indexTarea, mem.formulario);

                        })
                    }
                }, 'json');
                $("#buttonView" + c).append(`<button class="btn btn-primary m-2 float-right" onclick="agregarTarea(${c}, ${member["id_hitoPlantilla"]})"><i class="ri-add-line fs-5"></i> Agregar tarea</button>`)

                i = i + 1;
            })
        }
    }, 'json')


    $("#modal").click();
}

function mostrarForm(numero, index, formulario) {

    $("#typeFormulario-" + numero + "-" + index).empty()

    if ($("#tipo-" + numero + "-" + index).val() == "C") {
        if (formulario != "") {
            $("#typeFormulario-" + numero + "-" + index).removeClass("d-none")
            $.get('../api/v1/armorcar/formularios/all/', {}, function (proyecto) {
                if (proyecto["error"] == false) {
                    $("#typeFormulario-" + numero + "-" + index).append(`<option value="">Seleccione el formulario</option>`)
                    proyecto.formularios.forEach(function (data) {
                        $("#typeFormulario-" + numero + "-" + index).append(`<option value="${data.id_formulario}">${data.nombre_formulario}</option>`)
                    })
                    $("#typeFormulario-" + numero + "-" + index).val(formulario)
                    $("#typeFormulario-" + numero + "-" + index).select()
                }

            }, 'json')
        } else {
            $("#typeFormulario-" + numero + "-" + index).removeClass("d-none")
            $.get('../api/v1/armorcar/formularios/all/', {}, function (proyecto) {
                if (proyecto["error"] == false) {
                    $("#typeFormulario-" + numero + "-" + index).append(`<option value="">Seleccione el formulario</option>`)
                    proyecto.formularios.forEach(function (data) {
                        $("#typeFormulario-" + numero + "-" + index).append(`<option value="${data.id_formulario}">${data.nombre_formulario}</option>`)
                    })
                    $("#typeFormulario-" + numero + "-" + index).val("")
                    $("#typeFormulario-" + numero + "-" + index).select()
                }

            }, 'json')
        }
    } else {
        $("#typeFormulario-" + numero + "-" + index).addClass("d-none")
        $.get('../api/v1/armorcar/formularios/all/', {}, function (proyecto) {
            if (proyecto["error"] == false) {
                $("#typeFormulario-" + numero + "-" + index).append(`<option value="">Seleccione el formulario</option>`)
                proyecto.formularios.forEach(function (data) {
                    $("#typeFormulario-" + numero + "-" + index).append(`<option value="${data.id_formulario}">${data.nombre_formulario}</option>`)
                })
                $("#typeFormulario-" + numero + "-" + index).val("")
                $("#typeFormulario-" + numero + "-" + index).select()
            }

        }, 'json')
    }

}

function agregarTarea(c, id_hito) {

    $("#tarea" + c).append(`
        <tr id="tr-${contTarea}">
            <td>
                <div class="mb-3 col-md-12">
                <input class="form-control" type="hidden" name="idTareaPlantilla" value="0">
                    <textarea class="form-control" name="tareasHito${parseFloat(c) + 1}" rows="1"></textarea>
                </div>
            </td>
            <td>
                <div class="mb-3 col-md-12">
                    <textarea class="form-control" id="areaTarea${contTarea}" rows="1" name="areaTarea${parseFloat(c) + 1}"></textarea>
                </div>
            </td>
            <td>                        
                <div class="mb-3 col-md-12">
                        <select id="tipo${contTarea}" class="form-select tipo" name="tipo${parseFloat(c) + 1}">
                            <option value="0">Seleccionar.....</option>
                            <option value="T">Texto</option>
                            <option value="F">Documento</option>
                            <option value="C">Checklist</option>
                            <option value="P">Fotos</option>
                            <option value="L">Ubicación</option>
                            <option value="D">Fecha y Hora</option>
                        </select>
                    </div>
                </div>
            </td>
            <td><button class="btn btn-danger" onclick="eliminarTarea(${contTarea}, 0)"><i class="ri-delete-bin-fill"></i></button></td>
        </tr>
        `);

    contTarea = contTarea + 1
}

function eliminarTarea(contador, id_tareaPlantilla) {

    if (id_tareaPlantilla != 0) {
        $.post('../api/example/transteiner/deleteTarea', { id_tareaPlantilla: id_tareaPlantilla }, function (returnedData) {
            returned = JSON.parse(returnedData);

            if (returned["error"] == false) {
                SwalSuccess(returned["msg"]);
                $("#tr-" + contador).remove();
            } else {
                SwalError(returned["msg"]);
            }
        });
    } else {
        SwalSuccess("Tarea eliminada");
        $("#tr-" + contador).remove();
    }
}


function guardarTareas() {
    var data = [];
    var hitos = document.getElementsByName("hitoPlantilla");

    if (hitos.length) {
        // RECORRER LISTA DE HITOS
        for (var i = 0; i < hitos.length; i++) {
            var dataTarea = [];

            var idTareaPlantilla = document.getElementsByName("idTareaPlantilla" + i);
            for (var j = 0; j < idTareaPlantilla.length; j++) {
                var tarea = document.getElementById("tareasHito-" + i + "-" + j);
                var areas = document.getElementById("areaTarea-" + i + "-" + j);
                var tipo = document.getElementById("tipo-" + i + "-" + j);
                var typeFormulario = document.getElementById("typeFormulario-" + i + "-" + j);

                // CONSULTAR SI CADA TAREA, TÉCNICO Y AREAS ESTÁN VACÍOS O NO
                if (tarea.value === "") {
                    SweetAlert("error", "Tarea <<" + tarea.value + ">> Falta campos por agregar");
                    return; // SALIR DE LA FUNCIÓN SI HAY CAMPOS VACÍOS
                } else {
                    dataTarea.push({
                        tarea: tarea.value,
                        nota: areas.value,
                        tipo: tipo.value,
                        formulario: typeFormulario.value,
                        idTareaPlantilla: document.getElementById("idTareaPlantilla-" + i + "-" + j)?.value
                    });
                }
            }

            var choferChecked = document.getElementById("customRadio1-" + i);
            var administradorChecked = document.getElementById("customRadio2-" + i);

            data.push({
                hitos: hitos[i].value,
                chofer: choferChecked ? choferChecked.checked : false,
                administrador: administradorChecked ? administradorChecked.checked : false,
                tarea: dataTarea,
            });
        }
    }

    if (data.length !== hitos.length) {
        SweetAlert("error", "Error al actualizar la plantilla");
    } else {
        $.post('../api/example/transteiner/updatePlantilla', { data: data }, function (returnedData) {
            let returned = JSON.parse(returnedData);
            if (returned["error"] === false) {
                SweetAlert("url_success", returned["msg"], "ver_plantillas.php");
            } else {
                SweetAlert("error", returned["msg"]);
            }
        });
    }
}


function eliminar(id_producto) {
    SwalConfirm("¿Estás seguro que deseas eliminar este registro?").then((result) => {
        if (!result.isConfirmed) return;

        $.post('../api/example/transteiner/plantilla/delete/', {
            id_producto: id_producto,
        }, function (returnedData) {
            var returned = JSON.parse(returnedData);

            if (returned["error"] == false) {
                SwalSuccessRedirect(returned["msg"], "ver_plantillas.php");
            } else {
                SwalError(returned["msg"]);
            }
        });
    });
}


function editMilstone(id_plantilla) {
    var id_manager = document.getElementsByName("id_manager");
    var id_correo = document.getElementsByName("id_correo");
    var hitos = [];

    if (id_manager.length) {
        for (let step = 0; step < id_manager.length; step++) {
            let id_hito = id_manager[step].dataset.id;
            hitos.push({ id_hito: id_hito, id_manager: id_manager[step].value, id_correo: id_correo[step].value });
        }
    } else {
        let id_hito = id_manager.dataset.id;
        hitos.push({ id_hito: id_hito, id_manager: id_manager.value, id_correo: id_correo.value });
    }


    $.post('../api/example2/bluenergy/editarHitosTemplate', {
        hitos: hitos,
        id_plantilla: id_plantilla,
    }, function (returnedData) {
        console.log(returnedData);
        returned = JSON.parse(returnedData);
        //console.log(returned);
        if (returned["error"] == false) {
            SweetAlert("url_success", returned["msg"], "templates.php?");
        } else {
            SweetAlert("error", returned["msg"]);
        }
    });

    console.log(hitos);
    /*
    id_manager.forEach(function (info){
        console.log(info);
        var id_valor = info.dataset.id;
    });
    */
}

function addDefault(id_plantilla) {

    $.post('../api/example2/bluenergy/agregarDefectoPlantilla', {
        id_plantilla: id_plantilla,
        id_empresa: id_empresa,
    }, function (returnedData) {
        console.log(returnedData);
        returned = JSON.parse(returnedData);
        //console.log(returned);
        if (returned["error"] == false) {
            SweetAlert("url_success", returned["msg"], "templates.php?");
        } else {
            SweetAlert("error", returned["msg"]);
        }
    });

}