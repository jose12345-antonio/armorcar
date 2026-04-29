<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (cl_current_user() !== null) {
    header('Location: index.php');
    exit;
}

$errorMessage = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $errorMessage = 'Ingresa tu correo y tu clave para continuar.';
    } else {
        $user = cl_authenticate($email, $password);
        if ($user === null) {
            $errorMessage = 'No encontramos un acceso válido con ese correo y clave.';
        } else {
            $_SESSION['cl_user'] = $user;
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal Cliente | ARMORCAR</title>
    <link rel="stylesheet" href="assets/portal.css">
</head>
<body>
    <div class="auth-shell">
        <section class="auth-visual">
            <div class="auth-mark">
                <img class="auth-logo" src="../api/upload/LOGO-ARMORCAR_BLANCO.png" alt="ARMORCAR">
                <small>Portal Cliente</small>
                <h1>Consulta tus vehículos, citas y proyectos.</h1>
                <p>Accede a tu seguimiento en un solo lugar.</p>
            </div>
            <div class="auth-points">
                <div class="auth-point">
                    <div>
                        <strong>Vehículos centralizados</strong>
                        <span>Consulta código, placa y datos clave.</span>
                    </div>
                </div>
                <div class="auth-point">
                    <div>
                        <strong>Citas con contexto</strong>
                        <span>Revisa agenda, estado y motivo.</span>
                    </div>
                </div>
                <div class="auth-point">
                    <div>
                        <strong>Proyectos transparentes</strong>
                        <span>Visualiza hitos, tareas y evidencias.</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="auth-form-wrap">
            <div class="auth-card">
                <div class="brand-badge">
                    <span class="logo-dot"></span>
                    ARMORCAR CLIENT ACCESS
                </div>
                <h2>Iniciar sesión</h2>
                <p>Usa el correo y la clave de tu acceso asignado para entrar al portal del cliente.</p>

                <?php if ($errorMessage !== ''): ?>
                    <div class="alert alert-error"><?php echo cl_escape($errorMessage); ?></div>
                <?php endif; ?>

                <form method="post">
                    <div class="field">
                        <label for="email">Correo</label>
                        <input id="email" name="email" type="email" value="<?php echo cl_escape($email); ?>" autocomplete="username" required>
                    </div>
                    <div class="field">
                        <label for="password">Clave</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <button class="btn btn-primary" type="submit" style="width:100%;">Entrar al portal</button>
                </form>
            </div>
        </section>
    </div>
</body>
</html>
