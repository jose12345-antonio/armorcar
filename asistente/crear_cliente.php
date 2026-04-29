<?php
require 'includes/header.php';

foreach ($permisos["data"] as $key => $value) {
    if ($value["permiso"] == "Project_Management" && $value["valor"] == "false") {
        echo "<script>window.location.href = 'trackers.php'</script>";
    } else {
        break;
    }
}

$idCliente = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $idCliente > 0;
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="dashboard.php">ARMORCAR</a></li>
                        <li class="breadcrumb-item"><a href="clientes.php">Clientes</a></li>
                        <li class="breadcrumb-item active"><?php echo $isEdit ? 'Editar' : 'Crear'; ?> Cliente</li>
                    </ol>
                </div>
                <h4 class="page-title"><?php echo $isEdit ? 'Editar Cliente' : 'Crear Cliente'; ?></h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-body">
                    <input type="hidden" id="cliente_id" value="<?php echo $idCliente; ?>">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Nombre</label>
                                <input type="text" class="form-control" id="cliente_nombre" placeholder="Ingrese el nombre del cliente">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Correo</label>
                                <input type="email" class="form-control" id="cliente_correo" placeholder="Ingrese el correo del cliente">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Telefono</label>
                                <input type="text" class="form-control" id="cliente_telefono" placeholder="Ingrese el telefono">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Celular</label>
                                <input type="text" class="form-control" id="cliente_celular" placeholder="Ingrese el celular">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="mb-3">
                                <label class="form-label">Direccion</label>
                                <input type="text" class="form-control" id="cliente_direccion" placeholder="Ingrese la direccion">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="mb-3">
                                <label class="form-label"><?php echo $isEdit ? 'Nueva contrasena' : 'Contrasena'; ?></label>
                                <input type="password" class="form-control" id="cliente_clave" placeholder="<?php echo $isEdit ? 'Dejar vacio para conservar la actual' : 'Ingrese una contrasena'; ?>">
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" type="button" onclick="saveClienteForm()"><?php echo $isEdit ? 'Guardar cambios' : 'Crear cliente'; ?></button>
                        <a class="btn btn-light" href="clientes.php">Volver</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="js/crear_cliente.js?v=<?php echo time(); ?>"></script>

<?php
require 'includes/footer.php';
?>
