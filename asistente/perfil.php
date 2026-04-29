<?php
require_once __DIR__ . '/../api/include/DbHandler.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

function armorcar_normalize_text($value)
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

$db = new DbHandler();
$alertType = '';
$alertMessage = '';
$idAsistente = (int) $_SESSION["id_usuario"];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $nombre = trim($_POST['nombre'] ?? '');
        $correo = trim($_POST['correo'] ?? '');

        if ($nombre === '' || $correo === '') {
            $alertType = 'danger';
            $alertMessage = 'Nombre y correo son obligatorios.';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $alertType = 'danger';
            $alertMessage = 'Ingresa un correo electrónico válido.';
        } else {
            $resultado = $db->updateAsistenteProfile($idAsistente, $nombre, $correo);

            if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
                $nombreNormalizado = armorcar_normalize_text($nombre);
                $_SESSION["nombres"] = $nombreNormalizado;
                $_SESSION["apellidos"] = '';
                $_SESSION["correo"] = $correo;
                $_SESSION["username"] = $correo;
                $alertType = 'success';
                $alertMessage = 'Perfil actualizado correctamente.';
            } else {
                $alertType = 'danger';
                $alertMessage = 'No se pudo actualizar el perfil. Intenta nuevamente.';
            }
        }
    }

    if ($action === 'password') {
        $claveActual = $_POST['clave_actual'] ?? '';
        $claveNueva = $_POST['clave_nueva'] ?? '';
        $claveConfirmacion = $_POST['clave_confirmacion'] ?? '';

        if ($claveActual === '' || $claveNueva === '' || $claveConfirmacion === '') {
            $alertType = 'danger';
            $alertMessage = 'Completa todos los campos de contraseña.';
        } elseif ($claveNueva !== $claveConfirmacion) {
            $alertType = 'danger';
            $alertMessage = 'La nueva contraseña y su confirmación no coinciden.';
        } elseif (strlen($claveNueva) < 6) {
            $alertType = 'danger';
            $alertMessage = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } elseif (!$db->checkAsistentePassword($idAsistente, $claveActual)) {
            $alertType = 'danger';
            $alertMessage = 'La contraseña actual es incorrecta.';
        } else {
            $resultado = $db->updateAsistentePasswordOnly($idAsistente, $claveNueva);

            if ($resultado == RECORD_CREATED_SUCCESSFULLY) {
                $alertType = 'success';
                $alertMessage = 'Contraseña actualizada correctamente.';
            } else {
                $alertType = 'danger';
                $alertMessage = 'No se pudo actualizar la contraseña. Intenta nuevamente.';
            }
        }
    }
}

$perfil = $db->getAsistenteById($idAsistente);
if ($perfil == RECORD_DOES_NOT_EXIST) {
    header("Location: login.php");
    exit;
}

$_SESSION["nombres"] = armorcar_normalize_text($perfil["nombre"] ?? $_SESSION["nombres"]);
$_SESSION["apellidos"] = '';
$_SESSION["correo"] = trim($perfil["correo"] ?? $_SESSION["correo"]);

require 'includes/header.php';

$nombrePerfil = armorcar_normalize_text($perfil["nombre"] ?? '');
$correoPerfil = trim($perfil["correo"] ?? '');
?>

