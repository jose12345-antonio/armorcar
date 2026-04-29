<?php
require 'includes/header.php';
//$id_usuario
if ($id_usuario) {
    $input_id_usuario = "<input type='hidden' id='id_usuario' value='$id_usuario' >";
    echo $input_id_usuario;
}
foreach ($permisos["data"] as $key => $value) {
    if ($value["permiso"] == "Users" && $value["valor"] == "false") {
        echo "<script>window.location.href = 'trackers.php'</script>";
    }
}
?>

<style>
    /* Mantener la tabla sin estirar por textos largos */
    #table {
        table-layout: fixed;
        width: 100%;
    }

    /* Columna Descripción: ancho fijo + ellipsis */
    #table td.col-desc,
    #table th.col-desc {
        width: 35%;
        max-width: 35%;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

        /* Columna Descripción: ancho fijo + ellipsis */
    #table td.col-nombre,
    #table th.col-nombre {
        width: 15%;
        max-width: 15%;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
</style>


<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="">ARMORCAR</a></li>
                        <li class="breadcrumb-item active">FORMULARIOS</li>
                    </ol>
                </div>
                <h4 class="page-title">Formularios</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light py-2">
                    <a type="button" class="btn btn-primary" href="crear_formulario.php">Crear Formulario</a>
                </div>
                <div class="card-body">
                    <div class="tab-content">

                        <div class="tab-pane show active" id="basic-datatable-preview">

                            <table id="table" class="table w-100 nowrap">
                                <thead>
                                    <tr>
                                        <th class="col-nombre">Nombre del formulario</th>
                                        <th class="col-desc">Descripción</th>
                                        <th>Número de preguntas</th>
                                        <th>Acciones</i></th>
                                    </tr>
                                </thead>

                                <tbody id="Formulario-data">

                                </tbody>
                            </table>
                        </div> <!-- end preview-->

                    </div> <!-- end tab-content-->
                </div> <!-- end card body-->
            </div> <!-- end card -->
        </div><!-- end col-->
    </div> <!-- end row-->

</div>

<!-- Modal: Ver preguntas del formulario -->
<div class="modal fade" id="modalPreguntas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Preguntas del formulario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="sinPreguntas" class="alert alert-info d-none">
                    No se encontraron preguntas para este formulario.
                </div>

                <div id="contentPreguntas">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead>
                                <tr>
                                    <th style="width:60px">#</th>
                                    <th>Pregunta</th>
                                    <th>Descripción</th>
                                    <th style="width:120px">Tipo</th>
                                    <th>Respuesta / Opciones</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyPreguntas"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>


<script src="theme/assets/vendor/select2/js/select2.min.js"></script>
<script src="theme/assets/vendor/jquery-mask-plugin/jquery.mask.min.js"></script>

