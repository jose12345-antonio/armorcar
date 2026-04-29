<?php
require 'includes/header.php';

foreach ($permisos["data"] as $key => $value) {
    if ($value["permiso"] == "Project_Management" && $value["valor"] == "false") {
        echo "<script>window.location.href = 'trackers.php'</script>";
    } else {
        break;
    }
}

$idVehiculo = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $idVehiculo > 0;
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="dashboard.php">ARMORCAR</a></li>
                        <li class="breadcrumb-item"><a href="vehiculos.php">Vehiculos</a></li>
                        <li class="breadcrumb-item active"><?php echo $isEdit ? 'Editar' : 'Crear'; ?> Vehiculo</li>
                    </ol>
                </div>
                <h4 class="page-title"><?php echo $isEdit ? 'Editar Vehiculo' : 'Crear Vehiculo'; ?></h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-10">
            <div class="card">
                <div class="card-body">
                    <input type="hidden" id="vehiculo_id" value="<?php echo $idVehiculo; ?>">
                    <input type="hidden" id="vehiculo_foto" value="">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Cliente</label>
                                <select class="form-select" id="vehiculo_cliente"></select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Compania</label>
                                <select class="form-select" id="vehiculo_compania"></select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Codigo ARMORCAR</label>
                                <input type="text" class="form-control" id="vehiculo_codigo">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Placa</label>
                                <input type="text" class="form-control" id="vehiculo_placa">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Fecha de entrega</label>
                                <input type="date" class="form-control" id="vehiculo_fecha_entrega">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Marca</label>
                                <select class="form-select" id="vehiculo_marca"></select>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label">Modelo</label>
                                <select class="form-select" id="vehiculo_modelo"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Garantia</label>
                                <input type="number" class="form-control" id="vehiculo_garantia" value="3">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Anio</label>
                                <input type="text" class="form-control" id="vehiculo_anio">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Color</label>
                                <input type="text" class="form-control" id="vehiculo_color">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Tonalidad</label>
                                <input type="text" class="form-control" id="vehiculo_tonalidad">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Chasis</label>
                                <input type="text" class="form-control" id="vehiculo_chasis">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Nivel de blindaje</label>
                                <select class="form-select" id="vehiculo_blindaje"></select>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" type="button" onclick="saveVehiculoForm()"><?php echo $isEdit ? 'Guardar cambios' : 'Crear vehiculo'; ?></button>
                        <a class="btn btn-light" href="vehiculos.php">Volver</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="js/crear_vehiculo.js?v=<?php echo time(); ?>"></script>

<?php
require 'includes/footer.php';
?>
