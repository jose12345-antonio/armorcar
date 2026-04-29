let companiasCache = {};

$(document).ready(function () {
    cargarCompanias();
});

function companiaEscape(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function cargarCompanias() {
    $.get('../api/v1/companias/all/', function (returned) {
        const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;

        if ($.fn.DataTable.isDataTable('#tableCompanias')) {
            $('#tableCompanias').DataTable().destroy();
        }

        companiasCache = {};
        $('#tbodyCompanias').empty();

        if (!response || response.error || !Array.isArray(response.companias) || !response.companias.length) {
            $('#tbodyCompanias').html(`
                <tr>
                    <td colspan="3" class="text-center">No hay companias para mostrar</td>
                </tr>
            `);
            return;
        }

        response.companias.forEach(function (compania) {
            companiasCache[String(compania.id_compania)] = compania;

            $('#tbodyCompanias').append(`
                <tr>
                    <td>
                        <a href="crear_compania.php?id=${compania.id_compania}" class="action-icon me-2" title="Editar compania">
                            <i class="ri-edit-2-fill text-primary fs-5"></i>
                        </a>
                        <a href="javascript:void(0)" class="action-icon" onclick="deleteCompania(${compania.id_compania})" title="Eliminar compania">
                            <i class="ri-delete-bin-fill text-danger fs-5"></i>
                        </a>
                    </td>
                    <td>${companiaEscape(compania.nombre)}</td>
                    <td>${companiaEscape(compania.ruc)}</td>
                </tr>
            `);
        });

        $('#tableCompanias').DataTable({
            order: [[1, 'asc']],
            ordering: true,
            scrollX: true,
            pageLength: 20
        });
    }, 'json').fail(function () {
        $('#tbodyCompanias').html(`
            <tr>
                <td colspan="3" class="text-center text-danger">Error al conectar con el servidor</td>
            </tr>
        `);
    });
}

function deleteCompania(idCompania) {
    swalConfirm('Deseas eliminar esta compania?', 'ARMORCAR').then(function (result) {
        if (!result.isConfirmed) {
            return;
        }

        $.post('../api/v1/compania/delete/', { id: idCompania }, function (returned) {
            const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;
            if (!response.error) {
                Swal.fire('ARMORCAR', response.msg || 'Compania eliminada.', 'success');
                cargarCompanias();
            } else {
                Swal.fire('ARMORCAR', response.msg || 'No se pudo eliminar la compania.', 'error');
            }
        }, 'json').fail(function () {
            Swal.fire('ARMORCAR', 'Error al conectar con el servidor.', 'error');
        });
    });
}
