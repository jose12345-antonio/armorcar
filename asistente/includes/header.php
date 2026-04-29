<?php
header('Expires: Sun, 01 Jan 2014 00:00:00 GMT');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Cache-Control: post-check=0, pre-check=0', FALSE);
header('Pragma: no-cache');
ini_set("display_errors", 0);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
//header('Cache-Control: no cache'); //no cache
session_cache_limiter('private_no_expire'); // works
date_default_timezone_set('America/Guayaquil');

function armorcar_header_text($value)
{
    if (!is_string($value) || $value === '') {
        return $value;
    }

    if (strpos($value, 'Ã') === false && strpos($value, 'Â') === false && strpos($value, 'â') === false) {
        return $value;
    }

    $decoded = @utf8_decode($value);
    if (!is_string($decoded) || $decoded === '') {
        return $value;
    }

    $reencoded = @utf8_encode($decoded);
    return $reencoded !== '' ? $reencoded : $value;
}

?>
<!DOCTYPE html>
<html lang="en" data-layout-mode="detached" data-topbar-color="dark" data-menu-color="light" data-sidenav-user="true">

<head>
    <meta charset="utf-8" />
    <title>CRM - ASISTENTE | ARMORCAR</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="Panel operativo para asistentes de ARMORCAR." name="description" />
    <meta content="Coderthemes" name="author" />

    <!-- App favicon -->
    <!-- <link rel="shortcut icon" href="../theme/assets/images/favicon.png"> -->
    <link rel="shortcut icon">

    <!-- Theme Config Js -->
    <script src="theme/assets/js/hyper-config.js"></script>

    <!-- App css -->
    <link href="theme/assets/css/app-modern.min.css?verf=sad" rel="stylesheet" type="text/css" id="app-style" />

    <!-- Icons css -->
    <link href="theme/assets/css/icons.min.css?<?= time() ?>" rel="stylesheet" type="text/css" />

    <!-- Alerts -->
    <!-- <script src="theme/js/plugins/sweetalert/sweetalert.min.js"></script>
     <script src="js/alerts.js"></script> -->
    <!--<link href="theme/css/plugins/sweetalert/sweetalert.css" rel="stylesheet"> -->


    <!-- Datatables css -->
    <link href="theme/assets/vendor/datatables.net-bs5/css/dataTables.bootstrap5.min.css" rel="stylesheet" type="text/css" />
    <link href="theme/assets/vendor/datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css" rel="stylesheet" type="text/css" />
    <link href="theme/assets/vendor/datatables.net-fixedcolumns-bs5/css/fixedColumns.bootstrap5.min.css" rel="stylesheet" type="text/css" />
    <!-- <link href="../theme/assets/vendor/datatables.net-fixedheader-bs5/css/fixedHeader.bootstrap5.min.css" rel="stylesheet" type="text/css" /> -->
    <link href="theme/assets/vendor/datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css" rel="stylesheet" type="text/css" />
    <link href="theme/assets/vendor/datatables.net-select-bs5/css/select.bootstrap5.min.css" rel="stylesheet" type="text/css" />

    <!-- <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script> -->

    <!-- Select2 css -->
    <!-- <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script> -->
    <!-- <link href="../theme/assets/vendor/select2/css/select2.min.css" rel="stylesheet" type="text/css" /> -->

    <!-- <link href="../theme/assets/vendor/select2/css/select2.min.css" rel="stylesheet" type="text/css" /> -->

    <link href="theme/assets/css/estilo.css?v0.0.3" rel="stylesheet" type="text/css" />
    <!-- include summernote css/js-->

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
    <script src="theme/assets/js/app.min.js"></script>
    <!--link href="http://cdnjs.cloudflare.com/ajax/libs/chosen/1.1.0/chosen.min.css" rel="stylesheet"/-->
    <!--script src="http://cdnjs.cloudflare.com/ajax/libs/chosen/1.1.0/chosen.jquery.min.js"></!--script-->

    <!-- CHOSEN 
        <link rel="stylesheet" href="../theme/assets/vendor/chosen-js/chosen.css">
        -->
    <!-- Hoja de estilos Toastr -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/css/toastr.min.css">
    <!-- JQuery Primero -->
    <!-- <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script> -->
    <!-- Toastr.js Después -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/js/toastr.min.js"></script>


    <!-- Fullcalendar css -->
    <link href="theme/assets/vendor/fullcalendar/main.min.css" rel="stylesheet" type="text/css" />
    <link href="theme/assets/vendor/flatpickr/flatpickr.min.css" rel="stylesheet" type="text/css" />
    <link href="theme/assets/vendor/bootstrap-datepicker/css/bootstrap-datepicker.min.css" rel="stylesheet" type="text/css" />
    <!-- Datatable Init js -->
    <script src="theme/assets/js/pages/demo.datatable-init.js"></script>

    <link href="theme/assets/vendor/select2/css/select2.min.css" rel="stylesheet" type="text/css" />



    <!-- TimePicker css -->
    <!--link href="https://cdnjs.cloudflare.com/ajax/libs/clockpicker/0.0.7/bootstrap-clockpicker.min.css" rel="stylesheet" type="text/css"-->
    <!-- <link href="https://weareoutman.github.io/clockpicker/dist/jquery-clockpicker.min.css" rel="stylesheet"/> -->


