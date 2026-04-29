let asistentesCache = {};

$(document).ready(function () {
    cargarAsistentes();
});

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function formatFecha(fecha) {
    if (!fecha) return '—';
    const date = new Date(fecha.replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return fecha;
    return date.toLocaleString('es-EC', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function cargarAsistentes() {
    $.get('../api/v1/asistentes/all/', function (returned) {
        const r = (typeof returned === 'string') ? JSON.parse(returned) : returned;

        if ($.fn.DataTable.isDataTable('#tableAdmins')) {
            $('#tableAdmins').DataTable().destroy();
        }

        asistentesCache = {};
        $('#tbodyAdmins').empty();

        if (!r || r.error || !Array.isArray(r.asistentes) || !r.asistentes.length) {
            $('#tbodyAdmins').html(`
                <tr>
                    <td colspan="5" class="text-center">No hay asistentes para mostrar</td>
                </tr>
            `);
            return;
        }

        r.asistentes.forEach(function (asistente) {
            asistentesCache[String(asistente.id_asistente)] = asistente;

            const estadoHTML = asistente.estado === 'A'
                ? '<span class="badge bg-success">Activo</span>'
                : '<span class="badge bg-danger">Inactivo</span>';

            $('#tbodyAdmins').append(`
                <tr>
                    <td>
                        <a href="javascript:void(0)" class="action-icon me-2" onclick="openAsistenteModal(${asistente.id_asistente})" title="Editar asistente">
                            <i class="ri-edit-2-fill text-primary fs-5"></i>
                        </a>
                        <a href="javascript:void(0)" class="action-icon" onclick="deleteAsistente(${asistente.id_asistente})" title="Eliminar asistente">
                            <i class="ri-delete-bin-fill text-danger fs-5"></i>
                        </a>
                    </td>
                    <td>${escapeHtml(asistente.nombre)}</td>
                    <td>${escapeHtml(asistente.correo)}</td>
                    <td>${estadoHTML}</td>
                    <td>${escapeHtml(formatFecha(asistente.fecha_creacion))}</td>
                </tr>
            `);
        });

        $('#tableAdmins').DataTable({
            order: [[4, 'desc']],
            ordering: true,
            scrollX: true,
            pageLength: 20
        });
    }, 'json').fail(function () {
        $('#tbodyAdmins').html(`
            <tr>
                <td colspan="5" class="text-center text-danger">Error al conectar con el servidor</td>
            </tr>
        `);
    });
}

function openAsistenteModal(idAsistente = null) {
    const asistente = idAsistente ? asistentesCache[String(idAsistente)] : null;
    const isEdit = !!asistente;

    $('#asistenteCrudModal').remove();

    $('#usuariosModalContainer').html(`
        <div class="modal fade" id="asistenteCrudModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">${isEdit ? 'Editar Asistente' : 'Crear Asistente'}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="asistente_id" value="${isEdit ? asistente.id_asistente : ''}">
                        <div class="mb-3">
                            <label class="form-label">Nombre completo</label>
                            <input type="text" class="form-control" id="asistente_nombre" value="${escapeHtml(isEdit ? asistente.nombre : '')}" placeholder="Ingrese el nombre del asistente">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="asistente_correo" value="${escapeHtml(isEdit ? asistente.correo : '')}" placeholder="Ingrese el correo del asistente">
                        </div>
                        <div class="mb-0">
                            <label class="form-label">${isEdit ? 'Nueva contraseña' : 'Contraseña'}</label>
                            <input type="password" class="form-control" id="asistente_clave" placeholder="${isEdit ? 'Dejar vacío para conservar la actual' : 'Ingrese una contraseña'}">
                            <small class="text-muted">${isEdit ? 'Si no deseas cambiar la contraseña, deja este campo vacío.' : 'La contraseña será utilizada por el asistente para iniciar sesión.'}</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button class="btn btn-primary" onclick="saveAsistente()">${isEdit ? 'Guardar cambios' : 'Crear asistente'}</button>
                    </div>
                </div>
            </div>
        </div>
    `);

    const modal = new bootstrap.Modal(document.getElementById('asistenteCrudModal'));
    modal.show();
}

function saveAsistente() {
    const id = $('#asistente_id').val();
    const nombre = $('#asistente_nombre').val().trim();
    const correo = $('#asistente_correo').val().trim();
    const clave = $('#asistente_clave').val();
    const isEdit = id !== '';

    if (!nombre || !correo) {
        Swal.fire('ARMORCAR', 'Nombre y correo son obligatorios.', 'warning');
        return;
    }

    if (!isEdit && !clave) {
        Swal.fire('ARMORCAR', 'La contraseña es obligatoria para crear el asistente.', 'warning');
        return;
    }

    const payload = {
        nombre,
        correo,
        clave,
        imagen: ''
    };

    if (isEdit) {
        payload.id_asistente = id;
    }

    $.post(isEdit ? '../api/v1/asistente/edit/' : '../api/v1/asistentes/create/', payload, function (returned) {
        const r = (typeof returned === 'string') ? JSON.parse(returned) : returned;
        if (!r.error) {
            const modalEl = document.getElementById('asistenteCrudModal');
            const instance = bootstrap.Modal.getInstance(modalEl);
            if (instance) instance.hide();
            Swal.fire('ARMORCAR', r.msg || (isEdit ? 'Asistente actualizado.' : 'Asistente creado.'), 'success');
            cargarAsistentes();
        } else {
            Swal.fire('ARMORCAR', r.msg || 'No se pudo guardar el asistente.', 'error');
        }
    }, 'json').fail(function () {
        Swal.fire('ARMORCAR', 'Error al conectar con el servidor.', 'error');
    });
}

function deleteAsistente(id) {
    swal({
        title: 'ARMORCAR',
        text: '¿Deseas eliminar este asistente?',
        type: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#27b394',
        confirmButtonText: 'Sí',
        cancelButtonText: 'No',
        closeOnConfirm: false
    }, function () {
        $.post('../api/v1/asistente/delete/', { id: id }, function (returned) {
            const r = (typeof returned === 'string') ? JSON.parse(returned) : returned;
            if (!r.error) {
                SweetAlert('success', r.msg || 'Asistente eliminado.');
                cargarAsistentes();
            } else {
                SweetAlert('error', r.msg || 'No se pudo eliminar el asistente.');
            }
        }, 'json').fail(function () {
            SweetAlert('error', 'Error al conectar con el servidor.');
        });
    });
}
