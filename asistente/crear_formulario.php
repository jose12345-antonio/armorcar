<?php
require 'includes/header.php';

$id_formulario = isset($_GET["id_formulario"]) ? (int)$_GET["id_formulario"] : 0;

echo '<input type="hidden" class="form-control" id="id_formulario" value="' . $id_formulario . '">';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="">ARMORCAR</a></li>
                        <li class="breadcrumb-item active">CREAR FORMULARIO</li>
                    </ol>
                </div>
                <h4 class="page-title">Crear formularios</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <!-- ENCABEZADO CARD -->
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Crear formulario</h5>
                </div>

                <!-- CUERPO DEL FORMULARIO -->
                <div class="card-body">
                    <form id="createForm" method="post" action="guardar_formulario.php" enctype="multipart/form-data">

                        <!-- TÍTULO FORM / NÚMERO DE TAREAS -->
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label class="form-label">Formulario sin título</label>
                                <input type="text" name="title" class="form-control" placeholder="Nombre del formulario">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Número de preguntas</label>
                                <input type="number" id="numberTask" name="number_task"
                                    class="form-control" min="0" value="0">
                            </div>
                        </div>

                        <!-- DESCRIPCIÓN FORM -->
                        <div class="mb-4">
                            <label class="form-label">Descripción del formulario</label>
                            <textarea name="description" rows="3" class="form-control"
                                placeholder="Descripción del formulario"></textarea>
                        </div>

                        <hr class="mb-4">

                        <!-- CONTENEDOR DINÁMICO DE TAREAS -->
                        <div id="tasksWrapper"></div>

                        <!-- BOTONES AGREGAR / GUARDAR -->
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" id="btnAddTask" class="btn btn-outline-secondary">
                                <i class="mdi mdi-playlist-plus me-1"></i> Agregar
                            </button>

                            <button type="submit" class="btn btn-primary">
                                <i class="mdi mdi-content-save-outline me-1"></i> Guardar
                            </button>
                        </div>
                    </form>
                </div><!-- end card-body -->
            </div><!-- end card -->
        </div><!-- end col -->
    </div><!-- end row -->
</div>

