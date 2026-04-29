<?php
require 'includes/header.php';
require_once __DIR__ . '/../api/include/DbHandler.php';

$db = new DbHandler();
$flash = null;

$eventCatalog = array(
    'password_reset' => 'Recuperacion de contrasena',
    'task_update' => 'Actualizacion de tareas',
    'appointment_created' => 'Creacion de citas',
    'vehicle_created' => 'Creacion de vehiculos',
    'client_welcome' => 'Bienvenida para clientes',
    'admin_welcome' => 'Bienvenida para administradores'
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentSettings = $db->getEmailSettingsAdmin();
    $brandingPayload = array(
        'smtp_host' => $currentSettings['smtp_host'] ?? '',
        'smtp_port' => $currentSettings['smtp_port'] ?? 465,
        'smtp_secure' => $currentSettings['smtp_secure'] ?? 'ssl',
        'smtp_username' => $currentSettings['smtp_username'] ?? '',
        'smtp_password' => $currentSettings['smtp_password'] ?? '',
        'from_name' => trim((string)($_POST['from_name'] ?? ($currentSettings['from_name'] ?? ''))),
        'from_email' => $currentSettings['from_email'] ?? '',
        'reply_to' => $currentSettings['reply_to'] ?? '',
        'brand_name' => trim((string)($_POST['brand_name'] ?? ($currentSettings['brand_name'] ?? 'ARMORCAR'))),
        'brand_color' => trim((string)($_POST['brand_color'] ?? ($currentSettings['brand_color'] ?? '#C36D15'))),
        'footer_text' => $currentSettings['footer_text'] ?? ''
    );
    $settingsResult = $db->saveEmailSettingsAdmin($brandingPayload);
    $assignmentsResult = $db->saveEmailEventAssignmentsAdmin($_POST['event_template'] ?? array());

    $flash = array(
        'type' => ($settingsResult['error'] || $assignmentsResult['error']) ? 'danger' : 'success',
        'message' => ($settingsResult['error'] || $assignmentsResult['error'])
            ? trim(($settingsResult['error'] ? $settingsResult['msg'] : '') . ' ' . ($assignmentsResult['error'] ? $assignmentsResult['msg'] : ''))
            : 'Configuracion de E-mail guardada correctamente.'
    );
}

$settings = $db->getEmailSettingsAdmin();
$templates = $db->getEmailTemplatesAdmin();
$assignments = $db->getEmailEventAssignmentsAdmin();
?>
<style>
    .email-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 18px;
    }

    .email-nav-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        border-radius: 999px;
        background: #fff;
        border: 1px solid #dbe4ee;
        color: #334155;
        font-weight: 600;
    }

    .email-nav-link.active {
        background: #13293d;
        border-color: #13293d;
        color: #fff;
    }

    .config-shell {
        background: linear-gradient(180deg, #f4f7fb 0%, #edf3f8 100%);
        border: 1px solid #e2e8f0;
        border-radius: 28px;
        padding: 24px;
    }

    .config-hero {
        background: linear-gradient(135deg, #0f172a 0%, #204c6d 55%, #c36d15 100%);
        border-radius: 24px;
        padding: 28px;
        color: #fff;
    }

    .config-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 24px;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.05);
    }

    .config-input {
        border-radius: 16px;
        min-height: 50px;
        border: 1px solid #dbe4ee;
    }

    .mapping-row {
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 16px;
        background: #fbfdff;
    }

    .brand-preview {
        min-height: 150px;
        border-radius: 22px;
        padding: 24px;
        color: #fff;
        position: relative;
        overflow: hidden;
    }

    .brand-preview::after {
        content: "";
        position: absolute;
        width: 180px;
        height: 180px;
        border-radius: 50%;
        background: rgba(255,255,255,.12);
        right: -50px;
        bottom: -70px;
    }
</style>

