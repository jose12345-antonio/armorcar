<?php
session_start();
if (isset($_SESSION["id_usuario"])) {
    header("Location: proyectos_kanban.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es" data-layout-mode="detached" data-topbar-color="dark" data-menu-color="light" data-sidenav-user="true">

<head>
    <meta charset="utf-8" />
    <title>RECUPERAR ACCESO | ARMORCAR</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon">
    <script src="theme/assets/js/hyper-config.js"></script>
    <link href="theme/assets/css/app-modern.min.css" rel="stylesheet" type="text/css" id="app-style" />
    <link href="theme/assets/css/icons.min.css" rel="stylesheet" type="text/css" />
</head>

<body class="authentication-bg">
    <style>
        :root {
            --brand: #C36D15;
            --brand-dark: #9e560f;
            --surface: rgba(255, 255, 255, .88);
            --line: rgba(15, 23, 42, .08);
            --text-soft: #64748b;
        }

        body.authentication-bg {
            min-height: 100vh;
            background:
                radial-gradient(900px 500px at 0% 0%, rgba(195, 109, 21, .18), transparent 60%),
                radial-gradient(1000px 540px at 100% 100%, rgba(15, 23, 42, .10), transparent 60%),
                linear-gradient(135deg, #f7efe7 0%, #f8fbff 45%, #eef5ff 100%);
        }

        .recover-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 12px;
        }

        .recover-card {
            width: 100%;
            max-width: 980px;
            border: 0;
            border-radius: 24px;
            overflow: hidden;
            background: var(--surface);
            backdrop-filter: blur(14px);
            box-shadow: 0 22px 70px rgba(15, 23, 42, .16);
        }

        .recover-side {
            position: relative;
            min-height: 560px;
            padding: 40px 34px;
            color: #fff;
            background: linear-gradient(160deg, #7b3f0a 0%, var(--brand) 45%, #cf8a39 100%);
        }

        .recover-side img {
            height: 56px;
            width: auto;
        }

        .recover-side h1 {
            margin-top: 84px;
            font-size: 2.4rem;
            line-height: 1.05;
            font-weight: 800;
        }

        .recover-side p {
            max-width: 360px;
            margin-top: 16px;
            opacity: .92;
            line-height: 1.6;
        }

        .recover-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border: 1px solid rgba(255, 255, 255, .2);
            border-radius: 999px;
            background: rgba(255, 255, 255, .12);
            font-size: .92rem;
            margin-top: 26px;
        }

        .recover-shape {
            position: absolute;
            border-radius: 999px;
            background: rgba(255, 255, 255, .12);
        }

        .recover-shape.s1 {
            width: 220px;
            height: 220px;
            right: -80px;
            top: -50px;
        }

        .recover-shape.s2 {
            width: 170px;
            height: 170px;
            left: -60px;
            bottom: -50px;
        }

        .recover-main {
            min-height: 560px;
            padding: 48px 42px;
            display: flex;
            align-items: center;
            background:
                linear-gradient(180deg, rgba(255, 255, 255, .92), rgba(248, 250, 252, .96)),
                linear-gradient(135deg, rgba(195, 109, 21, .04), rgba(59, 130, 246, .04));
        }

        .recover-panel {
            width: 100%;
            max-width: 440px;
            margin: 0 auto;
        }

        .eyebrow {
            color: var(--brand);
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            font-size: .76rem;
            margin-bottom: 12px;
        }

        .recover-panel h2 {
            font-size: 2rem;
            line-height: 1.1;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 10px;
        }

        .recover-panel p {
            color: var(--text-soft);
            line-height: 1.65;
            margin-bottom: 24px;
        }

        .panel-box {
            border: 1px solid var(--line);
            border-radius: 18px;
            background: rgba(255, 255, 255, .82);
            box-shadow: 0 12px 32px rgba(15, 23, 42, .06);
            padding: 22px;
        }

        .form-label {
            font-weight: 700;
            color: #0f172a;
        }

        .form-control {
            border-radius: 14px;
            border-color: #dbe4ee;
            padding: 13px 15px;
            font-size: .98rem;
        }

        .form-control:focus {
            border-color: rgba(195, 109, 21, .55);
            box-shadow: 0 0 0 .25rem rgba(195, 109, 21, .14);
        }

        .btn-brand {
            border: 0;
            border-radius: 14px;
            padding: 13px 16px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--brand), var(--brand-dark));
            color: #fff;
            box-shadow: 0 14px 28px rgba(195, 109, 21, .22);
        }

        .btn-brand:hover {
            color: #fff;
            transform: translateY(-1px);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #475569;
            text-decoration: none;
            font-weight: 700;
            margin-top: 16px;
        }

        .back-link:hover {
            color: var(--brand-dark);
        }

        @media (max-width: 991.98px) {
            .recover-side,
            .recover-main {
                min-height: auto;
            }

            .recover-side {
                padding: 32px 24px;
            }

            .recover-side h1 {
                margin-top: 54px;
                font-size: 2rem;
            }

            .recover-main {
                padding: 28px 20px 34px;
            }
        }
    </style>

    <div class="recover-wrap">
        <div class="card recover-card">
            <div class="row g-0">
                <div class="col-lg-5">
                    <div class="recover-side">
                        <img src="../api/upload/LOGO-ARMORCAR_BLANCO.png" alt="ARMORCAR">
                        <h1>Recupera tu acceso</h1>
                        <p>Ingresa el correo del asistente y te enviaremos una nueva contraseña temporal si el registro existe en el sistema.</p>
                        <div class="recover-badge">
                            <i class="ri-mail-send-line"></i>
                            Restablecimiento seguro por correo
                        </div>
                        <div class="recover-shape s1"></div>
                        <div class="recover-shape s2"></div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="recover-main">
                        <div class="recover-panel">
                            <div class="eyebrow">Portal Asistentes</div>
                            <h2>Restablecer contraseña</h2>
                            <p>Usa el correo con el que el asistente fue registrado. Si existe, enviaremos una nueva clave temporal a ese buzón.</p>

                            <div class="panel-box">
                                <form id="recoverForm" novalidate>
                                    <div class="mb-3">
                                        <label for="recoverEmail" class="form-label">Correo electrónico</label>
                                        <input type="email" class="form-control" id="recoverEmail" placeholder="nombre@armorcar.com" required>
                                    </div>

                                    <button type="submit" class="btn btn-brand w-100">Enviar contraseña temporal</button>
                                </form>

                                <a href="login.php" class="back-link">
                                    <i class="ri-arrow-left-line"></i>
                                    Volver al inicio de sesión
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="theme/assets/js/vendor.min.js"></script>
    <script src="theme/assets/js/app.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('recoverForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const email = document.getElementById('recoverEmail').value.trim();
            if (!email) {
                Swal.fire({
                    title: 'ARMORCAR',
                    text: 'Debes ingresar un correo electrónico.',
                    icon: 'warning'
                });
                return;
            }

            $.post('../api/v1/asistente/password/reset/', {
                correo: email
            }, function(response) {
                if (response.error === false) {
                    Swal.fire({
                        title: 'ARMORCAR',
                        text: response.msg,
                        icon: 'success',
                        confirmButtonText: 'Volver al login'
                    }).then(() => {
                        window.location.href = 'login.php';
                    });
                } else {
                    Swal.fire({
                        title: 'ARMORCAR',
                        text: response.msg,
                        icon: 'error'
                    });
                }
            }, 'json').fail(function() {
                Swal.fire({
                    title: 'ARMORCAR',
                    text: 'No se pudo procesar la solicitud. Inténtalo nuevamente.',
                    icon: 'error'
                });
            });
        });
    </script>
</body>

</html>
