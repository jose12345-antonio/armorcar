let clientesCache = {};

$(document).ready(function () {
    cargarClientesCrud();
});

function clienteEscape(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function cargarClientesCrud() {
    $.get('../api/v1/clientes/all/', function (returned) {
        const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;

        if ($.fn.DataTable.isDataTable('#tableClientes')) {
            $('#tableClientes').DataTable().destroy();
        }

        clientesCache = {};
        $('#tbodyClientes').empty();

        if (!response || response.error || !Array.isArray(response.clientes) || !response.clientes.length) {
            $('#tbodyClientes').html(`
                <tr>
                    <td colspan="6" class="text-center">No hay clientes para mostrar</td>
                </tr>
            `);
            return;
        }

        response.clientes.forEach(function (cliente) {
            clientesCache[String(cliente.id_cliente)] = cliente;

            $('#tbodyClientes').append(`
                <tr>
                    <td>
                        <a href="crear_cliente.php?id=${cliente.id_cliente}" class="action-icon me-2" title="Editar cliente">
                            <i class="ri-edit-2-fill text-primary fs-5"></i>
                        </a>
                        <a href="javascript:void(0)" class="action-icon" onclick="deleteCliente(${cliente.id_cliente})" title="Eliminar cliente">
                            <i class="ri-delete-bin-fill text-danger fs-5"></i>
                        </a>
                    </td>
                    <td>${clienteEscape(cliente.nombre)}</td>
                    <td>${clienteEscape(cliente.correo)}</td>
                    <td>${clienteEscape(cliente.telefono)}</td>
                    <td>${clienteEscape(cliente.celular)}</td>
                    <td>${clienteEscape(cliente.direccion)}</td>
                </tr>
            `);
        });

        $('#tableClientes').DataTable({
            order: [[1, 'asc']],
            ordering: true,
            scrollX: true,
            pageLength: 20
        });
    }, 'json').fail(function () {
        $('#tbodyClientes').html(`
            <tr>
                <td colspan="6" class="text-center text-danger">Error al conectar con el servidor</td>
            </tr>
        `);
    });
}

function deleteCliente(idCliente) {
    swalConfirm('Deseas eliminar este cliente?', 'ARMORCAR').then(function (result) {
        if (!result.isConfirmed) {
            return;
        }

        $.post('../api/v1/cliente/delete/', { id: idCliente }, function (returned) {
            const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;
            if (!response.error) {
                Swal.fire('ARMORCAR', response.msg || 'Cliente eliminado.', 'success');
                cargarClientesCrud();
            } else {
                Swal.fire('ARMORCAR', response.msg || 'No se pudo eliminar el cliente.', 'error');
            }
        }, 'json').fail(function () {
            Swal.fire('ARMORCAR', 'Error al conectar con el servidor.', 'error');
        });
    });
}