<div class="container-fluid">
    <div class="page-title-box">
        <div class="page-title-right">
            <ol class="breadcrumb m-0">
                <li class="breadcrumb-item"><a href="javascript:void(0);">ARMORCAR</a></li>
                <li class="breadcrumb-item">E-mails</li>
                <li class="breadcrumb-item active">Configurar E-mail</li>
            </ol>
        </div>
        <h4 class="page-title">Configurar E-mail</h4>
    </div>

    <div class="email-nav">
        <a href="crear_email.php" class="email-nav-link"><i class="ri-add-line"></i> Crear E-mail</a>
        <a href="email.php" class="email-nav-link"><i class="ri-mail-open-line"></i> Ver E-mails</a>
        <a href="default_email.php" class="email-nav-link"><i class="ri-user-shared-line"></i> Defaults</a>
        <a href="headerFooter.php" class="email-nav-link active"><i class="ri-settings-3-line"></i> Configurar E-mail</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="config-shell">
        <div class="config-hero mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <span class="badge badge-soft-light mb-3">Eventos de correo</span>
                    <h2 class="text-white mb-2">Asigna una plantilla a cada evento del sistema</h2>
                    <p class="text-white-50 mb-0">Desde aqui defines que plantilla se usa en recuperacion de contrasena, citas, vehiculos y notificaciones del sistema.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="fs-2 fw-bold"><?php echo count($templates); ?></div>
                    <div class="text-white-50">Plantillas disponibles</div>
                </div>
            </div>
        </div>

        <form method="post">
            <div class="row g-4">
                <div class="col-xl-4">
                    <div class="config-card p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h5 class="mb-1">Identidad visual</h5>
                                <p class="text-muted mb-0">Guarda nombre visible y color principal del modulo.</p>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold">Nombre de remitente</label>
                                <input type="text" class="form-control config-input" name="from_name" id="from_name" value="<?php echo htmlspecialchars($settings['from_name'] ?? 'ARMORCAR', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Armorcar Notificaciones">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Nombre de marca</label>
                                <input type="text" class="form-control config-input" name="brand_name" id="brand_name" value="<?php echo htmlspecialchars($settings['brand_name'] ?? 'ARMORCAR', ENT_QUOTES, 'UTF-8'); ?>" placeholder="ARMORCAR">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Color principal</label>
                                <input type="color" class="form-control form-control-color w-100" name="brand_color" id="brand_color" value="<?php echo htmlspecialchars($settings['brand_color'] ?? '#C36D15', ENT_QUOTES, 'UTF-8'); ?>" style="height:52px;">
                            </div>
                            <div class="col-12">
                                <div class="brand-preview" id="brand_preview" style="background: <?php echo htmlspecialchars($settings['brand_color'] ?? '#C36D15', ENT_QUOTES, 'UTF-8'); ?>;">
                                    <div class="position-relative" style="z-index:1;">
                                        <div class="small text-uppercase opacity-75 mb-2">Preview</div>
                                        <div class="fs-5 fw-semibold" id="preview_from_name"><?php echo htmlspecialchars($settings['from_name'] ?? 'ARMORCAR', ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="fs-3 fw-bold mt-2" id="preview_brand_name"><?php echo htmlspecialchars($settings['brand_name'] ?? 'ARMORCAR', ENT_QUOTES, 'UTF-8'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-8">
                    <div class="config-card p-4 p-lg-5">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
                    <div>
                        <h5 class="mb-1">Asignacion de plantillas por evento</h5>
                        <p class="text-muted mb-0">Cada evento del sistema puede apuntar a una plantilla distinta.</p>
                    </div>
                    <a href="crear_email.php" class="btn btn-light rounded-pill">Crear nueva plantilla</a>
                </div>

                <div class="alert alert-light border mb-4">
                    <div class="fw-semibold mb-1">Nota</div>
                    <div class="text-muted small">La configuracion tecnica del envio se administra directamente en el backend. En esta ventana solo se asignan plantillas a los eventos.</div>
                </div>

                <div class="d-grid gap-3">
                    <?php foreach ($eventCatalog as $eventKey => $label): ?>
                        <div class="mapping-row">
                            <label class="form-label fw-semibold"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></label>
                            <select class="form-select config-input" name="event_template[<?php echo htmlspecialchars($eventKey, ENT_QUOTES, 'UTF-8'); ?>]">
                                <option value="0">Sin plantilla asignada</option>
                                <?php foreach ($templates as $template): ?>
                                    <option value="<?php echo (int)$template['id']; ?>" <?php echo ((int)($assignments[$eventKey] ?? 0) === (int)$template['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($template['subject'], ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars($template['descripcion'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-primary btn-lg rounded-pill px-4">
                        <i class="ri-save-3-line me-1"></i> Guardar configuracion
                    </button>
                </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
<script>
    const fromNameInput = document.getElementById('from_name');
    const brandNameInput = document.getElementById('brand_name');
    const brandColorInput = document.getElementById('brand_color');
    const previewFromName = document.getElementById('preview_from_name');
    const previewBrandName = document.getElementById('preview_brand_name');
    const brandPreview = document.getElementById('brand_preview');

    function refreshBrandingPreview() {
        if (previewFromName) {
            previewFromName.textContent = fromNameInput.value || 'ARMORCAR';
        }
        if (previewBrandName) {
            previewBrandName.textContent = brandNameInput.value || 'ARMORCAR';
        }
        if (brandPreview) {
            brandPreview.style.background = brandColorInput.value || '#C36D15';
        }
    }

    [fromNameInput, brandNameInput, brandColorInput].forEach((element) => {
        if (element) {
            element.addEventListener('input', refreshBrandingPreview);
        }
    });
</script>
