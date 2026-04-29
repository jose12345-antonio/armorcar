<?php
function armorcar_normalize_session_text($value)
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

if (isset($_POST['id_usuario'])) {
    ini_set("session.cookie_lifetime", "888800");
    ini_set('session.gc_maxlifetime', "888800");
    session_start();
    $_SESSION["id_usuario"] = $_POST["id_usuario"];
    $_SESSION["username"] = $_POST["username"];
    $_SESSION["rol_id"] = $_POST["rol_id"];
    $_SESSION["nombres"] = armorcar_normalize_session_text($_POST["nombres"]);
    $_SESSION["apellidos"] = armorcar_normalize_session_text($_POST["apellidos"]);
    $_SESSION["correo"] = trim($_POST["correo"]);
    $_SESSION["imagen"] = $_POST["imagen"];
    $_SESSION["permisos"] = [
        "error" => false,
        "empresa" => ["nombre" => "ARMORCAR"],
        "data" => [
            ["permiso" => "Project_Management", "valor" => "true"],
            ["permiso" => "Create_Project", "valor" => "true"]
        ]
    ];
    header("Location: proyectos_kanban.php");
    exit;
} else {
    session_start();
    session_unset();
    session_destroy();
}
?>
<!DOCTYPE html>
<html lang="en" data-layout-mode="detached" data-topbar-color="dark" data-menu-color="light" data-sidenav-user="true">

<head>
    <meta charset="utf-8" />
    <title>INICIO DE SESIÓN | ARMORCAR (Blindaje de vehículos)</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="Transteiner" name="description" />
    <meta content="Coderthemes" name="author" />

    <!-- App favicon -->
    <!-- <link rel="shortcut icon" href="../theme/assets/images/favicon.png"> -->
    <link rel="shortcut icon">

    <!-- Theme Config Js -->
    <script src="theme/assets/js/hyper-config.js"></script>

    <!-- App css -->
    <link href="theme/assets/css/app-modern.min.css" rel="stylesheet" type="text/css" id="app-style" />

    <!-- Icons css -->
    <link href="theme/assets/css/icons.min.css" rel="stylesheet" type="text/css" />

    <!-- Alerts -->
    <script src="theme/js/plugins/sweetalert/sweetalert.min.js"></script>
    <script src="js/alerts.js"></script>
    <link href="theme/css/plugins/sweetalert/sweetalert.css" rel="stylesheet">

</head>