</head>

<?php
if (!isset($_SESSION["id_usuario"])) {
    echo "<script>window.location.href = 'login.php'</script>";
} else {
    $correo = trim($_SESSION["correo"]);
    $id_usuario = $_SESSION["id_usuario"];
    $nombres = armorcar_header_text($_SESSION["nombres"]);
    $apellidos = armorcar_header_text($_SESSION["apellidos"]);
    $rol_id = $_SESSION["rol_id"];
    $imagen = $_SESSION["imagen"];
    $displayName = trim($nombres . ' ' . $apellidos) !== '' ? trim($nombres . ' ' . $apellidos) : 'Asistente Armorcar';
    $defaultProfileImage = 'theme/assets/images/users/avatar-0.png';
    $profileImage = trim($imagen) !== '' ? $imagen : $defaultProfileImage;

    $permisos = $_SESSION["permisos"] ?? [
        "error" => false,
        "empresa" => ["nombre" => "ARMORCAR"],
        "data" => [
            ["permiso" => "Project_Management", "valor" => "true"]
        ]
    ];

    //var_dump($permisos);

    //echo 'Aqui permisos '.$permisos ;

    if (($permisos["error"] ?? false) == true) {
        echo "<script>window.location.href = 'login.php'</script>";
    }

    echo '<input type="hidden" id="id_principal" value="' . $id_usuario . '">';
    echo '<input type="hidden" id="rol_principal" value="' . $rol_id . '">';
}


?>