<!-- Alerts js -->
<!-- <script src="js/alerts.js?v0.0.16"></script> -->
<?php
require 'includes/footer.php';
?>
<script>
    $.get('../api/v1/armorcar/formularios/all', {}, function(formularios) {


        if (formularios["error"] == false) {

            formularios["formularios"].forEach(function(form) {
                console.log(form)

                // $("#Formulario-data").append("<tr><td>" + form["nombre"] + "</td><td>" + "<a href='agregar_preguntas.php?id_formulario=" + form["id_formulario"] + "'><button class='btn btn-success btn-circle btn-md' title='Agregar preguntas/categorías' type='button'><i class='fa fa-plus'></i></button></a><a href='quitar_clientes.php?id_formulario=" + form["id_formulario"] + "'><button class='btn btn-info btn-circle btn-md' title='Eliminar Clientes' type='button'>- <i class='fa fa-user'></i></button></a><a href='editar_formulario.php?id_formulario=" + form["id_formulario"] + "'><button class='btn btn-warning btn-circle btn-md' title='Editar' type='button'><i class='fa fa-pencil'></i></button></a>" + "<button title='Borrar' onclick='deleterecord(\"formularios\"," + form["id_formulario"] + ")' class='btn btn-danger btn-circle btn-md' type='button'><i class='fa fa-trash'></i></button>" + "</td></tr>");
                $("#Formulario-data").append(`
                <tr>
                    <td class="col-nombre">${form.nombre_formulario}</td> 
                        <td class="col-desc" title="${(form.descripcion || '').replace(/"/g,'&quot;')}">
                        <a href="javascript:void(0)" class="text-muted text-decoration-none"
                            onclick="verDescripcion(${form.id_formulario}, '${(form.descripcion || '').replace(/\\/g,'\\\\').replace(/'/g,"\\'")}')">
                            ${form.descripcion || ''}
                        </a>
                    </td>
                    <td>${form.numero_preguntas}</td>
                    <td>
                        <a href='crear_formulario.php?id_formulario=${form.id_formulario}' type="button" class="btn btn-sm btn-primary rounded-2">
                            <i class="ri-edit-2-fill"></i>
                        </a>
                        <a type='button' onclick='deleteForm(${form.id_formulario})' class="btn btn-sm btn-danger rounded-2">
                            <i class="ri-delete-bin-fill"></i>
                        </a>
                        <a type='button' class="btn btn-info btn-sm rounded-2" onclick='viewPreguntas(${form.id_formulario})'>
                            <i class="ri-eye-fill"></i>
                        </a>
                    </td>
                </tr>`)
            });

            $("#table").DataTable();
        } else
            Swal.fire({
                icon: 'error',
                title: 'ARMORCAR',
                text: 'Existió un error. Por favor actualice la ventana.',
                confirmButtonText: 'Aceptar'
            });
    })

    function verDescripcion(id_formulario, descripcion) {
        Swal.fire({
            icon: 'info',
            title: 'Descripción del formulario',
            html: `<div style="text-align:left;white-space:pre-wrap;">${descripcion || 'Sin descripción'}</div>`,
            confirmButtonText: 'Cerrar'
        });
    }


    function deleteForm(id_formulario) {
        Swal.fire({
            title: 'ARMORCAR',
            text: '¿Está seguro que desea eliminar este formulario?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'No, cancelar',
            reverseButtons: true
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.post('../api/example/formulario/delete', {
                id_formulario
            }, function(returnedData) {
                let returned = returnedData;

                // por si tu API devuelve string y no json
                if (typeof returnedData === 'string') {
                    try {
                        returned = JSON.parse(returnedData);
                    } catch (e) {}
                }

                if (returned && returned.error === false) {
                    Swal.fire({
                        icon: 'success',
                        title: 'ARMORCAR',
                        text: returned.msg || 'Formulario eliminado.',
                        confirmButtonText: 'Aceptar'
                    }).then(() => location.reload());
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ARMORCAR',
                        text: (returned && returned.msg) ? returned.msg : 'No se pudo eliminar.',
                        confirmButtonText: 'Aceptar'
                    });
                }
            }).fail(function() {
                Swal.fire({
                    icon: 'error',
                    title: 'ARMORCAR',
                    text: 'No se pudo conectar con el servidor.',
                    confirmButtonText: 'Aceptar'
                });
            });
        });
    }


    function viewPreguntas(id_formulario) {
        if (!id_formulario) {
            Swal.fire("ARMORCAR", "No se reconoce el ID del formulario.", "warning");
            return;
        }

        $.post(
            "../api/v1/armorcar/preguntasByIdFormulario/all", {
                id_formulario: id_formulario
            },
            function(returnedData) {

                if (returnedData.error) {
                    Swal.fire("ARMORCAR", returnedData.msg || "Error al obtener las preguntas.", "error");
                    return;
                }

                const preguntas = returnedData.preguntas || returnedData.data || [];
                const $tbody = $("#tbodyPreguntas");
                const $sin = $("#sinPreguntas");
                const $content = $("#contentPreguntas");

                $tbody.empty();

                if (!preguntas.length) {
                    $sin.removeClass("d-none");
                    $content.addClass("d-none");
                } else {
                    $sin.addClass("d-none");
                    $content.removeClass("d-none");

                    preguntas.forEach(function(p, index) {

                        const tipo = (p.tipo || '').toLowerCase();

                        let respuestaHtml = '';
                        if (tipo === 'abierta') {
                            respuestaHtml = `<span class="badge bg-info">Respuesta abierta</span>
                     <div class="text-muted small mt-1">El usuario escribirá su respuesta.</div>`;
                        } else if (tipo === 'cerrada') {
                            const opts = p.options || [];
                            if (!opts.length) {
                                respuestaHtml = `<span class="badge bg-warning text-dark">Sin opciones</span>`;
                            } else {
                                respuestaHtml = `
                                    <ul class="mb-0 ps-3">
                                    ${opts.map(o => `<li>${(o || '').toString()}</li>`).join('')}
                                    </ul>`;
                            }
                        } else {
                            respuestaHtml = `<span class="text-muted">No definido</span>`;
                        }

                        $tbody.append(`
                            <tr>
                            <td>${index + 1}</td>
                            <td>${p.nombre_pregunta || ""}</td>
                            <td>${p.descripcion || ""}</td>
                            <td>${p.tipo || ""}</td>
                            <td>${respuestaHtml}</td>
                            </tr>
                        `);
                    });

                }

                // Mostrar modal
                const modalEl = document.getElementById('modalPreguntas');
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
            },
            "json"
        ).fail(function() {
            Swal.fire("ARMORCAR", "No se pudo conectar con el servidor.", "error");
        });
    }
</script>