<body class="authentication-bg">

    <style>
        :root {
            --brand: #C36D15;
            --brand-dark: #9e560f;
            --bg1: #eef3ff;
            --bg2: #f7f9ff;
        }

        body.authentication-bg {
            background: radial-gradient(1200px 600px at 10% 10%, #ffffff 0%, var(--bg1) 55%, #e8f0ff 100%);
        }

        /* Card principal */
        .auth-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 12px;
        }

        .auth-card {
            border: 0;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 18px 50px rgba(15, 23, 42, .14);
            max-width: 980px;
            width: 100%;
            background: #fff;
        }

        /* Panel izquierdo */
        .auth-left {
            position: relative;
            padding: 38px 34px;
            color: #fff;
            background: linear-gradient(135deg, var(--brand) 0%, var(--brand-dark) 55%, #7b3f0a 100%);
            min-height: 520px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .auth-left .logo {
            position: absolute;
            top: 26px;
            left: 26px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .auth-left .logo img {
            height: 54px;
            width: auto;
        }

        .auth-left h1 {
            font-weight: 800;
            letter-spacing: .5px;
            margin: 0 0 8px 0;
            font-size: 34px;
        }

        .auth-left h1 span {
            display: block;
            font-size: 14px;
            font-weight: 600;
            opacity: .9;
            letter-spacing: 2px;
        }

        .auth-left p {
            opacity: .92;
            margin: 12px 0 0 0;
            max-width: 360px;
            line-height: 1.5;
        }

        /* Círculos decorativos estilo referencia */
        .blob {
            position: absolute;
            border-radius: 999px;
            background: rgba(255, 255, 255, .14);
            filter: blur(0px);
        }

        .blob.b1 {
            width: 210px;
            height: 210px;
            bottom: -60px;
            left: -40px;
        }

        .blob.b2 {
            width: 140px;
            height: 140px;
            bottom: 40px;
            left: 60px;
            background: rgba(255, 255, 255, .10);
        }

        .blob.b3 {
            width: 90px;
            height: 90px;
            top: 90px;
            right: 18px;
            background: rgba(255, 255, 255, .10);
        }

        /* Panel derecho */
        .auth-right {
            padding: 38px 40px;
            background: linear-gradient(180deg, #ffffff 0%, var(--bg2) 100%);
            min-height: 520px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .auth-right h3 {
            font-weight: 800;
            margin-bottom: 4px;
            color: #0f172a;
        }

        .auth-right .sub {
            color: #64748b;
            margin-bottom: 18px;
        }

        .form-control {
            border-radius: 12px;
            padding: 12px 14px;
        }

        .input-group .input-group-text {
            border-radius: 0 12px 12px 0 !important;
        }

        .btn-brand {
            background: var(--brand);
            border: 1px solid var(--brand);
            border-radius: 12px;
            padding: 12px 14px;
            font-weight: 700;
        }

        .btn-brand:hover {
            background: var(--brand-dark);
            border-color: var(--brand-dark);
        }

        .soft-divider {
            height: 1px;
            background: rgba(148, 163, 184, .35);
            margin: 16px 0;
        }

        .small-link {
            color: var(--brand);
            font-weight: 600;
            text-decoration: none;
        }

        .small-link:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 991.98px) {
            .auth-left {
                min-height: auto;
                padding: 34px 26px;
            }

            .auth-right {
                min-height: auto;
                padding: 30px 22px;
            }
        }
    </style>

    <div class="auth-wrap">
        <div class="card auth-card">
            <div class="row g-0">

                <!-- PANEL IZQUIERDO (WELCOME) -->
                <div class="col-lg-5">
                    <div class="auth-left">

                        <div class="logo">
                            <img src="../api/upload/LOGO-ARMORCAR_BLANCO.png" alt="ARMORCAR">
                        </div>

                        <h1>
                            WELCOME
                            <span>BLINDAJE DE VEHÍCULOS</span>
                        </h1>

                        <p>
                            Accede a tu panel de asistente para gestionar clientes, proyectos y actividades de ARMORCAR.
                        </p>

                        <div class="blob b1"></div>
                        <div class="blob b2"></div>
                        <div class="blob b3"></div>
                    </div>
                </div>

                <!-- PANEL DERECHO (FORM) -->
                <div class="col-lg-7">
                    <div class="auth-right">

                        <h3>Ingreso de asistente</h3>
                        <div class="sub">Ingresa con el correo y contraseña del asistente.</div>

                        <!-- Mantén tu form oculto (post a login.php) -->
                        <form id="formlogin" method="post" role="form" action="login.php"></form>

                        <!-- Tu form visual -->
                        <form id="formlogin2" class="needs-validation" novalidate>

                            <div class="mb-3">
                                <label for="username" class="form-label">Correo electrónico</label>
                                <input class="form-control" type="email" id="username"
                                    placeholder="Ingrese el correo del asistente" required>
                                <div class="invalid-feedback" id="invalid">
                                    Ingresa un correo válido.
                                </div>
                            </div>

                            <div class="mb-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <label for="password" class="form-label mb-0">Contraseña</label>
                                    <a href="forgot_password.php" class="small-link">
                                        <small>¿Recuperar la contraseña?</small>
                                    </a>
                                </div>

                                <div class="input-group input-group-merge mt-2">
                                    <input type="password" id="password" class="form-control"
                                        placeholder="Ingrese la contraseña" required>
                                    <div class="input-group-text text-white" data-password="false"
                                        style="background: var(--brand); border-color: var(--brand);">
                                        <span class="password-eye"></span>
                                    </div>
                                    <div class="invalid-feedback" id="invalidPass">
                                        Validar la contraseña
                                    </div>
                                </div>
                            </div>

                        </form>

                        <div class="soft-divider"></div>

                        <button onclick="logear()" class="btn btn-brand text-white w-100" type="button">
                            Iniciar Sesión
                        </button>

                        <div class="text-center mt-3">
                            <small class="text-muted">
                                © <script>
                                    document.write(new Date().getFullYear())
                                </script> Bonsai Digital Development
                            </small>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Vendor js -->
    <script src="theme/assets/js/vendor.min.js"></script>
    <!-- App js -->
    <script src="theme/assets/js/app.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Conexión API js -->
    <script src="js/login.js?v1.0.0.0.0.0.4"></script>

</body>


</html> 