<body>
    <!-- Begin page -->
    <div class="wrapper">


        <!-- ========== Topbar Start ========== -->
        <div class="navbar-custom">
            <div class="topbar container-fluid">
                <div class="d-flex align-items-center gap-lg-2 gap-1">

                    <!-- Topbar Brand Logo -->
                    <div class="logo-topbar">
                        <!-- Logo light -->
                        <!-- <a href="home.php" class="logo-light"> -->
                        <a href="trackers.php" class="logo-light">
                            <span class="logo-lg">
                                <img src="../api/upload/LOGO-ARMORCAR_BLANCO.png" alt="logo">
                            </span>
                            <span class="logo-sm">
                                <!-- <img src="../img/LOGO-BLANCO-SM.png" alt="small logo"> -->
                                <img alt="small logo">
                            </span>
                        </a>

                        <!-- Logo Dark -->
                        <!-- <a href="home.php" class="logo-dark"> -->
                        <a href="trackers.php" class="logo-dark">
                            <span class="logo-lg">
                                <img src="../api/upload/LOGO-ARMORCAR_BLANCO.png" alt="dark logo">
                            </span>
                            <span class="logo-sm">
                                <!-- <img src="../img/logo_blue.png" alt="small logo"> -->
                                <img alt="small logo">
                            </span>
                        </a>
                    </div>

                    <!-- Sidebar Menu Toggle Button -->
                    <button class="button-toggle-menu">
                        <i class="mdi mdi-menu"></i>
                    </button>

                    <!-- Horizontal Menu Toggle Button -->
                    <button class="navbar-toggle" data-bs-toggle="collapse" data-bs-target="#topnav-menu-content">
                        <div class="lines">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </button>

                    <!-- Topbar Search Form -->
                    <div class="app-search dropdown d-none d-lg-block">


                        <div class="dropdown-menu dropdown-menu-animated dropdown-lg" id="search-dropdown">
                            <!-- item-->
                            <div class="dropdown-header noti-title">
                                <h5 class="text-overflow mb-2">Found <span class="text-danger">17</span> results</h5>
                            </div>

                            <!-- item-->
                            <a href="javascript:void(0);" class="dropdown-item notify-item">
                                <i class="uil-notes font-16 me-1"></i>
                                <span>Analytics Report</span>
                            </a>

                            <!-- item-->
                            <a href="javascript:void(0);" class="dropdown-item notify-item">
                                <i class="uil-life-ring font-16 me-1"></i>
                                <span>How can I help you?</span>
                            </a>

                            <!-- item-->
                            <a href="javascript:void(0);" class="dropdown-item notify-item">
                                <i class="uil-cog font-16 me-1"></i>
                                <span>User profile settings</span>
                            </a>

                            <!-- item-->
                            <div class="dropdown-header noti-title">
                                <h6 class="text-overflow mb-2 text-uppercase">Users</h6>
                            </div>

                            <div class="notification-list">
                                <!-- item-->
                                <a href="javascript:void(0);" class="dropdown-item notify-item">
                                    <div class="d-flex">
                                        <img class="d-flex me-2 rounded-circle" src="../theme/assets/images/users/avatar-2.jpg" alt="Generic placeholder image" height="32">
                                        <div class="w-100">
                                            <h5 class="m-0 font-14">Erwin Brown</h5>
                                            <span class="font-12 mb-0">UI Designer</span>
                                        </div>
                                    </div>
                                </a>

                                <!-- item-->
                                <a href="javascript:void(0);" class="dropdown-item notify-item">
                                    <div class="d-flex">
                                        <img class="d-flex me-2 rounded-circle" src="../theme/assets/images/users/avatar-5.jpg" alt="Generic placeholder image" height="32">
                                        <div class="w-100">
                                            <h5 class="m-0 font-14">Jacob Deo</h5>
                                            <span class="font-12 mb-0">Developer</span>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <ul class="topbar-menu d-flex align-items-center gap-3">

                    <li class="d-none d-sm-inline-block">
                        <a class="nav-link" data-bs-toggle="offcanvas" href="#theme-settings-offcanvas">
                            <i class="ri-settings-3-line font-22"></i>
                        </a>
                    </li>

                    <li class="d-none d-sm-inline-block">
                        <div class="nav-link" id="light-dark-mode" data-bs-toggle="tooltip" data-bs-placement="left" title="Theme Mode">
                            <i class="ri-moon-line font-22"></i>
                        </div>
                    </li>


                    <li class="d-none d-md-inline-block">
                        <a class="nav-link" href="" data-toggle="fullscreen">
                            <i class="ri-fullscreen-line font-22"></i>
                        </a>
                    </li>

                    <li class="dropdown">
                        <a class="nav-link dropdown-toggle arrow-none nav-user px-2" data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
                            <span class="account-user-avatar" id="imagenUser">
                                <img src="<?php echo htmlspecialchars($profileImage, ENT_QUOTES, 'UTF-8'); ?>" onerror="this.onerror=null;this.src='<?php echo $defaultProfileImage; ?>';" alt="user-image" class="rounded-circle" style="width:36px;height:36px;object-fit:cover;">
                            </span>
                            <span class="d-lg-flex flex-column gap-1 d-none">
                                <h5 class="my-0"><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></h5>
                                <h6 class="my-0 fw-normal"><?php echo htmlspecialchars($correo, ENT_QUOTES, 'UTF-8'); ?></h6>
                            </span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end dropdown-menu-animated profile-dropdown">
                            <div class="dropdown-header noti-title">
                                <h6 class="text-overflow m-0"><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></h6>
                                <small class="text-muted"><?php echo htmlspecialchars($correo, ENT_QUOTES, 'UTF-8'); ?></small>
                            </div>
                            <a href="perfil.php" class="dropdown-item">
                                <i class="mdi mdi-cog-outline me-1"></i>
                                <span>Configuración</span>
                            </a>
                            <a href="login.php" class="dropdown-item">
                                <i class="mdi mdi-logout me-1"></i>
                                <span>Cerrar sesión</span>
                            </a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
        <!-- ========== Topbar End ========== -->

        <!-- ========== Left Sidebar Start ========== -->
        <div class="leftside-menu">

            <!-- Brand Logo Light -->
            <a href="index.html" class="logo logo-light">
                <span class="logo-lg">
                    <img src="#" alt="logo">
                </span>
                <span class="logo-sm">
                    <!-- <img src="../img/LOGO-BLANCO-SM.png" alt="small logo"> -->
                    <img alt="small logo">
                </span>
            </a>

            <!-- Brand Logo Dark -->
            <a href="index.html" class="logo logo-dark">
                <span class="logo-lg">
                    <img src="#" alt="dark logo">
                </span>
                <span class="logo-sm">
                    <!-- <img src="../img/LOGO-BLANCO-SM.png" alt="small logo"> -->
                    <img alt="small logo">
                </span>
            </a>

            <!-- Sidebar Hover Menu Toggle Button -->
            <div class="button-sm-hover" data-bs-toggle="tooltip" data-bs-placement="right" title="Show Full Sidebar">
                <i class="ri-checkbox-blank-circle-line align-middle"></i>
            </div>

            <!-- Full Sidebar Menu Close Button -->
            <div class="button-close-fullsidebar">
                <i class="ri-close-fill align-middle"></i>
            </div>

            <!-- Sidebar -left -->
            <div class="h-100" id="leftside-menu-container" data-simplebar>
                <!-- Leftbar User -->

                <div class="leftbar-user"></div>
                <!--- Sidemenu -->
                <ul class="side-nav">
                    <li class="side-nav-item">
                        <a href="dashboard.php" class="side-nav-link">
                            <i class="uil-briefcase"></i>
                            <span> Dashboard </span>
                        </a>
                    </li>
                    <li class="side-nav-title">Navegación</li>



                    <li class="side-nav-item d-none">
                        <a href="home2.php" class="side-nav-link">
                            <i class="uil-briefcase"></i>
                            <span> Dashboard </span>
                        </a>
                    </li>

                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#guias" aria-expanded="false" aria-controls="guias" class="side-nav-link">
                            <i class="ri-guide-line"></i>
                            <span> Citas </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="guias">
                            <ul class="side-nav-second-level">
                                <li>
                                    <a href="citas.php"><i class="ri-eye-fill"></i> <span>Ver Citas</span></a>
                                </li>

                            </ul>
                        </div>
                    </li>

                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#proyectos" aria-expanded="false" aria-controls="guias" class="side-nav-link">
                            <i class="ri-guide-line"></i>
                            <span> Proyectos </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="proyectos">
                            <ul class="side-nav-second-level">
                                <li>
                                    <a href="proyectos2.php"><i class="ri-eye-fill"></i> <span>Ver Proyectos</span></a>
                                </li>
                                <li>
                                    <a href="proyectos_kanban.php"><i class="ri-eye-fill"></i> <span>Seguimiento</span></a>
                                </li>

                            </ul>
                        </div>
                    </li>
                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#clientes" aria-expanded="false" aria-controls="clientes" class="side-nav-link">
                            <i class="ri-user-line"></i>
                            <span> Usuarios </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="clientes">
                            <ul class="side-nav-second-level">
                                <!--li class="d-none">
                                    <a href="crear_cliente.php"><i class="ri-folder-add-fill"></i> <span>Crear cliente</span></a>
                                </li-->
                                <li>
                                    <a href="usuarios.php"><i class="ri-eye-fill"></i> <span>Ver usuarios</span></a>
                                </li>

                            </ul>
                        </div>
                    </li>

                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#menuCompanias" aria-expanded="false" aria-controls="menuCompanias" class="side-nav-link">
                            <i class="ri-building-line"></i>
                            <span> Compañías </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="menuCompanias">
                            <ul class="side-nav-second-level">
                                <li>
                                    <a href="crear_compania.php"><i class="ri-add-circle-line"></i> <span>Crear Compañía</span></a>
                                </li>
                                <li>
                                    <a href="companias.php"><i class="ri-eye-fill"></i> <span>Ver Compañías</span></a>
                                </li>
                            </ul>
                        </div>
                    </li>

                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#menuClientesCrud" aria-expanded="false" aria-controls="menuClientesCrud" class="side-nav-link">
                            <i class="ri-user-3-line"></i>
                            <span> Clientes </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="menuClientesCrud">
                            <ul class="side-nav-second-level">
                                <li>
                                    <a href="crear_cliente.php"><i class="ri-add-circle-line"></i> <span>Crear Cliente</span></a>
                                </li>
                                <li>
                                    <a href="clientes.php"><i class="ri-eye-fill"></i> <span>Ver Clientes</span></a>
                                </li>
                            </ul>
                        </div>
                    </li>

                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#menuVehiculos" aria-expanded="false" aria-controls="menuVehiculos" class="side-nav-link">
                            <i class="ri-truck-line"></i>
                            <span> Vehículos </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="menuVehiculos">
                            <ul class="side-nav-second-level">
                                <li>
                                    <a href="crear_vehiculo.php"><i class="ri-add-circle-line"></i> <span>Crear Vehículo</span></a>
                                </li>
                                <li>
                                    <a href="vehiculos.php"><i class="ri-eye-fill"></i> <span>Ver Vehículos</span></a>
                                </li>
                            </ul>
                        </div>
                    </li>


                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#sidebarMaps" aria-expanded="false" aria-controls="sidebarMaps" class="side-nav-link">
                            <i class="uil-clipboard-alt"></i>
                            <span> Formularios</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="sidebarMaps">
                            <ul class="side-nav-second-level">
                                <li>
                                    <a href="crear_formulario.php">Crear Formulario</a>
                                </li>
                                <li>
                                    <a href="formularios.php">Formularios</a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#plantilla" aria-expanded="false" aria-controls="plantilla" class="side-nav-link">
                            <i class="ri-window-line"></i>
                            <span> Plantilla </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="plantilla">
                            <ul class="side-nav-second-level">
                                <li>
                                    <a href="crear_plantilla.php"><i class="ri-folder-add-fill"></i> <span>Crear plantilla</span></a>
                                </li>
                                <li>
                                    <a href="ver_plantillas.php"><i class="ri-eye-fill"></i> <span>Ver Plantillas</span></a>
                                </li>

                            </ul>
                        </div>
                    </li>
                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#emails" aria-expanded="false" aria-controls="emails" class="side-nav-link">
                            <i class="mdi mdi-email-outline"></i>
                            <span> E-mails</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="emails">
                            <ul class="side-nav-second-level">
                                <li>
                                    <a href="crear_email.php"><i class="ri-folder-add-fill"></i> <span>Crear E-mail</span></a>
                                </li>
                                <li>
                                    <a href="email.php"><i class="mdi mdi-email-outline"></i> <span>Ver E-mails</span></a>
                                </li>
                                <li>
                                    <a href="default_email.php"><i class="mdi mdi-email-outline"></i> <span>Defaults</span></a>
                                </li>
                                <li>
                                    <a href="headerFooter.php"><i class="mdi mdi-email-outline"></i> <span>Configurar E-mail</span></a>
                                </li>

                            </ul>
                        </div>
                    </li>
                </ul>
                <!--- End Sidemenu -->

                <div class="clearfix"></div>
            </div>
        </div>
        <!-- ========== Left Sidebar End ========== -->


        <!-- ============================================================== -->
        <!-- Start Page Content here -->
        <!-- ============================================================== -->

        <div class="content-page">
            <div class="content">
                <!-- Start Content-->
