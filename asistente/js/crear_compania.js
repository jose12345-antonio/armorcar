$(document).ready(function () {
    const id = $('#compania_id').val().trim();
    if (id) {
        cargarCompania(id);
    }
});

function cargarCompania(id) {
    $.get('../api/v1/companias/' + encodeURIComponent(id), function (returned) {
        const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;
        if (!response.error && response.companias) {
            $('#compania_nombre').val(response.companias.nombre || '');
            $('#compania_ruc').val(response.companias.ruc || '');
        } else {
            Swal.fire('ARMORCAR', response.msg || 'No se pudo cargar la compania.', 'error');
        }
    }, 'json').fail(function () {
        Swal.fire('ARMORCAR', 'Error al conectar con el servidor.', 'error');
    });
}

function saveCompaniaForm() {
    const id = $('#compania_id').val().trim();
    const nombre = $('#compania_nombre').val().trim();
    const ruc = $('#compania_ruc').val().trim();
    const isEdit = id !== '';

    if (!nombre) {
        Swal.fire('ARMORCAR', 'El nombre de la compania es obligatorio.', 'warning');
        return;
    }

    const payload = {
        nombre: nombre,
        ruc: ruc
    };

    if (isEdit) {
        payload.id_compania = id;
    }

    $.post(isEdit ? '../api/v1/companias/edit/' : '../api/v1/compania/create/', payload, function (returned) {
        const response = (typeof returned === 'string') ? JSON.parse(returned) : returned;
        if (!response.error) {
            Swal.fire('ARMORCAR', response.msg || 'Compania guardada con exito.', 'success').then(function () {
                window.location.href = 'companias.php';
            });
        } else {
            Swal.fire('ARMORCAR', response.msg || 'No se pudo guardar la compania.', 'error');
        }
    }, 'json').fail(function () {
        Swal.fire('ARMORCAR', 'Error al conectar con el servidor.', 'error');
    });
}
