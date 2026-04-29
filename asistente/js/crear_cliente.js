$(document).ready(function () {
    const id = $('#cliente_id').val().trim();
    if (id) {
        cargarCliente(id);
    }
});

function cargarCliente(id) {
    $.get('../api/v1/cliente/' + encodeURIComponent(id), function (returned) {
        const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;
        if (!response.error && response.cliente) {
            const cliente = response.cliente;
            $('#cliente_nombre').val(cliente.nombre || '');
            $('#cliente_correo').val(cliente.correo || '');
            $('#cliente_telefono').val(cliente.telefono || '');
            $('#cliente_celular').val(cliente.celular === 'N/A' ? '' : (cliente.celular || ''));
            $('#cliente_direccion').val(cliente.direccion || '');
        } else {
            Swal.fire('ARMORCAR', response.msg || 'No se pudo cargar el cliente.', 'error');
        }
    }, 'json').fail(function () {
        Swal.fire('ARMORCAR', 'Error al conectar con el servidor.', 'error');
    });
}

function saveClienteForm() {
    const id = $('#cliente_id').val().trim();
    const nombre = $('#cliente_nombre').val().trim();
    const correo = $('#cliente_correo').val().trim();
    const telefono = $('#cliente_telefono').val().trim();
    const celular = $('#cliente_celular').val().trim();
    const direccion = $('#cliente_direccion').val().trim();
    const clave = $('#cliente_clave').val();
    const isEdit = id !== '';

    if (!nombre || !correo) {
        Swal.fire('ARMORCAR', 'Nombre y correo son obligatorios.', 'warning');
        return;
    }

    if (!isEdit && !clave) {
        Swal.fire('ARMORCAR', 'La contrasena es obligatoria para crear el cliente.', 'warning');
        return;
    }

    const payload = {
        nombre: nombre,
        correo: correo,
        telefono: telefono,
        celular: celular,
        direccion: direccion,
        clave: clave
    };

    if (isEdit) {
        payload.id_cliente = id;
    } else {
        payload.cedula = '';
    }

    $.post(isEdit ? '../api/v1/cliente/edit/' : '../api/v1/cliente/create/', payload, function (returned) {
        const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;
        if (!response.error) {
            Swal.fire('ARMORCAR', response.msg || 'Cliente guardado con exito.', 'success').then(function () {
                window.location.href = 'clientes.php';
            });
        } else {
            Swal.fire('ARMORCAR', response.msg || 'No se pudo guardar el cliente.', 'error');
        }
    }, 'json').fail(function () {
        Swal.fire('ARMORCAR', 'Error al conectar con el servidor.', 'error');
    });
}
