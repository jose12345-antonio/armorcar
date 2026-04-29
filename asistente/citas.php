<?php
require 'includes/header.php';

foreach ($permisos["data"] as $key => $value) {
    if ($value["permiso"] == "Project_Management" && $value["valor"] == "false") {
        echo "<script>window.location.href = 'trackers.php'</script>";
    } else {
        break;
    }
}
/*
    foreach($permisos["data"] as $key=>$value) {
        if($value["permiso"] == "Create_Project" && $value["valor"] == "false"){
            echo "<script>window.location.href = 'home.php'</script>";
        }else{
            break;
        }
    }
    */
$fecha = date("Y-m-d");

$fecha1 = date("Y-m-d");
$fecha1 = date("Y-m-d", strtotime($fecha1 . "+ 1 days"));
?>

<style>
    .plan-card {
        transition: all .15s ease-in-out;
    }

    .plan-card:hover {
        transform: translateY(-2px);
    }
</style>

<div class="container-fluid">
    <!-- start page title -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="javascript: void(0);">ARMORCAR</a></li>
                        <li class="breadcrumb-item active">Citas</li>
                    </ol>
                </div>
                <h4 class="page-title">Citas</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row">
                        <div class="col-lg-4">
                            <button class="btn btn-outline-primary rounded-pill" type="button" onclick="openModalNuevaCita()">
                                <i class="ri-folder-add-line fs-5"></i> Crear Cita
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">


                    <div class="tab-content">
                        <div class="tab-pane show active" id="basic-datatable-preview">
                            <!-- <table id="table" class="table table-striped table-centered dt-responsive nowrap w-100"> -->
                            <table id="table" class="table w-100 nowrap">
                                <thead class="table-light">
                                    <tr>
                                        <th>Acciones</th>
                                        <th>Código Armorcar</th>
                                        <th>Cliente</th>
                                        <th>Taller</th>
                                        <th>Plan</th>
                                        <th>Placa</th>
                                        <th>Año</th>
                                        <th>Modelo</th>
                                        <th>Marca</th>
                                        <th>Nivel blindaje</th>
                                        <th>Fecha cita</th>
                                        <th>Hora cita</th>
                                        <th>Motivo</th>
                                        <th>Estado</th>


                                    </tr>
                                </thead>

                                <tbody id="trackers">

                                </tbody>
                            </table>
                            <nav id="paginador" class="d-flex justify-content-between align-items-center mt-2" aria-label="Paginación"></nav>

                        </div>
                    </div>

                </div> <!-- end card-body-->
            </div> <!-- end card-->
        </div> <!-- end col -->
    </div>
</div>
<div id="modalTrackers">
</div>

<div id="container-modal-cita"></div>

<script src="js/guias.js?v=<?php echo time(); ?>"></script>
<!-- Alerts js -->
<!-- <script src="js/alerts.js?v0.0.23"></script> -->
<!-- Google Maps API -->
<!-- <script src="https://maps.google.com/maps/api/js"></script>
<script src="../theme/assets/vendor/gmaps/gmaps.min.js"></script> -->

<?php
require 'includes/footer.php';
?>


