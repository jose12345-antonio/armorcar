<?php
require 'includes/header.php';

foreach ($permisos["data"] as $key => $value) {
    if ($value["permiso"] == "Project_Management" && $value["valor"] == "false") {
        echo "<script>window.location.href = 'trackers.php'</script>";
    } else {
        break;
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="dashboard.php">ARMORCAR</a></li>
                        <li class="breadcrumb-item active">Companias</li>
                    </ol>
                </div>
                <h4 class="page-title">Companias</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header py-2 bg-light">
                    <a class="btn btn-primary" href="crear_compania.php">
                        <i class="ri-building-line me-1"></i> Crear Compania
                    </a>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <div class="tab-pane show active" id="basic-datatable-preview">
                            <table id="tableCompanias" class="table w-100 nowrap table-striped">
                                <thead class="table-light">
                                    <tr>
                                        <th>Acciones</th>
                                        <th>Nombre</th>
                                        <th>RUC</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyCompanias"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="js/companias.js?v=<?php echo time(); ?>"></script>

<?php
require 'includes/footer.php';
?>
