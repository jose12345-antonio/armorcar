let vehiculoClientesCatalogo = [];
let vehiculoCompaniasCatalogo = [];
let vehiculoMarcasCatalogo = [];
let vehiculoModelosCatalogo = [];
let vehiculoBlindajesCatalogo = [];

$(document).ready(function () {
    cargarCatalogosCrearVehiculo().then(function () {
        const id = $('#vehiculo_id').val().trim();
        if (id) {
            cargarVehiculo(id);
        }
    });
});

function vehiculoFormEscape(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function firstVehiculoObject(value) {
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

function fechaVehiculoSoloDia(value) {
    if (!value) {
        return '';
    }
    return String(value).slice(0, 10);
}

function buildOptions(items, valueKey, labelBuilder, selectedValue) {
    let html = '<option value="">Seleccione</option>';
    items.forEach(function (item) {
        const value = String(item[valueKey] ?? '');
        const selected = String(selectedValue ?? '') === value ? 'selected' : '';
        html += '<option value="' + vehiculoFormEscape(value) + '" ' + selected + '>' + vehiculoFormEscape(labelBuilder(item)) + '</option>';
    });
    return html;
}

function cargarCatalogosCrearVehiculo() {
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

        vehiculoClientesCatalogo = Array.isArray(clientesData.clientes) ? clientesData.clientes : [];
        vehiculoCompaniasCatalogo = Array.isArray(companiasData.companias) ? companiasData.companias : [];
        vehiculoMarcasCatalogo = Array.isArray(marcasData.marcas) ? marcasData.marcas : [];
        vehiculoModelosCatalogo = Array.isArray(modelosData.modelos) ? modelosData.modelos : [];
        vehiculoBlindajesCatalogo = Array.isArray(blindajesData.niveles_blindaje) ? blindajesData.niveles_blindaje : [];

        $('#vehiculo_cliente').html(buildOptions(vehiculoClientesCatalogo, 'id_cliente', function (item) {
            return item.nombre || '';
        }, ''));
        $('#vehiculo_compania').html(buildOptions(vehiculoCompaniasCatalogo, 'id_compania', function (item) {
            return item.nombre || '';
        }, ''));
        $('#vehiculo_marca').html(buildOptions(vehiculoMarcasCatalogo, 'id', function (item) {
            return item.descripcion || '';
        }, ''));
        $('#vehiculo_blindaje').html(buildOptions(vehiculoBlindajesCatalogo, 'id_blindaje', function (item) {
            return item.descripcion || item.tipo_blindaje || '';
        }, ''));
        renderModelosForm('', '');

        $('#vehiculo_marca').off('change').on('change', function () {
            renderModelosForm($(this).val(), '');
        });
    }).fail(function () {
        Swal.fire('ARMORCAR', 'No se pudieron cargar los catalogos del vehiculo.', 'error');
    });
}

function renderModelosForm(selectedMarcaId, selectedModeloId) {
    const modelosFiltrados = vehiculoModelosCatalogo.filter(function (modelo) {
        const marca = firstVehiculoObject(modelo.marca);
        return String(marca.id ?? '') === String(selectedMarcaId ?? '');
    });

    $('#vehiculo_modelo').html(buildOptions(modelosFiltrados, 'id', function (item) {
        return item.descripcion || '';
    }, selectedModeloId));
}

function cargarVehiculo(id) {
    $.get('../api/v1/vehiculo/' + encodeURIComponent(id), function (returned) {
        const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;
        if (response.error || !response.vehiculo) {
            Swal.fire('ARMORCAR', response.msg || 'No se pudo cargar el vehiculo.', 'error');
            return;
        }

        const vehiculo = response.vehiculo;
        const cliente = firstVehiculoObject(vehiculo.cliente);
        const compania = firstVehiculoObject(vehiculo.compania);
        const marca = firstVehiculoObject(vehiculo.marca);
        const modelo = firstVehiculoObject(vehiculo.modelo);
        const blindaje = firstVehiculoObject(vehiculo.nivel_blindaje);

        $('#vehiculo_foto').val(vehiculo.foto || '');
        $('#vehiculo_cliente').val(String(cliente.id_cliente || ''));
        $('#vehiculo_compania').val(String(compania.id_compania || ''));
        $('#vehiculo_codigo').val(vehiculo.codigo_armorcar || '');
        $('#vehiculo_placa').val(vehiculo.placa || '');
        $('#vehiculo_fecha_entrega').val(fechaVehiculoSoloDia(vehiculo.fecha_entrega));
        $('#vehiculo_marca').val(String(marca.id || ''));
        renderModelosForm(String(marca.id || ''), String(modelo.id || ''));
        $('#vehiculo_garantia').val(vehiculo.garantia || '3');
        $('#vehiculo_anio').val(vehiculo.anio || '');
        $('#vehiculo_color').val(vehiculo.color || '');
        $('#vehiculo_tonalidad').val(vehiculo.tonalidad || '');
        $('#vehiculo_chasis').val(vehiculo.chasis || '');
        $('#vehiculo_blindaje').val(String(blindaje.id || ''));
    }, 'json').fail(function () {
        Swal.fire('ARMORCAR', 'Error al conectar con el servidor.', 'error');
    });
}

function saveVehiculoForm() {
    const id = $('#vehiculo_id').val().trim();
    const isEdit = id !== '';
    const payload = {
        imagen_vehiculo: $('#vehiculo_foto').val().trim(),
        cliente: $('#vehiculo_cliente').val(),
        compania_vehiculo: $('#vehiculo_compania').val(),
        codigo_armorcar: $('#vehiculo_codigo').val().trim(),
        placa: $('#vehiculo_placa').val().trim(),
        fecha_entregado: $('#vehiculo_fecha_entrega').val(),
        marca_vehiculo: $('#vehiculo_marca').val(),
        modelo_vehiculo: $('#vehiculo_modelo').val(),
        garantia: $('#vehiculo_garantia').val().trim(),
        anio: $('#vehiculo_anio').val().trim(),
        color: $('#vehiculo_color').val().trim(),
        tonalidad: $('#vehiculo_tonalidad').val().trim(),
        chasis: $('#vehiculo_chasis').val().trim(),
        nivel_blindaje: $('#vehiculo_blindaje').val()
    };

    if (!payload.cliente || !payload.placa) {
        Swal.fire('ARMORCAR', 'Cliente y placa son obligatorios.', 'warning');
        return;
    }

    if (isEdit) {
        payload.id_vehiculo = id;
    }

    $.post(isEdit ? '../api/v1/vehiculos1/edit/' : '../api/v1/vehiculos1/create/', payload, function (returned) {
        const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;
        if (!response.error) {
            Swal.fire('ARMORCAR', response.msg || 'Vehiculo guardado con exito.', 'success').then(function () {
                window.location.href = 'vehiculos.php';
            });
        } else {
            Swal.fire('ARMORCAR', response.msg || 'No se pudo guardar el vehiculo.', 'error');
        }
    }, 'json').fail(function () {
        Swal.fire('ARMORCAR', 'Error al conectar con el servidor.', 'error');
    });
}
