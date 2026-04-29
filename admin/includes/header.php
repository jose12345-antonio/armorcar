<?php
ini_set("display_errors", 0);
session_start();
header('Cache-Control: no cache'); //no cache
session_cache_limiter('private_no_expire'); // works
date_default_timezone_set('America/Guayaquil');
?>
<!DOCTYPE html>
<html>

<head>
    <?php
        if (!isset($_SESSION["id_admin"])) {
            echo "<script>window.location.href = 'login.php'</script>";
        } else {
            $user = $_SESSION["id_admin"];
            $user_name = $_SESSION["administrador"];
        }
    ?>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title>Armorcar | Administrador</title>

    <link href="../theme/css/bootstrap.min.css" rel="stylesheet">
    <link href="../theme/font-awesome/css/font-awesome.css" rel="stylesheet">

    <!-- Toastr style -->
    <link href="../theme/css/plugins/toastr/toastr.min.css" rel="stylesheet">

    <!-- Gritter -->
    <link href="../theme/js/plugins/gritter/jquery.gritter.css" rel="stylesheet">

    <link href="../theme/css/animate.css" rel="stylesheet">
    <link href="../theme/css/style.css" rel="stylesheet">
    <link href="../theme/css/plugins/dataTables/datatables.min.css" rel="stylesheet">
    <link href="../theme/css/plugins/sweetalert/sweetalert.css" rel="stylesheet">
    <link href="../theme/css/plugins/ladda/ladda-themeless.min.css" rel="stylesheet">
    <link href="../theme/css/plugins/select2/select2.min.css" rel="stylesheet">
    <link href="../theme/css/plugins/select2/select2-bootstrap4.min.css" rel="stylesheet">
    <link href="../theme/css/plugins/clockpicker/clockpicker.css" rel="stylesheet">
    <link href="../theme/css/plugins/datapicker/datepicker3.css" rel="stylesheet">
    <link href="../theme/css/plugins/fullcalendar/fullcalendar.css" rel="stylesheet">
    <link href="../theme/css/plugins/fullcalendar/fullcalendar.print.css" rel='stylesheet' media='print'>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.18.1/moment.min.js"></script>
    <!-- Mainly scripts -->
    <script src="../theme/js/jquery-3.1.1.min.js"></script>
    <script src="../theme/js/popper.min.js"></script>
    <script src="../theme/js/bootstrap.js"></script>
    <script src="../theme/js/plugins/metisMenu/jquery.metisMenu.js"></script>
    <script src="../theme/js/plugins/slimscroll/jquery.slimscroll.min.js"></script>
    <script src="../theme/js/plugins/sweetalert/sweetalert.min.js"></script>
    <script src="../theme/js/plugins/select2/select2.full.min.js"></script>
     <!--FullCalendar-->
	<script src="../theme/js/plugins/fullcalendar/moment.min.js"></script>
	<script src="../theme/js/plugins/fullcalendar/fullcalendar.min.js"></script>
    <!-- Flot -->
    <script src="../theme/js/plugins/flot/jquery.flot.js"></script>
    <script src="../theme/js/plugins/flot/jquery.flot.tooltip.min.js"></script>
    <script src="../theme/js/plugins/flot/jquery.flot.spline.js"></script>
    <script src="../theme/js/plugins/flot/jquery.flot.resize.js"></script>
    <script src="../theme/js/plugins/flot/jquery.flot.pie.js"></script>

    <!-- Peity -->
    <script src="../theme/js/plugins/peity/jquery.peity.min.js"></script>
    <script src="../theme/js/demo/peity-demo.js"></script>
    <script src="../theme/js/plugins/ladda/ladda.jquery.min.js"></script>
    <script src="../theme/js/plugins/ladda/spin.min.js"></script>
    <script src="../theme/js/plugins/ladda/ladda.min.js"></script>

    <!-- Custom and plugin javascript -->
    <script src="../theme/js/inspinia.js"></script>
    <script src="../theme/js/plugins/pace/pace.min.js"></script>

    <!-- jQuery UI -->
    <script src="../theme/js/plugins/jquery-ui/jquery-ui.min.js"></script>

    <!-- GITTER -->
    <script src="../theme/js/plugins/gritter/jquery.gritter.min.js"></script>

    <!-- Sparkline -->
    <script src="../theme/js/plugins/sparkline/jquery.sparkline.min.js"></script>

    <!-- Sparkline demo data  -->
    <script src="../theme/js/demo/sparkline-demo.js"></script>

    <!-- ChartJS-->
    <script src="../theme/js/plugins/chartJs/Chart.min.js"></script>

    <!-- Toastr -->
    <script src="../theme/js/plugins/toastr/toastr.min.js"></script>
    <script src="../theme/js/plugins/dataTables/datatables.min.js"></script>
    
    <script src="js/alerts.js"></script>
    <!-- Clock picker -->
    <script src="../theme/js/plugins/clockpicker/clockpicker.js"></script>
    <!-- Data picker -->
    <script src="../theme/js/plugins/datapicker/bootstrap-datepicker.js"></script>
    <!-- BS custom file -->
    <script src="../theme/js/plugins/bs-custom-file/bs-custom-file-input.min.js"></script>