<script>
    function openModalNuevaCita() {
        return openModalCitaBase(null, 'create');
    }

    function openModalEditarCita(idCita) {
        return openModalCitaBase(idCita, 'edit');
    }

    function openModalCitaBase(idCita = null, mode = 'create') {
        const firstSafe = (value) => {
            if (!value) return {};
            if (Array.isArray(value)) return value[0] || {};
            if (typeof value === 'object') return value;
            return {};
        };

        const cita = idCita ? (window.citasCache?.[String(idCita)] || null) : null;
        const citaVehiculo = firstSafe(cita?.vehiculo || cita?.id_vehiculo);
        const citaTaller = firstSafe(cita?.taller || cita?.id_taller);
        const citaPlan = firstSafe(cita?.planes || cita?.id_plan);
        const citaCliente = firstSafe(cita?.cliente || cita?.id_cliente);
        const isEdit = mode === 'edit' && !!cita;
        const modalId = isEdit ? 'modalEditarCita' : 'modalNuevaCita';
        const modalTitle = isEdit ? 'Editar Cita' : 'Agregar Nueva Cita';
        const submitText = isEdit ? 'Actualizar Cita' : 'Guardar Cita';
        const submitClass = isEdit ? 'btn btn-primary' : 'btn btn-warning';
        const infoActualHtml = isEdit ? `
            <div class="col-12">
                <div class="alert alert-light border d-flex flex-column flex-md-row justify-content-between gap-2 mb-3">
                    <div><strong>Cita actual:</strong> #${idCita || ''}</div>
                    <div><strong>Estado:</strong> ${cita?.status || 'N/A'}</div>
                    <div><strong>Fecha:</strong> ${cita?.fecha || 'N/A'} ${cita?.hora || ''}</div>
                </div>
            </div>
        ` : '';

        // Limpia instancia previa
        $('#modalNuevaCita').remove();
        $('#modalEditarCita').remove();

        // Inyecta modal
        const modalHtml = `
  <div class="modal fade" id="${modalId}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header py-2">
          <h5 class="modal-title">${modalTitle}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>

        <div class="modal-body">
            <div class="row">
                ${infoActualHtml}
                <div class="col-lg-6 col-md-6 col-sm-12">
                    <div class="mb-3">
                        <label class="form-label">Cliente*</label>
                        <select id="selCliente" class="form-select" style="width:100%"></select>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-12">
                    <div class="mb-3">
                        <label class="form-label">Vehículo*</label>
                        <select id="selVehiculo" class="form-select" style="width:100%"></select>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-12">
                    <div class="mb-3">
                        <label class="form-label">Taller*</label>
                        <select id="selTaller" class="form-select" style="width:100%"></select>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-12">
                    <div class="mb-3">
                        <label class="form-label">Motivo de la Cita :*</label>
                        <input id="txtMotivo" class="form-control" type="text" placeholder="Escribe el motivo">
                    </div>
                </div>
                <div class="col-lg-12 col-md-12 col-sm-12">
                    <div class="mb-3">
                        <label class="form-label">Tipo Plan*</label>

                        <!-- contenedor de tarjetas -->
                        <div id="planesContainer" class="row g-2"></div>

                        <!-- input hidden para validar fácil -->
                        <input type="hidden" id="id_plan_selected" value="">
                        <small class="text-muted">Seleccione un plan de mantenimiento.</small>
                    </div>
                
                </div>
                <div class="col-lg-6 col-md-6 col-sm-12">
                    <div class="mb-3">
                        <label class="form-label">Fecha:*</label>
                        <input id="inpFecha" class="form-control" type="date">
                    </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-12">
                    <div class="mb-2">
                        <label class="form-label">Hora:*</label>
                        <input id="inpHora" class="form-control" type="time">
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button id="btnGuardarCita" class="${submitClass}">${submitText}</button>
        </div>
      </div>
    </div>
  </div>`;
        $('#container-modal-cita').html(modalHtml);

        // Muestra modal
        const modalEl = document.getElementById(modalId);
        const bsModal = new bootstrap.Modal(modalEl);
        bsModal.show();

        // Inicializa Select2 (tema bootstrap4 si lo usas)
        const s2opts = {
            dropdownParent: $('#' + modalId),
            width: '100%',
            placeholder: 'Seleccione…',
            allowClear: true
        };
        $('#selCliente').select2(s2opts);
        $('#selVehiculo').select2(s2opts);
        $('#selTaller').select2(s2opts);
        //$('#selPlan').select2(s2opts);

        // Cargar listas base
        cargarClientes(citaCliente.id_cliente || '', function(clienteIdSeleccionado) {
            if (!isEdit) {
                cargarVehiculosPorCliente(clienteIdSeleccionado || '');
            }
        });
        cargarTalleres(citaTaller.id_taller || cita?.id_taller || '');
        cargarPlanes(citaPlan.id_plan || cita?.id_plan || '');

        // Cuando cambie cliente => cargar vehículos
        $('#selCliente').on('change', function() {
            const idCliente = $(this).val();
            cargarVehiculosPorCliente(idCliente);
        });

        if (isEdit) {
            $('#txtMotivo').val(cita.motivo_cita || '');
            $('#inpFecha').val(cita.fecha || '');
            $('#inpHora').val((cita.hora || '').toString().slice(0, 5));

            cargarVehiculosPorCliente(citaCliente.id_cliente || cita?.id_cliente, citaVehiculo.id_vehiculo || cita?.id_vehiculo);

        }

        // Guardar (solo ejemplo de POST; ajusta URL/param names si tienes tu endpoint)
        $('#btnGuardarCita').on('click', function() {
            const payload = {
                id_cita: idCita,
                id_cliente: $('#selCliente').val(),
                id_vehiculo: $('#selVehiculo').val(),
                id_taller: $('#selTaller').val(),
                motivo_cita: $('#txtMotivo').val()?.trim(),
                // id_plan: $('#selPlan').val(),
                id_plan: $('#id_plan_selected').val(),
                fecha: $('#inpFecha').val(),
                hora: $('#inpHora').val()
            };

            // Validación mínima
            if (!payload.id_cliente || !payload.id_vehiculo || !payload.id_taller || !payload.motivo_cita || !payload.id_plan || !payload.fecha || !payload.hora) {
                Swal.fire({
                    icon: "warning",
                    title: "Campos obligatorios",
                    text: "Complete todos los campos."
                });
                return;
            }

            $.post(isEdit ? '../api/v1/armorcar/editarCita' : '../api/v1/armorcar/crearCita', payload, function(r) {
                if (!r.error) {
                    Swal.fire({
                            icon: "success",
                            title: isEdit ? "Cita actualizada con éxito" : "Registrado con éxito"
                        })
                        .then(() => window.location.href = "citas.php");
                } else {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: r.msg || "Error de registro"
                    });
                }
            }, 'json');

        });
    }

    /* ==== LOADERS ==== */
    function cargarClientes(selectedId = '', onLoaded = null) {
        $('#selCliente').empty().append(new Option('Cargando...', ''));
        $.get('../api/v1/armorcar/getClientes', {}, function(res) {
            const r = (typeof res === 'string') ? JSON.parse(res) : res;
            $('#selCliente').empty().append(new Option('Seleccione un Cliente', ''));
            if (r && r.error === false) {
                (r.data || []).forEach(cli => {
                    // intenta usar id y nombre típicos; ajusta si tus keys son distintas
                    const id = cli.id || cli.id_cliente || cli.idClient || cli.id_usuario;
                    const nombre = cli.nombre || cli.fullname || (cli.nombres ? (cli.nombres + (cli.apellidos ? ' ' + cli.apellidos : '')) : 'Sin nombre');
                    $('#selCliente').append(new Option(nombre, id));
                });
            }
            if (selectedId) {
                $('#selCliente').val(String(selectedId)).trigger('change');
            } else {
                $('#selCliente').val(null).trigger('change');
            }

            if (typeof onLoaded === 'function') {
                onLoaded($('#selCliente').val() || '');
            }
        });
    }


    function cargarVehiculosPorCliente(idCliente, selectedVehiculo = '') {
        $('#selVehiculo').empty().append(new Option('Cargando...', ''));
        if (!idCliente) {
            $('#selVehiculo').empty().append(new Option('Seleccione un Cliente primero', ''));
            $('#selVehiculo').val(null).trigger('change');
            return;
        }
        const pintarVehiculos = (vehiculos) => {
            $('#selVehiculo').empty().append(new Option('Seleccione un Vehículo', ''));

            if (vehiculos.length) {
                vehiculos.forEach(v => {
                    const id = v.id_vehiculo || v.id || v.idVehicle;
                    const placa = v.placa || '';
                    const modelo = (v.modelo && (v.modelo.descripcion || v.modelo[0]?.descripcion)) || v.modelo || '';
                    const marca = (v.marca && (v.marca.descripcion || v.marca[0]?.descripcion)) || v.marca || '';
                    const codigo = v.codigo_armorcar || v.codigo_armocar || '';
                    const label = [placa, modelo, marca, codigo].filter(Boolean).join(' — ');

                    if (id) {
                        $('#selVehiculo').append(new Option(label || ('Vehículo ' + id), id));
                    }
                });
            }

            if ($('#selVehiculo option').length <= 1) {
                $('#selVehiculo').append(new Option('No hay vehículos disponibles para este cliente', ''));
            }

            if (selectedVehiculo) {
                $('#selVehiculo').val(String(selectedVehiculo)).trigger('change.select2');
            } else {
                $('#selVehiculo').val('').trigger('change.select2');
            }

            $('#selVehiculo').trigger('change.select2');
        };

        const normalizarRespuesta = (res) => {
            const r = (typeof res === 'string') ? JSON.parse(res) : res;
            if (!r || r.error !== false) return [];
            return r.vehiculos || r.data || [];
        };

        $.post('../api/v1/armorcar/getVehiculoByIdCliente', { id_cliente: idCliente }, function(res) {
            let vehiculos = normalizarRespuesta(res);

            if (vehiculos.length) {
                pintarVehiculos(vehiculos);
                return;
            }

            $.get(`../api/v1/vehiculos/cliente/${idCliente}`, function(res2) {
                vehiculos = normalizarRespuesta(res2);
                pintarVehiculos(vehiculos);
            }).fail(function() {
                pintarVehiculos([]);
            });
        }).fail(function() {
            $.get(`../api/v1/vehiculos/cliente/${idCliente}`, function(res2) {
                const vehiculos = normalizarRespuesta(res2);
                pintarVehiculos(vehiculos);
            }).fail(function() {
                pintarVehiculos([]);
            });
        });
    }

    function cargarTalleres(selectedId = '') {
        $('#selTaller').empty().append(new Option('Cargando...', ''));
        $.get('../api/v1/armorcar/getTallerAll', {}, function(res) {
            const r = (typeof res === 'string') ? JSON.parse(res) : res;
            $('#selTaller').empty().append(new Option('Seleccione un Taller', ''));
            if (r && r.error === false) {
                (r.taller || []).forEach(t => {
                    const id = t.id || t.id_taller;
                    const nombre = t.nombre || t.name || 'Taller';
                    $('#selTaller').append(new Option(nombre, id));
                });
            }
            if (selectedId) {
                $('#selTaller').val(String(selectedId)).trigger('change');
            } else {
                $('#selTaller').val(null).trigger('change');
            }
        });
    }

    // function cargarPlanes() {
    //     $('#selPlan').empty().append(new Option('Cargando...', ''));
    //     $.get('../api/v1/armorcar/getPlanesMantenimientoAll', {}, function(res) {
    //         const r = (typeof res === 'string') ? JSON.parse(res) : res;
    //         $('#selPlan').empty().append(new Option('Seleccione un Plan', ''));
    //         if (r && r.error === false) {
    //             (r.planes || []).forEach(p => {
    //                 const id = p.id || p.id_plan;
    //                 const nombre = p.nombre || p.name || 'Plan';
    //                 $('#selPlan').append(new Option(nombre, id));
    //             });
    //         }
    //         $('#selPlan').val(null).trigger('change');
    //     });
    // }

    function cargarPlanes(selectedId = '') {
        // UI “cargando”
        $('#planesContainer').html(`
    <div class="col-12">
      <div class="border rounded p-3 text-muted">Cargando planes...</div>
    </div>
  `);

        $.get('../api/v1/armorcar/getPlanesMantenimientoAll', {}, function(res) {
            const r = (typeof res === 'string') ? JSON.parse(res) : res;

            if (!r || r.error !== false) {
                $('#planesContainer').html(`
        <div class="col-12">
          <div class="alert alert-danger mb-0">No se pudieron cargar los planes.</div>
        </div>
      `);
                return;
            }

            const planes = r.planes || [];
            if (!planes.length) {
                $('#planesContainer').html(`
        <div class="col-12">
          <div class="alert alert-warning mb-0">No hay planes disponibles.</div>
        </div>
      `);
                return;
            }

            // limpiar selección previa
            $('#id_plan_selected').val("");

            // pintar tarjetas
            let html = '';
            planes.forEach((p, idx) => {
                const id = p.id_plan || p.id;
                const nombre = p.nombre || 'Plan';
                const img = p.imagen || ''; // viene como "planes_mantenimiento/cambiolaminas.jpg"
                const caracteristicas = p.caracteristicas || '';
                const tiempo = p.tiempo || '';

                // arma src (ajusta base si tu imagen vive en otro directorio)
                // si ya viene con http, úsala; si no, concatena tu ruta pública
                const imgSrc = (img.startsWith('http')) ?
                    img :
                    (`../${img}`); // 👈 AJUSTA: si tus imágenes están en /api/upload o /assets, cambia aquí

                html += `
        <div class="col-12 col-md-6 col-lg-6">
          <label class="w-100">
            <input type="radio" name="planRadio" class="d-none" value="${id}">
            <div class="card h-100 plan-card" data-id="${id}" style="cursor:pointer;">
              <img src="../api/upload/images/app/${imgSrc}" class="card-img-top" alt="${nombre}"
                   style="height:140px; object-fit:cover;"
                   onerror="this.style.display='none'">
              <div class="card-body">
                <div class="d-flex align-items-start justify-content-between">
                  <h6 class="card-title mb-1">${nombre}</h6>
                  <span class="badge bg-light text-dark border">Seleccionar</span>
                </div>
                <div class="small text-muted">${tiempo ? ('Tiempo: ' + tiempo) : ''}</div>
                <p class="card-text mt-2 mb-0" style="font-size: 0.9rem;">
                  ${caracteristicas}
                </p>
              </div>
            </div>
          </label>
        </div>
      `;
            });

            $('#planesContainer').html(html);

            // click UX: marcar radio + resaltar tarjeta + set hidden
            $('#planesContainer').off('click', '.plan-card').on('click', '.plan-card', function() {
                const id = $(this).data('id');

                // marcar radio
                $(this).closest('label').find('input[type="radio"]').prop('checked', true);

                // set hidden
                $('#id_plan_selected').val(id);

                // estilos (activo)
                $('#planesContainer .plan-card').removeClass('border-primary shadow');
                $(this).addClass('border-primary shadow');

                // cambiar badge “Seleccionar” => “Seleccionado”
                $('#planesContainer .plan-card .badge').removeClass('bg-success text-white').addClass('bg-light text-dark border').text('Seleccionar');
                $(this).find('.badge').removeClass('bg-light text-dark border').addClass('bg-success text-white').text('Seleccionado');
            });

            if (selectedId) {
                const $card = $('#planesContainer .plan-card[data-id="' + selectedId + '"]');
                if ($card.length) {
                    $card.trigger('click');
                }
            }

        });
    }
</script>
