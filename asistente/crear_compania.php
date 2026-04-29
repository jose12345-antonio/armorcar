<?php
require 'includes/header.php';

foreach ($permisos["data"] as $key => $value) {
    if ($value["permiso"] == "Project_Management" && $value["valor"] == "false") {
        echo "<script>window.location.href = 'trackers.php'</script>";
    } else {
        break;
    }
}

$idCompania = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $idCompania > 0;
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="dashboard.php">ARMORCAR</a></li>
                        <li class="breadcrumb-item"><a href="companias.php">Companias</a></li>
                        <li class="breadcrumb-item active"><?php echo $isEdit ? 'Editar' : 'Crear'; ?> Compania</li>
                    </ol>
                </div>
                <h4 class="page-title"><?php echo $isEdit ? 'Editar Compania' : 'Crear Compania'; ?></h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <input type="hidden" id="compania_id" value="<?php echo $idCompania; ?>">
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="compania_nombre" placeholder="Ingrese el nombre de la compania">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">RUC</label>
                        <input type="text" class="form-control" id="compania_ruc" placeholder="Ingrese el RUC">
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" type="button" onclick="saveCompaniaForm()"><?php echo $isEdit ? 'Guardar cambios' : 'Crear compania'; ?></button>
                        <a class="btn btn-light" href="companias.php">Volver</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="js/crear_compania.js?v=<?php echo time(); ?>"></script>

<?php
require 'includes/footer.php';
?>
