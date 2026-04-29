let vehiculosCache = {};
let clientesCatalogo = [];
let companiasCatalogo = [];
let marcasCatalogo = [];
let modelosCatalogo = [];
let blindajesCatalogo = [];

$(document).ready(function () {
    cargarCatalogosVehiculos().then(function () {
        cargarVehiculosCrud();
    });
});

function vehiculoEscape(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function firstObject(value) {
    if (!value) {
        return {};
    }
    if (Array.isArray(value)) {
        return value[0] || {};
    }
    if (typeof value === 'object') {
        return value;
    }
    return {};
}

function fechaSoloDia(value) {
    if (!value) {
        return '';
    }
    return String(value).slice(0, 10);
}

function cargarCatalogosVehiculos() {
    return $.when(
        $.get('../api/v1/clientes/all/'),
        $.get('../api/v1/companias/all/'),
        $.get('../api/v1/marca_vehiculo/all/'),
        $.get('../api/v1/modelo_vehiculo/all/'),
        $.get('../api/v1/blindaje/all/')
    ).done(function (clientesResp, companiasResp, marcasResp, modelosResp, blindajesResp) {
        const clientesData = (typeof clientesResp[0] === 'string') ? JSON.parse(clientesResp[0]) : clientesResp[0];
        const companiasData = (typeof companiasResp[0] === 'string') ? JSON.parse(companiasResp[0]) : companiasResp[0];
        const marcasData = (typeof marcasResp[0] === 'string') ? JSON.parse(marcasResp[0]) : marcasResp[0];
        const modelosData = (typeof modelosResp[0] === 'string') ? JSON.parse(modelosResp[0]) : modelosResp[0];
        const blindajesData = (typeof blindajesResp[0] === 'string') ? JSON.parse(blindajesResp[0]) : blindajesResp[0];

        clientesCatalogo = Array.isArray(clientesData.clientes) ? clientesData.clientes : [];
        companiasCatalogo = Array.isArray(companiasData.companias) ? companiasData.companias : [];
        marcasCatalogo = Array.isArray(marcasData.marcas) ? marcasData.marcas : [];
        modelosCatalogo = Array.isArray(modelosData.modelos) ? modelosData.modelos : [];
        blindajesCatalogo = Array.isArray(blindajesData.niveles_blindaje) ? blindajesData.niveles_blindaje : [];
    }).fail(function () {
        Swal.fire('ARMORCAR', 'No se pudieron cargar los catalogos de vehiculos.', 'error');
    });
}

function cargarVehiculosCrud() {
    $.get('../api/v1/vehiculos/all/', function (returned) {
        const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;

        if ($.fn.DataTable.isDataTable('#table')) {
            $('#table').DataTable().destroy();
        }

        vehiculosCache = {};
        $('#vehiculos1').empty();

        if (!response || response.error || !Array.isArray(response.vehiculos) || !response.vehiculos.length) {
            $('#vehiculos1').html(`
                <tr>
                    <td colspan="11" class="text-center">No hay vehiculos para mostrar</td>
                </tr>
            `);
            return;
        }

        response.vehiculos.forEach(function (vehiculo) {
            vehiculosCache[String(vehiculo.id_vehiculo)] = vehiculo;

            const cliente = firstObject(vehiculo.cliente);
            const compania = firstObject(vehiculo.compania);
            const marca = firstObject(vehiculo.marca);
            const modelo = firstObject(vehiculo.modelo);
            const blindaje = firstObject(vehiculo.nivel_blindaje);

            $('#vehiculos1').append(`
                <tr>
                    <td>
                        <a href="crear_vehiculo.php?id=${vehiculo.id_vehiculo}" class="action-icon me-2" title="Editar vehiculo">
                            <i class="ri-edit-2-fill text-primary fs-5"></i>
                        </a>
                        <a href="javascript:void(0)" class="action-icon" onclick="deleteVehiculoCrud(${vehiculo.id_vehiculo})" title="Eliminar vehiculo">
                            <i class="ri-delete-bin-fill text-danger fs-5"></i>
                        </a>
                    </td>
                    <td>${vehiculoEscape(vehiculo.codigo_armorcar)}</td>
                    <td>${vehiculoEscape(vehiculo.placa)}</td>
                    <td>${vehiculoEscape(cliente.nombre)}</td>
                    <td>${vehiculoEscape(compania.nombre)}</td>
                    <td>${vehiculoEscape(marca.descripcion)}</td>
                    <td>${vehiculoEscape(modelo.descripcion)}</td>
                    <td>${vehiculoEscape(vehiculo.color)}</td>
                    <td>${vehiculoEscape(vehiculo.anio)}</td>
                    <td>${vehiculoEscape(blindaje.descripcion)}</td>
                    <td>${vehiculoEscape(fechaSoloDia(vehiculo.fecha_entrega))}</td>
                </tr>
            `);
        });

        $('#table').DataTable({
            order: [[10, 'desc']],
            ordering: true,
            scrollX: true,
            pageLength: 20
        });
    }, 'json').fail(function () {
        $('#vehiculos1').html(`
            <tr>
                <td colspan="11" class="text-center text-danger">Error al conectar con el servidor</td>
            </tr>
        `);
    });
}

function deleteVehiculoCrud(idVehiculo) {
    swalConfirm('Deseas eliminar este vehiculo?', 'ARMORCAR').then(function (result) {
        if (!result.isConfirmed) {
            return;
        }

        $.post('../api/v1/vehiculo/delete/', { id: idVehiculo }, function (returned) {
            const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;
            if (!response.error) {
                Swal.fire('ARMORCAR', response.msg || 'Vehiculo eliminado.', 'success');
                cargarVehiculosCrud();
            } else {
                Swal.fire('ARMORCAR', response.msg || 'No se pudo eliminar el vehiculo.', 'error');
            }
        }, 'json').fail(function () {
            Swal.fire('ARMORCAR', 'Error al conectar con el servidor.', 'error');
        });
    });
}