<?php
require 'includes/footer.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tasksWrapper = document.getElementById('tasksWrapper');
        const btnAddTask = document.getElementById('btnAddTask');
        const numberTaskInp = document.getElementById('numberTask');

        // ========== CREACIÓN DINÁMICA DE TAREAS ==========
        function createTaskItem(index) {
            return `
            <div class="task-item pt-3 mt-3 border-top">
                <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="mb-0 task-title">Pregunta ${index + 1}</h5>
                <button type="button" class="btn btn-outline-danger btn-sm btn-remove-task" title="Eliminar">
                    <i class="mdi mdi-delete"></i>
                </button>
                </div>

                <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Título de la pregunta</label>
                    <input type="text" class="form-control"
                    name="tasks[${index}][name]" placeholder="Escriba la pregunta">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tipo de pregunta</label>
                    <select class="form-select js-tipo-pregunta" name="tasks[${index}][type]">
                    <option value="abierta" selected>Abierta</option>
                    <option value="cerrada">Cerrada</option>
                    <option value="archivo">Archivos/Fotos</option>
                    </select>
                    <small class="text-muted d-block mt-1">
                    Abierta: respuesta libre. Cerrada: selecciona una opción.
                    </small>
                </div>
                </div>

                <div class="mb-3">
                <label class="form-label">Descripción (opcional)</label>
                <textarea class="form-control" rows="2"
                    name="tasks[${index}][description]"
                    placeholder="Descripción / instrucciones"></textarea>
                </div>

                <!-- BLOQUE ABIERTA -->
                <div class="alert alert-info py-2 mb-3 block-abierta">
                <i class="mdi mdi-text-long me-1"></i>
                Esta pregunta será de <b>respuesta abierta</b>.
                </div>

                <!-- BLOQUE ARCHIVO -->
                <div class="alert alert-info py-2 mb-3 block-archivo d-none">
                <i class="mdi mdi-text-long me-1"></i>
                Esta pregunta será de <b>respuesta con archivos y/o fotos</b>.
                </div>

                <!-- BLOQUE CERRADA -->
                <div class="block-cerrada d-none">
                <label class="form-label">Opciones (mínimo 2)</label>

                <div class="options-wrapper"></div>

                <button type="button" class="btn btn-outline-secondary btn-sm mt-2 btn-add-option">
                    <i class="mdi mdi-plus me-1"></i>Agregar opción
                </button>
                </div>
            </div>`;
        }

        function createOptionRow(taskIndex, optIndex, value = '') {
            return `
    <div class="input-group mb-2 option-row">
      <span class="input-group-text">${optIndex + 1}</span>
      <input type="text" class="form-control"
        name="tasks[${taskIndex}][options][${optIndex}]"
        placeholder="Opción" value="${value}">
      <button class="btn btn-outline-danger btn-remove-option" type="button" title="Quitar">
        <i class="mdi mdi-close"></i>
      </button>
    </div>
  `;
        }

        function ensureTwoOptions(taskItem, taskIndex) {
            const wrap = taskItem.querySelector('.options-wrapper');
            const rows = wrap.querySelectorAll('.option-row').length;
            if (rows === 0) {
                wrap.insertAdjacentHTML('beforeend', createOptionRow(taskIndex, 0));
                wrap.insertAdjacentHTML('beforeend', createOptionRow(taskIndex, 1));
            } else if (rows === 1) {
                wrap.insertAdjacentHTML('beforeend', createOptionRow(taskIndex, 1));
            }
        }

        function toggleTipo(taskItem, tipo, taskIndex) {
            const abierta = taskItem.querySelector('.block-abierta');
            const cerrada = taskItem.querySelector('.block-cerrada');
            const archivo = taskItem.querySelector('.block-archivo');

            // ✅ Primero ocultamos TODO
            [abierta, cerrada, archivo].forEach(el => el?.classList.add('d-none'));

            // ✅ Luego mostramos SOLO el seleccionado
            if (tipo === 'cerrada') {
                cerrada?.classList.remove('d-none');
                ensureTwoOptions(taskItem, taskIndex);
            } else if (tipo === 'archivo') {
                archivo?.classList.remove('d-none');
                ensureTwoOptions(taskItem, taskIndex);
            } else {
                // abierta (default)
                abierta?.classList.remove('d-none');
            }

            // (Opcional) guardar el tipo en un input hidden si lo tienes
            const inputTipo = taskItem.querySelector('input[name="tipo[]"], .input-tipo');
            if (inputTipo) inputTipo.value = tipo;
        }


        function reindexOptions(taskItem, taskIndex) {
            const wrap = taskItem.querySelector('.options-wrapper');
            const rows = wrap.querySelectorAll('.option-row');
            rows.forEach((row, i) => {
                const span = row.querySelector('.input-group-text');
                const input = row.querySelector('input');
                if (span) span.textContent = (i + 1);
                if (input) input.name = `tasks[${taskIndex}][options][${i}]`;
            });
        }



        function reindexTasks() {
            const items = tasksWrapper.querySelectorAll('.task-item');

            items.forEach((item, i) => {
                const title = item.querySelector('.task-title');
                if (title) title.textContent = 'Pregunta ' + (i + 1);

                // reindexa tasks[i]
                item.querySelectorAll('[name]').forEach(el => {
                    el.name = el.name.replace(/tasks\[\d+]/, 'tasks[' + i + ']');
                });

                // ✅ reindexa opciones internas (tasks[i][options][j])
                reindexOptions(item, i);
            });
        }


        function addTask() {
            const index = tasksWrapper.querySelectorAll('.task-item').length;
            tasksWrapper.insertAdjacentHTML('beforeend', createTaskItem(index));
        }

        function syncTasksTo(count) {
            // si borran el input queda "" => NaN
            count = parseInt(count, 10);
            if (isNaN(count) || count < 0) count = 0;

            const items = () => tasksWrapper.querySelectorAll('.task-item').length;

            // Agregar hasta llegar al count
            while (items() < count) {
                addTask();
            }

            // Quitar hasta llegar al count
            while (items() > count) {
                const last = tasksWrapper.querySelector('.task-item:last-of-type');
                if (last) last.remove();
            }

            reindexTasks();
        }


        let timerTask = null;

        numberTaskInp.addEventListener('input', function() {
            clearTimeout(timerTask);

            timerTask = setTimeout(() => {
                // si está vacío, no revientes el DOM: lo tratamos como 0
                const val = (this.value === '') ? 0 : this.value;
                syncTasksTo(val);
            }, 150);
        });


        btnAddTask.addEventListener('click', function() {
            let val = parseInt(numberTaskInp.value || '0', 10);
            if (isNaN(val)) val = 0;
            numberTaskInp.value = val + 1;
            syncTasksTo(numberTaskInp.value);
        });

        tasksWrapper.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-remove-task');
            if (!btn) return;
            const item = btn.closest('.task-item');
            if (item) {
                item.remove();
                const remaining = tasksWrapper.querySelectorAll('.task-item').length;
                numberTaskInp.value = remaining;
                reindexTasks();
            }
        });

        tasksWrapper.addEventListener('change', function(e) {
            const sel = e.target.closest('.js-tipo-pregunta');
            if (!sel) return;
            const taskItem = sel.closest('.task-item');
            const idx = [...tasksWrapper.querySelectorAll('.task-item')].indexOf(taskItem);
            toggleTipo(taskItem, sel.value, idx);
        });


        tasksWrapper.addEventListener('click', function(e) {
            const btnAddOpt = e.target.closest('.btn-add-option');
            if (btnAddOpt) {
                const taskItem = btnAddOpt.closest('.task-item');
                const idx = [...tasksWrapper.querySelectorAll('.task-item')].indexOf(taskItem);
                const wrap = taskItem.querySelector('.options-wrapper');
                const current = wrap.querySelectorAll('.option-row').length;
                wrap.insertAdjacentHTML('beforeend', createOptionRow(idx, current));
                reindexOptions(taskItem, idx);
                return;
            }

            // Quitar opción
            const btnRemoveOpt = e.target.closest('.btn-remove-option');
            if (btnRemoveOpt) {
                const taskItem = btnRemoveOpt.closest('.task-item');
                const idx = [...tasksWrapper.querySelectorAll('.task-item')].indexOf(taskItem);
                const wrap = taskItem.querySelector('.options-wrapper');
                btnRemoveOpt.closest('.option-row').remove();

                // Mantener mínimo 2 si está en cerrada
                const tipo = taskItem.querySelector('.js-tipo-pregunta')?.value || 'abierta';
                if (tipo === 'cerrada') {
                    const rows = wrap.querySelectorAll('.option-row').length;
                    if (rows < 2) {
                        const current = rows;
                        wrap.insertAdjacentHTML('beforeend', createOptionRow(idx, current));
                    }
                }
                reindexOptions(taskItem, idx);
            }
        });

        const idFormularioInput = document.getElementById('id_formulario');
        const idFormulario = idFormularioInput ? parseInt(idFormularioInput.value || '0', 10) : 0;

        function cargarFormulario(id) {
            $.post('../api/v1/armorcar/formulario/ById', {
                id_formulario: id
            }, function(res) {

                if (res.error) {
                    swalError(res.msg || 'No se pudo cargar el formulario.');
                    numberTaskInp.value = 1;
                    syncTasksTo(1);
                    return;
                }


                if (!res.formulario || !res.formulario.length) {
                    swalWarn('No se encontró información del formulario.');
                    numberTaskInp.value = 1;
                    syncTasksTo(1);
                    return;
                }


                const form = res.formulario[0];

                // Rellenar datos del formulario
                $('input[name="title"]').val(form.nombre_formulario || '');
                $('textarea[name="description"]').val(form.descripcion || '');

                const preguntas = form.preguntas || [];
                const totalPreguntas = preguntas.length > 0 ? preguntas.length : 1;

                // Preparar contenedor de tareas
                tasksWrapper.innerHTML = '';
                numberTaskInp.value = totalPreguntas;
                syncTasksTo(totalPreguntas); // crea las tareas vacías

                const items = tasksWrapper.querySelectorAll('.task-item');

                // Rellenar cada tarea con la info de preguntas_formulario
                preguntas.forEach(function(p, idx) {
                    const item = items[idx];
                    if (!item) return;

                    const inputNombre = item.querySelector('input[name^="tasks"][name$="[name]"]');
                    const textareaDesc = item.querySelector('textarea[name^="tasks"][name$="[description]"]');
                    const selectTipo = item.querySelector('select[name^="tasks"][name$="[type]"]');

                    if (inputNombre) inputNombre.value = p.nombre_pregunta || '';
                    if (textareaDesc) textareaDesc.value = p.descripcion || '';

                    const tipo = (p.tipo || 'abierta').toLowerCase();
                    if (selectTipo) selectTipo.value = tipo;

                    // ✅ IMPORTANTÍSIMO: mostrar el bloque correspondiente (abierta/cerrada)
                    toggleTipo(item, tipo, idx);

                    // ✅ Si es cerrada: pintar opciones
                    if (tipo === 'cerrada') {
                        const wrap = item.querySelector('.options-wrapper');
                        if (wrap) {
                            wrap.innerHTML = '';

                            const opts = Array.isArray(p.options) ? p.options : [];
                            if (opts.length) {
                                opts.forEach((opt, i) => {
                                    wrap.insertAdjacentHTML('beforeend', createOptionRow(idx, i, opt));
                                });
                            } else {
                                // si no vinieron opciones, aseguro mínimo 2 inputs vacíos
                                ensureTwoOptions(item, idx);
                            }

                            reindexOptions(item, idx);
                        }
                    }
                });


            }, 'json').fail(function() {
                swalError('Error de conexión al cargar el formulario.');
                numberTaskInp.value = 1;
                syncTasksTo(1);
            });

        }

        // Si HAY id_formulario -> modo EDITAR, se carga desde API
        // Si NO hay -> modo CREAR, se deja 1 tarea por defecto
        if (idFormulario > 0) {
            cargarFormulario(idFormulario);
        } else {
            numberTaskInp.value = 1;
            syncTasksTo(1);
        }

        // ========== VALIDAR, SUBIR IMÁGENES Y ENVIAR FORMULARIO ==========
        $('#createForm').on('submit', function(e) {
            e.preventDefault();

            const titulo = $('input[name="title"]').val().trim();
            const descripcion = $('textarea[name="description"]').val().trim();
            const numTareas = parseInt($('#numberTask').val() || '0', 10);

            let errores = [];
            if (!titulo) errores.push('El nombre del formulario es obligatorio.');
            if (numTareas <= 0) errores.push('Debe indicar al menos una pregunta.');

            const taskItems = document.querySelectorAll('#tasksWrapper .task-item');

            taskItems.forEach((item, idx) => {
                const nombre = item.querySelector('input[name^="tasks"][name$="[name]"]').value.trim();
                const tipo = item.querySelector('select[name^="tasks"][name$="[type]"]').value;

                if (!nombre) errores.push(`La pregunta ${idx + 1} debe tener título.`);

                if (tipo === 'cerrada') {
                    const options = [...item.querySelectorAll('.options-wrapper input')]
                        .map(i => i.value.trim())
                        .filter(v => v !== '');

                    if (options.length < 2) errores.push(`La pregunta ${idx + 1} (cerrada) debe tener mínimo 2 opciones.`);
                }
            });

            if (errores.length) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Verifica los campos',
                    html: '<ul style="text-align:left;margin:0;padding-left:18px;">' +
                        errores.map(e => `<li>${e}</li>`).join('') +
                        '</ul>',
                    confirmButtonText: 'Aceptar'
                });
                return;

            }

            // payload
            let payload = {
                id_formulario: idFormulario > 0 ? idFormulario : 0,
                title: titulo,
                description: descripcion,
                number_task: numTareas,
                tasks: []
            };

            taskItems.forEach((item, idx) => {
                const nombre = item.querySelector('input[name^="tasks"][name$="[name]"]').value.trim();
                const desc = item.querySelector('textarea[name^="tasks"][name$="[description]"]').value.trim();
                const tipo = item.querySelector('select[name^="tasks"][name$="[type]"]').value;

                let opciones = [];
                if (tipo === 'cerrada') {
                    opciones = [...item.querySelectorAll('.options-wrapper input')]
                        .map(i => i.value.trim())
                        .filter(v => v !== '');
                }

                payload.tasks.push({
                    name: nombre,
                    description: desc,
                    type: tipo, // 'abierta' | 'cerrada'
                    options: opciones // array solo si cerrada
                });
            });

            $.post('../api/v1/formularios/create/', payload, function(res) {
                if (!res.error) {
                    swalSuccessRedirect(res.msg, "formularios.php");
                } else {
                    swalError(res.msg || 'No se pudo guardar el formulario');
                }
            }, 'json').fail(function() {
                swalError('Error al enviar el formulario al servidor.');
            });
        });

    });
</script>