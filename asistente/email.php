<?php
require 'includes/header.php';
require_once __DIR__ . '/../api/include/DbHandler.php';

$db = new DbHandler();
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_template') {
    $resultado = $db->deleteEmailTemplateAdmin((int)($_POST['id'] ?? 0));
    $flash = array(
        'type' => $resultado['error'] ? 'danger' : 'success',
        'message' => $resultado['msg']
    );
}

$templates = $db->getEmailTemplatesAdmin();
$assignments = $db->getEmailEventAssignmentsAdmin();

$eventLabels = array(
    'password_reset' => 'Recuperacion de contrasena',
    'task_update' => 'Actualizacion de tareas',
    'appointment_created' => 'Creacion de citas',
    'vehicle_created' => 'Creacion de vehiculos',
    'client_welcome' => 'Bienvenida a clientes',
    'admin_welcome' => 'Bienvenida a administradores'
);

$usageByTemplate = array();
foreach ($assignments as $eventKey => $templateId) {
    if (!$templateId) {
        continue;
    }

    if (!isset($usageByTemplate[$templateId])) {
        $usageByTemplate[$templateId] = array();
    }

    $usageByTemplate[$templateId][] = $eventLabels[$eventKey] ?? $eventKey;
}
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

    .email-shell {
        background: linear-gradient(180deg, #f4f7fb 0%, #eef3f9 100%);
        border: 1px solid #e2e8f0;
        border-radius: 28px;
        padding: 24px;
    }

    .email-hero {
        background: linear-gradient(135deg, #13293d 0%, #1f4d6b 60%, #c36d15 100%);
        border-radius: 24px;
        padding: 28px;
        color: #fff;
        overflow: hidden;
        position: relative;
    }

    .email-hero::after {
        content: "";
        position: absolute;
        inset: auto -60px -70px auto;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.08);
    }

    .email-stat {
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 18px;
        padding: 16px 18px;
        backdrop-filter: blur(6px);
    }

    .email-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 22px;
        box-shadow: 0 14px 40px rgba(15, 23, 42, 0.05);
    }

    .email-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        border-bottom: 1px solid #e2e8f0;
    }

    .email-table tbody tr:hover {
        background: #f8fbff;
    }

    .email-preview {
        max-height: 420px;
        overflow: auto;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 18px;
        background: #fff;
    }

    .badge-soft-armor {
        background: #fff4e8;
        color: #b45309;
        border: 1px solid #fed7aa;
    }
</style>