</head>

<body>
    <div id="wrapper">
        <nav class="navbar-default navbar-static-side" style="background-color: #222222;" role="navigation">
            <div class="sidebar-collapse">
                <ul class="nav metismenu" id="side-menu" style="background-color: #222222;">
                    <li class="nav-header" style="background-color: #C36D15;">
                        <div class="dropdown profile-element">
                            <img alt="MG's official brand" src="../api/upload/logoarmor2.png" width="100%" />
                            <span class="block m-t-xs font-bold" style="text-align: center; color: #ffffff"><?php echo $user_name?></span>
                        </div>
                        <div class="logo-element">
                            <img alt="MG's official brand" src="../api/upload/logoarmor2.png" width="100%" />
                        </div>
                    </li>
                    <?php
                    $id=$_SESSION["id_admin"];
                        if ($id==8) {
                            ?>
                              <li <?php if($menu=="citas" ) echo 'class="active"' ?>>
                        <a href="#"><i class="fa fa-calendar"></i> <span class="nav-label">Citas</span> <span class="fa arrow"></span></a>
                        <ul class="nav nav-second-level">
                            <li <?php if($sub_menu=="citas_agendadas" ) echo 'class="active"' ?>><a href="citas_agendadas.php">Citas Agendadas</a></li>
                            <li <?php if($sub_menu=="calendario" ) echo 'class="active"' ?>><a href="calendario.php">Calendario</a></li>
                            <li <?php if($sub_menu=="citas_estados" ) echo 'class="active"' ?>><a href="citas_estados.php">Citas Estados</a></li>
                            <li <?php if($sub_menu=="orden_trabajo" ) echo 'class="active"' ?>><a href="orden_trabajo.php">Ordenes de Trabajo</a></li>
                            <li <?php if($sub_menu=="citas_completadas" ) echo 'class="active"' ?>><a href="citas_completadas.php">Citas Completadas</a></li>
                            <li <?php if($sub_menu=="historial_citas" ) echo 'class="active"' ?>><a href="historial_citas.php">Historial Citas</a></li>
                        </ul>
                    </li>
                            <?php        
                        }else{
                            ?>
                                 <li <?php if($menu=="admins" ) echo 'class="active"' ?>>
                        <a href="admins.php"><i class="fa fa-users"></i> <span class="nav-label">Administradores</span></a>
                    </li>
                    <li <?php if($menu=="asistentes" ) echo 'class="active"' ?>>
                        <a href="asistentes.php"><i class="fa fa-users"></i> <span class="nav-label">Asesores</span></a>
                    </li>
                    <li <?php if($menu=="clientes" ) echo 'class="active"' ?>>
                        <a href="clientes.php"><i class="fa fa-users"></i> <span class="nav-label">Clientes</span></a>
                    </li>
                    <!-- <li >
                        <a href="conductores.php"><i class="fa fa-users"></i> <span class="nav-label">Conductores</span></a>
                    </li> -->
                    <li <?php if($menu=="usuarios" ) echo 'class="active"' ?>>
                        <a href="usuarios.php"><i class="fa fa-users"></i> <span class="nav-label">Usuarios</span></a>
                    </li>
                    <li <?php if($menu=="vehiculos" ) echo 'class="active"' ?>>
                        <a href="vehiculos_clientes.php"><i class="fa fa-car"></i> <span class="nav-label">Vehiculos</span></a>
                    </li>
                    <li <?php if($menu=="citas" ) echo 'class="active"' ?>>
                        <a href="#"><i class="fa fa-calendar"></i> <span class="nav-label">Citas</span> <span class="fa arrow"></span></a>
                        <ul class="nav nav-second-level">
                            <li <?php if($sub_menu=="citas_agendadas" ) echo 'class="active"' ?>><a href="citas_agendadas.php">Citas Agendadas</a></li>
                            <li <?php if($sub_menu=="calendario" ) echo 'class="active"' ?>><a href="calendario.php">Calendario</a></li>
                            <li <?php if($sub_menu=="citas_estados" ) echo 'class="active"' ?>><a href="citas_estados.php">Citas Estados</a></li>
                            <li <?php if($sub_menu=="orden_trabajo" ) echo 'class="active"' ?>><a href="orden_trabajo.php">Ordenes de Trabajo</a></li>
                            <li <?php if($sub_menu=="citas_completadas" ) echo 'class="active"' ?>><a href="citas_completadas.php">Citas Completadas</a></li>
                            <li <?php if($sub_menu=="historial_citas" ) echo 'class="active"' ?>><a href="historial_citas.php">Historial Citas</a></li>
                        </ul>
                    </li>
                   
                    <li <?php if($menu=="info_sistema" ) echo 'class="active"' ?>>
                        <a href="#"><i class="fa fa-wrench"></i> <span class="nav-label">Información Sistema</span> <span class="fa arrow"></span></a></a>
                        <ul class="nav nav-second-level">
                            <li <?php if($sub_menu=="_talleres" ) echo 'class="active"' ?>><a href="talleres.php">Talleres</a></li>
                            <li <?php if($sub_menu=="_nivelblindaje" ) echo 'class="active"' ?>><a href="tipo_blindaje.php">Nivel de Blindaje</a></li>
                            <li <?php if($sub_menu=="_marcasymodelos" ) echo 'class="active"' ?>><a href="marcasymodelos.php">Marcas y modelos</a></li>
                        </ul>
                    </li>
                    <li <?php if($menu=="metodos_pago" ) echo 'class="active"' ?>>
                        <a href="metodos_pago.php"><i class="fa fa-credit-card"></i> <span class="nav-label">Métodos de Pago</span></a>
                    </li>
                    <li <?php if($menu=="contactanos" ) echo 'class="active"' ?>>
                        <a href="contactanos.php"><i class="fa fa-phone"></i> <span class="nav-label">Contáctanos</span></a>
                    </li>
                    <!-- <li 
                        <a href="eventos_salas.php"><i clss="fa fa-calendar-o"></i> <span class="nav-label">Eventos/Salas de prensa</span></a>
                    </li> -->
                    <li <?php if($menu=="feriados" ) echo 'class="active"' ?>>
                        <a href="feriados.php"><i class="fa fa-calendar-o"></i> <span class="nav-label">Feriados</span></a>
                    </li>
                    <!-- <li >
                        <a href="noticias_promociones.php"><i class="fa fa-newspaper-o"></i> <span class="nav-label">Noticias/Promociones</span></a>
                    </li> -->
                    <!-- <li >
                        <a href="cotizacion.php"><i class="fa fa-money"></i> <span class="nav-label">Cotizaciones</span></a>
                    </li> -->
                    <li <?php if($menu=="terminos" ) echo 'class="active"' ?>>
                        <a href="terminos_condiciones.php"><i class="fa fa-legal"></i> <span class="nav-label">Términos y Condiciones</span></a>
                    </li>
                    <!-- <li >
                        <a href="detalle_vehiculo.php"><i class="fa fa-car"></i> <span class="nav-label">Esquema del vehículo</span></a>
                    </li> -->
                    <!-- <li >
                        <a href="reembolso.php"><i class="fa fa-money"></i> <span class="nav-label">Reembolso Paymentez</span></a>
                    </li> -->
                            <?php    
                        }
                    ?>
                   
                </ul>
            </div>
        </nav>

        <div id="page-wrapper" class="dashbard-1" style="background-color: #F9FAFD">
        <div class="row border-bottom">
        <nav class="navbar nabar-default navbar-static-top" role="navigation" style="margin-bottom: 0">
            <div class="navbar-header">
                <a class="navbar-minimalize minimalize-styl-2 btn btn-primary " style="background-color: #222222;" href="#"><i class="fa fa-bars"></i> </a>
            </div>
            <ul class="nav navbar-top-links navbar-right">
                <li>
                    <a href="login.php" style="color:#616161">
                        <i class="fa fa-sign-out"></i> Cerrar Sesión
                    </a>
                </li>
                <li>
                    <a class="right-sidebar-toggle"></a>
                </li>
            </ul>
        </nav>
    </div>