<style>
    :root {
        --profile-accent: #c36d15;
        --profile-accent-dark: #944d0c;
        --profile-surface: #ffffff;
        --profile-muted: #64748b;
        --profile-border: #e2e8f0;
    }

    .profile-shell {
        padding: 8px 0 24px;
    }

    .profile-hero {
        position: relative;
        overflow: hidden;
        border-radius: 24px;
        background: linear-gradient(135deg, #111827 0%, #1f2937 42%, #c36d15 100%);
        color: #fff;
        padding: 28px;
        box-shadow: 0 24px 48px rgba(15, 23, 42, .14);
        margin-bottom: 24px;
    }

    .profile-hero::after {
        content: "";
        position: absolute;
        inset: auto -40px -60px auto;
        width: 220px;
        height: 220px;
        border-radius: 999px;
        background: rgba(255, 255, 255, .08);
    }

    .profile-title {
        font-size: 30px;
        font-weight: 800;
        margin: 0 0 8px 0;
    }

    .profile-subtitle {
        max-width: 620px;
        color: rgba(255, 255, 255, .86);
        margin: 0;
    }

    .profile-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 22px;
    }

    .profile-card {
        border: 1px solid var(--profile-border);
        border-radius: 22px;
        background: var(--profile-surface);
        box-shadow: 0 14px 36px rgba(15, 23, 42, .07);
        overflow: hidden;
    }

    .profile-card-head {
        padding: 22px 24px 8px;
    }

    .profile-card-head h4 {
        margin: 0;
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
    }

    .profile-card-head p {
        margin: 8px 0 0 0;
        color: var(--profile-muted);
    }

    .profile-card-body {
        padding: 18px 24px 24px;
    }

    .profile-avatar {
        width: 76px;
        height: 76px;
        border-radius: 20px;
        background: rgba(195, 109, 21, .12);
        color: var(--profile-accent);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        font-weight: 800;
        margin-bottom: 18px;
    }

    .profile-label {
        font-size: 13px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 6px;
    }

    .profile-input {
        border-radius: 14px;
        border: 1px solid var(--profile-border);
        padding: 12px 14px;
    }

    .profile-input:focus {
        border-color: rgba(195, 109, 21, .5);
        box-shadow: 0 0 0 .2rem rgba(195, 109, 21, .12);
    }

    .profile-btn {
        border: 0;
        border-radius: 14px;
        padding: 12px 18px;
        font-weight: 700;
        background: linear-gradient(135deg, var(--profile-accent) 0%, var(--profile-accent-dark) 100%);
        color: #fff;
    }

    .profile-btn:hover {
        color: #fff;
        opacity: .96;
    }

    .profile-note {
        background: #f8fafc;
        border: 1px solid var(--profile-border);
        border-radius: 16px;
        padding: 14px 16px;
        color: var(--profile-muted);
        font-size: 14px;
    }
</style>

<div class="container-fluid profile-shell">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="javascript: void(0);">ARMORCAR</a></li>
                        <li class="breadcrumb-item"><a href="proyectos_kanban.php">Panel</a></li>
                        <li class="breadcrumb-item active">Configuración</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="profile-hero">
        <div class="profile-avatar"><?php echo htmlspecialchars(strtoupper(substr($nombrePerfil !== '' ? $nombrePerfil : 'A', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></div>
        <h1 class="profile-title">Configuración de tu cuenta</h1>
        <p class="profile-subtitle">Actualiza la información principal del asistente y cambia tu contraseña desde un solo lugar, sin salir del panel.</p>
    </div>

    <?php if ($alertMessage !== '') { ?>
        <div class="alert alert-<?php echo $alertType; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($alertMessage, ENT_QUOTES, 'UTF-8'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php } ?>

    <div class="profile-grid">
        <div class="profile-card">
            <div class="profile-card-head">
                <h4>Perfil</h4>
                <p>Mantén actualizado el nombre que aparece en el panel y el correo usado para iniciar sesión.</p>
            </div>
            <div class="profile-card-body">
                <form method="post">
                    <input type="hidden" name="action" value="profile">
                    <div class="mb-3">
                        <label class="profile-label" for="nombre">Nombre completo</label>
                        <input class="form-control profile-input" type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($nombrePerfil, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="profile-label" for="correo">Correo electrónico</label>
                        <input class="form-control profile-input" type="email" id="correo" name="correo" value="<?php echo htmlspecialchars($correoPerfil, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <button type="submit" class="btn profile-btn">Guardar cambios</button>
                </form>
            </div>
        </div>

        <div class="profile-card">
            <div class="profile-card-head">
                <h4>Seguridad</h4>
                <p>Cambia tu contraseña validando primero la clave actual del asistente.</p>
            </div>
            <div class="profile-card-body">
                <form method="post">
                    <input type="hidden" name="action" value="password">
                    <div class="mb-3">
                        <label class="profile-label" for="clave_actual">Contraseña actual</label>
                        <input class="form-control profile-input" type="password" id="clave_actual" name="clave_actual" required>
                    </div>
                    <div class="mb-3">
                        <label class="profile-label" for="clave_nueva">Nueva contraseña</label>
                        <input class="form-control profile-input" type="password" id="clave_nueva" name="clave_nueva" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label class="profile-label" for="clave_confirmacion">Confirmar nueva contraseña</label>
                        <input class="form-control profile-input" type="password" id="clave_confirmacion" name="clave_confirmacion" minlength="6" required>
                    </div>
                    <div class="profile-note mb-3">
                        Usa una contraseña de al menos 6 caracteres y evita reutilizar claves anteriores o demasiado simples.
                    </div>
                    <button type="submit" class="btn profile-btn">Actualizar contraseña</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