<div class="container-fluid">
    <div class="page-title-box">
        <div class="page-title-right">
            <ol class="breadcrumb m-0">
                <li class="breadcrumb-item"><a href="javascript:void(0);">ARMORCAR</a></li>
                <li class="breadcrumb-item active">E-mails</li>
            </ol>
        </div>
        <h4 class="page-title">Ver E-mails</h4>
    </div>

    <div class="email-nav">
        <a href="crear_email.php" class="email-nav-link"><i class="ri-add-line"></i> Crear E-mail</a>
        <a href="email.php" class="email-nav-link active"><i class="ri-mail-open-line"></i> Ver E-mails</a>
        <a href="default_email.php" class="email-nav-link"><i class="ri-user-shared-line"></i> Defaults</a>
        <a href="headerFooter.php" class="email-nav-link"><i class="ri-settings-3-line"></i> Configurar E-mail</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="email-shell">
        <div class="email-hero mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-lg-7">
                    <span class="badge badge-soft-light mb-3">Modulo de correos</span>
                    <h2 class="mb-2 text-white">Gestiona las plantillas de correo desde un solo lugar</h2>
                    <p class="mb-0 text-white-50">Crea, edita y revisa las plantillas que se usan en recuperacion de contrasena, citas, vehiculos y seguimiento del proyecto.</p>
                </div>
                <div class="col-lg-5">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="email-stat">
                                <div class="fs-3 fw-bold"><?php echo count($templates); ?></div>
                                <div class="text-white-50">Plantillas activas</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="email-stat">
                                <div class="fs-3 fw-bold"><?php echo count(array_filter($assignments)); ?></div>
                                <div class="text-white-50">Eventos configurados</div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 text-lg-end">
                        <a href="crear_email.php" class="btn btn-light rounded-pill px-4">
                            <i class="ri-add-line me-1"></i> Crear E-mail
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="email-card p-3 p-lg-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                <div>
                    <h5 class="mb-1">Listado de plantillas</h5>
                    <p class="text-muted mb-0">Cada plantilla puede asignarse desde la opcion <strong>Configurar E-mail</strong>.</p>
                </div>
                <div class="d-flex flex-column flex-md-row gap-2 align-items-md-center">
                    <input type="text" id="emailTemplateSearch" class="form-control" placeholder="Buscar por asunto o descripcion" style="min-width:280px;border-radius:999px;">
                    <div class="text-muted small">Total: <?php echo count($templates); ?> registros</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle email-table mb-0">
                    <thead>
                        <tr>
                            <th>Asunto</th>
                            <th>Descripcion</th>
                            <th>Uso</th>
                            <th>Creacion</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$templates): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">No hay plantillas registradas todavia.</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($templates as $template): ?>
                            <?php $usos = $usageByTemplate[$template['id']] ?? array(); ?>
                            <tr class="email-template-row" data-search="<?php echo htmlspecialchars(strtolower($template['subject'] . ' ' . $template['descripcion']), ENT_QUOTES, 'UTF-8'); ?>">
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($template['subject'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="small text-muted">ID #<?php echo (int)$template['id']; ?></div>
                                </td>
                                <td class="text-muted"><?php echo htmlspecialchars($template['descripcion'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <?php if ($usos): ?>
                                        <?php foreach ($usos as $uso): ?>
                                            <span class="badge badge-soft-armor me-1 mb-1"><?php echo htmlspecialchars($uso, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">Sin asignar</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><?php echo htmlspecialchars($template['fecha_creacion'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-end">
                                    <button
                                        type="button"
                                        class="btn btn-light btn-sm me-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPreviewEmail"
                                        data-subject="<?php echo htmlspecialchars($template['subject'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-desc="<?php echo htmlspecialchars($template['descripcion'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-html="<?php echo htmlspecialchars($template['html'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <i class="ri-eye-line"></i>
                                    </button>
                                    <a href="crear_email.php?id=<?php echo (int)$template['id']; ?>" class="btn btn-primary btn-sm me-1">
                                        <i class="ri-pencil-line"></i>
                                    </a>
                                    <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar esta plantilla de correo?');">
                                        <input type="hidden" name="action" value="delete_template">
                                        <input type="hidden" name="id" value="<?php echo (int)$template['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPreviewEmail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0" style="border-radius:24px;">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title" id="previewSubject">Vista previa</h5>
                    <p class="text-muted mb-0" id="previewDesc"></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="email-preview" id="previewHtml"></div>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
<script>
    const templateSearch = document.getElementById('emailTemplateSearch');
    if (templateSearch) {
        templateSearch.addEventListener('input', function () {
            const term = this.value.trim().toLowerCase();
            document.querySelectorAll('.email-template-row').forEach((row) => {
                const haystack = row.getAttribute('data-search') || '';
                row.style.display = haystack.includes(term) ? '' : 'none';
            });
        });
    }

    const modalPreviewEmail = document.getElementById('modalPreviewEmail');
    if (modalPreviewEmail) {
        modalPreviewEmail.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            document.getElementById('previewSubject').textContent = button.getAttribute('data-subject') || 'Vista previa';
            document.getElementById('previewDesc').textContent = button.getAttribute('data-desc') || '';
            document.getElementById('previewHtml').innerHTML = button.getAttribute('data-html') || '<p class="text-muted mb-0">Sin contenido.</p>';
        });
    }
</script>
