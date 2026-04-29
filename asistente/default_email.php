<?php
require 'includes/header.php';
require_once __DIR__ . '/../api/include/DbHandler.php';

$db = new DbHandler();
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = $db->saveEmailDefaultRecipients((int)($_POST['slot_1'] ?? 0), (int)($_POST['slot_2'] ?? 0));
    $flash = array(
        'type' => $resultado['error'] ? 'danger' : 'success',
        'message' => $resultado['msg']
    );
}

$assistants = $db->getAssistantsForEmailModule();
$defaults = $db->getEmailDefaultRecipients();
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

    .default-shell {
        background: linear-gradient(180deg, #f5f8fc 0%, #eef4f8 100%);
        border: 1px solid #e2e8f0;
        border-radius: 28px;
        padding: 24px;
    }

    .default-hero {
        background: linear-gradient(135deg, #10243a 0%, #204c6d 55%, #c36d15 100%);
        border-radius: 24px;
        padding: 28px;
        color: #fff;
    }

    .default-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 24px;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.05);
        height: 100%;
    }

    .default-slot-icon {
        width: 56px;
        height: 56px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 18px;
        background: #fff4e8;
        color: #b45309;
        font-size: 24px;
    }

    .default-summary {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 18px;
        padding: 14px;
        min-height: 92px;
    }
</style>

<div class="container-fluid">
    <div class="page-title-box">
        <div class="page-title-right">
            <ol class="breadcrumb m-0">
                <li class="breadcrumb-item"><a href="javascript:void(0);">ARMORCAR</a></li>
                <li class="breadcrumb-item">E-mails</li>
                <li class="breadcrumb-item active">Defaults</li>
            </ol>
        </div>
        <h4 class="page-title">Defaults</h4>
    </div>

    <div class="email-nav">
        <a href="crear_email.php" class="email-nav-link"><i class="ri-add-line"></i> Crear E-mail</a>
        <a href="email.php" class="email-nav-link"><i class="ri-mail-open-line"></i> Ver E-mails</a>
        <a href="default_email.php" class="email-nav-link active"><i class="ri-user-shared-line"></i> Defaults</a>
        <a href="headerFooter.php" class="email-nav-link"><i class="ri-settings-3-line"></i> Configurar E-mail</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="default-shell">
        <div class="default-hero mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <span class="badge badge-soft-light mb-3">Destinatarios globales</span>
                    <h2 class="text-white mb-2">Define quienes reciben siempre los correos del sistema</h2>
                    <p class="text-white-50 mb-0">Selecciona hasta dos asistentes por defecto para que el modulo de notificaciones tenga destinatarios base.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="fs-2 fw-bold"><?php echo count($assistants); ?></div>
                    <div class="text-white-50">Asistentes disponibles</div>
                </div>
            </div>
        </div>

        <form method="post">
            <div class="row g-4">
                <?php foreach (array('slot_1' => 'Usuario por defecto 1', 'slot_2' => 'Usuario por defecto 2') as $slotKey => $slotLabel): ?>
                    <?php $current = $defaults[$slotKey] ?? array('id_asistente' => null, 'nombre' => '', 'correo' => ''); ?>
                    <div class="col-lg-6">
                        <div class="default-card p-4">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="default-slot-icon"><i class="ri-mail-star-line"></i></div>
                                <div>
                                    <h5 class="mb-1"><?php echo $slotLabel; ?></h5>
                                    <p class="text-muted mb-0">Este usuario se guardara en la configuracion global del modulo.</p>
                                </div>
                            </div>

                            <label class="form-label fw-semibold">Asistente</label>
                            <select class="form-select form-select-lg" name="<?php echo $slotKey; ?>" data-summary="<?php echo $slotKey; ?>">
                                <option value="0">Sin destinatario asignado</option>
                                <?php foreach ($assistants as $assistant): ?>
                                    <option
                                        value="<?php echo (int)$assistant['id_asistente']; ?>"
                                        data-name="<?php echo htmlspecialchars($assistant['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-email="<?php echo htmlspecialchars($assistant['correo'], ENT_QUOTES, 'UTF-8'); ?>"
                                        <?php echo ((int)$current['id_asistente'] === (int)$assistant['id_asistente']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($assistant['nombre'], ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars($assistant['correo'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <div class="default-summary mt-3" id="summary-<?php echo $slotKey; ?>">
                                <?php if (!empty($current['correo'])): ?>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($current['nombre'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="text-muted"><?php echo htmlspecialchars($current['correo'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <?php else: ?>
                                    <div class="text-muted">No hay destinatario seleccionado para este slot.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-4 text-end">
                <button type="submit" class="btn btn-primary btn-lg rounded-pill px-4">
                    <i class="ri-save-3-line me-1"></i> Guardar Defaults
                </button>
            </div>
        </form>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
<script>
    function refreshDefaultSummary(selectEl) {
        const slotKey = selectEl.getAttribute('data-summary');
        const summary = document.getElementById('summary-' + slotKey);
        const option = selectEl.options[selectEl.selectedIndex];

        if (!option || !option.value || option.value === '0') {
            summary.innerHTML = '<div class="text-muted">No hay destinatario seleccionado para este slot.</div>';
            return;
        }

        summary.innerHTML = `
            <div class="fw-semibold">${option.getAttribute('data-name') || ''}</div>
            <div class="text-muted">${option.getAttribute('data-email') || ''}</div>
        `;
    }

    document.querySelectorAll('select[data-summary]').forEach((selectEl) => {
        selectEl.addEventListener('change', function () {
            refreshDefaultSummary(this);
        });
    });
</script>
