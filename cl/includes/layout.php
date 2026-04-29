<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function cl_render_portal_start(string $title, string $active, array $user, array $profile, array $counts = []): void
{
    $items = [
        'dashboard' => ['Resumen', 'index.php', (int) ($counts['dashboard'] ?? 1)],
        'vehiculos' => ['Vehiculos', 'vehiculos.php', (int) ($counts['vehiculos'] ?? 0)],
        'citas' => ['Citas', 'citas.php', (int) ($counts['citas'] ?? 0)],
        'proyectos' => ['Proyectos', 'proyectos.php', (int) ($counts['proyectos'] ?? 0)],
    ];
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo cl_escape($title); ?> | ARMORCAR</title>
    <link rel="stylesheet" href="assets/portal.css">
</head>
<body>
    <div class="portal-shell">
        <aside class="sidebar">
            <div class="brand-badge">
                <span class="logo-dot"></span>
                ARMORCAR CLIENT
            </div>

            <div class="sidebar-card">
                <small>Cliente</small>
                <strong><?php echo cl_escape((string) ($profile['nombre'] ?? $user['cliente_nombre'] ?? 'Cliente')); ?></strong>
                <div class="sidebar-contact">
                    <div><?php echo cl_escape((string) ($user['email'] ?? '')); ?></div>
                    <div><?php echo cl_escape((string) ($profile['telefono'] ?? $profile['celular'] ?? '')); ?></div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <?php foreach ($items as $key => [$label, $href, $count]): ?>
                    <a class="<?php echo $active === $key ? 'active' : ''; ?>" href="<?php echo cl_escape($href); ?>">
                        <span><?php echo cl_escape($label); ?></span>
                        <span><?php echo $count; ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-card sidebar-footer-card">
                <small>Acceso</small>
                <div class="sidebar-actions">
                    <a class="btn btn-secondary" href="logout.php">Cerrar sesion</a>
                </div>
            </div>
        </aside>

        <main class="main-content">
    <?php
}

function cl_render_page_header(string $eyebrow, string $title, string $description, array $actions = []): void
{
    ?>
    <section class="page-header">
        <div>
            <span class="page-eyebrow"><?php echo cl_escape($eyebrow); ?></span>
            <h1><?php echo cl_escape($title); ?></h1>
            <p><?php echo cl_escape($description); ?></p>
        </div>
        <?php if ($actions !== []): ?>
            <div class="header-actions">
                <?php foreach ($actions as $action): ?>
                    <a class="btn <?php echo cl_escape((string) ($action['class'] ?? 'btn-secondary')); ?>" href="<?php echo cl_escape((string) ($action['href'] ?? '#')); ?>">
                        <?php echo cl_escape((string) ($action['label'] ?? 'Abrir')); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
}

function cl_render_portal_end(): void
{
    ?>
        </main>
    </div>
</body>
</html>
    <?php
}
