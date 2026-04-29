<?php
require 'includes/header.php';
require_once __DIR__ . '/../api/include/DbHandler.php';

$db = new DbHandler();
$templateId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$template = $templateId > 0 ? $db->getEmailTemplateByIdAdmin($templateId) : null;

if ($templateId > 0 && !$template) {
    echo "<script>window.location.href='email.php'</script>";
    exit;
}

$formValues = array(
    'subject' => $template['subject'] ?? '',
    'descripcion' => $template['descripcion'] ?? '',
    'html' => $template['html'] ?? ''
);
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $templateId = (int)($_POST['id'] ?? 0);
    $formValues['subject'] = trim($_POST['subject'] ?? '');
    $formValues['descripcion'] = trim($_POST['descripcion'] ?? '');
    $formValues['html'] = trim($_POST['html'] ?? '');

    $resultado = $db->saveEmailTemplateAdmin($templateId, $formValues['subject'], $formValues['descripcion'], $formValues['html']);
    $flash = array(
        'type' => $resultado['error'] ? 'danger' : 'success',
        'message' => $resultado['msg']
    );

    if (!$resultado['error']) {
        $templateId = (int)($resultado['id'] ?? $templateId);
        $template = $db->getEmailTemplateByIdAdmin($templateId);
        if ($template) {
            $formValues = array(
                'subject' => $template['subject'],
                'descripcion' => $template['descripcion'],
                'html' => $template['html']
            );
        }
    }
}
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css">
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

    .composer-shell {
        background: linear-gradient(180deg, #f4f7fb 0%, #edf3f8 100%);
        border: 1px solid #e2e8f0;
        border-radius: 28px;
        padding: 24px;
    }

    .composer-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1d4d72 55%, #c36d15 100%);
        border-radius: 24px;
        padding: 28px;
        color: #fff;
    }

    .composer-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 24px;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.05);
    }

    .composer-input {
        border-radius: 16px;
        min-height: 52px;
        border: 1px solid #dbe4ee;
    }

    #editorEmail {
        min-height: 380px;
        background: #fff;
        border-radius: 0 0 20px 20px;
    }

    #toolbarEmail {
        border-radius: 20px 20px 0 0;
        background: #f8fafc;
        border-color: #dbe4ee;
    }

    .var-chip {
        display: inline-flex;
        align-items: center;
        border: 1px solid #dbe4ee;
        background: #fff;
        color: #334155;
        border-radius: 999px;
        padding: 8px 12px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
</style>

<div class="container-fluid">
    <div class="page-title-box">
        <div class="page-title-right">
            <ol class="breadcrumb m-0">
                <li class="breadcrumb-item"><a href="javascript:void(0);">ARMORCAR</a></li>
                <li class="breadcrumb-item"><a href="email.php">E-mails</a></li>
                <li class="breadcrumb-item active"><?php echo $template ? 'Editar' : 'Crear'; ?></li>
            </ol>
        </div>
        <h4 class="page-title"><?php echo $template ? 'Editar E-mail' : 'Crear E-mail'; ?></h4>
    </div>

    <div class="email-nav">
        <a href="crear_email.php" class="email-nav-link active"><i class="ri-add-line"></i> Crear E-mail</a>
        <a href="email.php" class="email-nav-link"><i class="ri-mail-open-line"></i> Ver E-mails</a>
        <a href="default_email.php" class="email-nav-link"><i class="ri-user-shared-line"></i> Defaults</a>
        <a href="headerFooter.php" class="email-nav-link"><i class="ri-settings-3-line"></i> Configurar E-mail</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="composer-shell">
        <div class="composer-hero mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <span class="badge badge-soft-light mb-3"><?php echo $template ? 'Plantilla existente' : 'Nueva plantilla'; ?></span>
                    <h2 class="text-white mb-2"><?php echo $template ? 'Actualiza la plantilla seleccionada' : 'Crea una plantilla reutilizable para Armorcar'; ?></h2>
                    <p class="text-white-50 mb-0">Usa variables dinamicas como <code>{{nombre}}</code>, <code>{{placa}}</code> o <code>{{url_reset}}</code> para personalizar cada envio.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="email.php" class="btn btn-light rounded-pill px-4">
                        <i class="ri-arrow-left-line me-1"></i> Volver al listado
                    </a>
                </div>
            </div>
        </div>

        <form method="post" id="frmEmail">
            <input type="hidden" name="id" value="<?php echo (int)$templateId; ?>">

            <div class="row g-4">
                <div class="col-xl-8">
                    <div class="composer-card p-3 p-lg-4 h-100">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Asunto</label>
                                <input type="text" name="subject" id="inpSubject" class="form-control composer-input" value="<?php echo htmlspecialchars($formValues['subject'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ej. Recuperacion de contrasena" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Descripcion</label>
                                <input type="text" name="descripcion" id="inpDesc" class="form-control composer-input" value="<?php echo htmlspecialchars($formValues['descripcion'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Describe el uso interno de esta plantilla" required>
                            </div>
                        </div>

                        <label class="form-label fw-semibold">Contenido del correo</label>
                        <div id="toolbarEmail">
                            <span class="ql-formats">
                                <select class="ql-header">
                                    <option selected></option>
                                    <option value="1"></option>
                                    <option value="2"></option>
                                </select>
                            </span>
                            <span class="ql-formats">
                                <button class="ql-bold"></button>
                                <button class="ql-italic"></button>
                                <button class="ql-underline"></button>
                                <button class="ql-link"></button>
                            </span>
                            <span class="ql-formats">
                                <button class="ql-list" value="ordered"></button>
                                <button class="ql-list" value="bullet"></button>
                                <button class="ql-blockquote"></button>
                            </span>
                            <span class="ql-formats">
                                <button class="ql-clean"></button>
                            </span>
                        </div>
                        <div id="editorEmail"></div>
                        <textarea name="html" id="htmlHidden" class="d-none"></textarea>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="composer-card p-3 p-lg-4 mb-4">
                        <h5 class="mb-3">Variables sugeridas</h5>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach (array('{{nombre}}', '{{correo}}', '{{placa}}', '{{marca}}', '{{modelo}}', '{{fecha}}', '{{hora}}', '{{motivo}}', '{{url_portal}}', '{{url_reset}}', '{{estado}}', '{{observacion}}') as $variable): ?>
                                <button type="button" class="var-chip js-insert-var" data-value="<?php echo $variable; ?>"><?php echo $variable; ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="composer-card p-3 p-lg-4">
                        <h5 class="mb-2">Publicacion</h5>
                        <p class="text-muted">Guarda la plantilla y luego asignala a un evento desde <strong>Configurar E-mail</strong>.</p>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg rounded-pill">
                                <i class="ri-save-3-line me-1"></i> <?php echo $template ? 'Actualizar plantilla' : 'Guardar plantilla'; ?>
                            </button>
                            <a href="headerFooter.php" class="btn btn-light rounded-pill">Ir a Configurar E-mail</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js"></script>
<script>
    const initialHtml = <?php echo json_encode($formValues['html'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const quill = new Quill('#editorEmail', {
        theme: 'snow',
        modules: { toolbar: '#toolbarEmail' },
        placeholder: 'Escribe el contenido del correo...'
    });

    if (initialHtml) {
        quill.clipboard.dangerouslyPasteHTML(initialHtml);
    }

    const hiddenHtml = document.getElementById('htmlHidden');
    const formEmail = document.getElementById('frmEmail');

    formEmail.addEventListener('submit', function () {
        hiddenHtml.value = quill.root.innerHTML.trim();
    });

    document.querySelectorAll('.js-insert-var').forEach((btn) => {
        btn.addEventListener('click', function () {
            const value = this.getAttribute('data-value');
            const range = quill.getSelection(true);
            quill.insertText(range.index, value, 'user');
            quill.setSelection(range.index + value.length, 0, 'user');
        });
    });
</script>
