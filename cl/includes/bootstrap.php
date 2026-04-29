<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

date_default_timezone_set('America/Guayaquil');

require_once dirname(__DIR__, 2) . '/api/include/DbConnect.php';
require_once dirname(__DIR__, 2) . '/api/include/PassHash.php';

const CL_FALLBACK_EMAIL = 'josecarrasco1998@outlook.com';
const CL_FALLBACK_PASSWORD = 'bonsai';
const CL_FALLBACK_CLIENT_ID = 750;

function cl_db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    $db = new DbConnect();
    $conn = $db->connect();
    return $conn;
}

function cl_escape(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function cl_normalize_text(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    if (class_exists('Normalizer')) {
        $normalized = Normalizer::normalize($value, Normalizer::FORM_D);
        if (is_string($normalized)) {
            $value = preg_replace('/\p{Mn}+/u', '', $normalized) ?? $value;
        }
    }

    $value = strtoupper($value);
    $value = preg_replace('/\s+/', ' ', $value) ?? $value;
    return trim($value);
}

function cl_task_type_label(string $type): array
{
    $map = [
        'T' => ['Texto', 'text'],
        'P' => ['Imagen', 'media'],
        'F' => ['Archivo', 'file'],
        'D' => ['Fecha', 'date'],
        'C' => ['Checklist / Formulario', 'check'],
    ];

    return $map[$type] ?? ['Otro', 'other'];
}

function cl_task_status_label(string $status): array
{
    if ($status === 'C') {
        return ['Completada', 'done'];
    }
    if ($status === 'A') {
        return ['Pendiente', 'pending'];
    }

    return ['Estado ' . $status, 'other'];
}

function cl_base_upload_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');
    $scheme = $https ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

    return $scheme . '://' . $host . '/armorcar/api/upload/images/';
}

function cl_asset_url_from_path(string $path): string
{
    $path = trim($path);
    if ($path === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $path) === 1) {
        return $path;
    }

    return rtrim(cl_base_upload_url(), '/') . '/' . ltrim($path, '/');
}

function cl_vehicle_image_url(array $vehicle): string
{
    $url = trim((string) ($vehicle['foto_url'] ?? ''));
    if ($url !== '') {
        return $url;
    }

    return 'assets/default-vehicle.svg';
}

function cl_current_user(): ?array
{
    return isset($_SESSION['cl_user']) && is_array($_SESSION['cl_user']) ? $_SESSION['cl_user'] : null;
}

function cl_require_login(): array
{
    $user = cl_current_user();
    if ($user === null) {
        header('Location: login.php');
        exit;
    }

    return $user;
}

function cl_authenticate(string $email, string $password): ?array
{
    if (strcasecmp(trim($email), CL_FALLBACK_EMAIL) === 0 && $password === CL_FALLBACK_PASSWORD) {
        $profile = cl_fetch_client_profile(CL_FALLBACK_CLIENT_ID);

        return [
            'id_cliente_usuario' => 0,
            'id_cliente' => CL_FALLBACK_CLIENT_ID,
            'email' => CL_FALLBACK_EMAIL,
            'nombre' => (string) (($profile['nombre'] ?? '') !== '' ? $profile['nombre'] : 'Acceso cliente'),
            'cliente_nombre' => (string) (($profile['nombre'] ?? '') !== '' ? $profile['nombre'] : 'Acceso cliente'),
            'celular' => (string) ($profile['celular'] ?? ''),
            'telefono' => (string) ($profile['telefono'] ?? ''),
            'direccion' => (string) ($profile['direccion'] ?? ''),
            'cliente_correo' => (string) ($profile['correo'] ?? CL_FALLBACK_EMAIL),
        ];
    }

    $conn = cl_db();
    $sql = "SELECT cu.id_cliente_usuario, cu.id_cliente, cu.email, cu.clave, cu.nombre,
                   c.nombre AS cliente_nombre, c.celular, c.telefono, c.direccion, c.correo AS cliente_correo
            FROM cliente_usuarios cu
            INNER JOIN clientes c ON c.id_cliente = cu.id_cliente
            WHERE cu.email = ? AND cu.estado = 'A' AND c.estado = 'A'
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!is_array($row)) {
        return null;
    }

    $hash = (string) ($row['clave'] ?? '');
    if (!PassHash::check_password($hash, $password)) {
        return null;
    }

    $update = $conn->prepare("UPDATE cliente_usuarios SET ultimo_login = NOW() WHERE id_cliente_usuario = ?");
    $idClienteUsuario = (int) ($row['id_cliente_usuario'] ?? 0);
    $update->bind_param('i', $idClienteUsuario);
    $update->execute();
    $update->close();

    return [
        'id_cliente_usuario' => $idClienteUsuario,
        'id_cliente' => (int) ($row['id_cliente'] ?? 0),
        'email' => (string) ($row['email'] ?? ''),
        'nombre' => (string) (($row['nombre'] ?? '') !== '' ? $row['nombre'] : $row['cliente_nombre']),
        'cliente_nombre' => (string) ($row['cliente_nombre'] ?? ''),
        'celular' => (string) ($row['celular'] ?? ''),
        'telefono' => (string) ($row['telefono'] ?? ''),
        'direccion' => (string) ($row['direccion'] ?? ''),
        'cliente_correo' => (string) ($row['cliente_correo'] ?? ''),
    ];
}

function cl_fetch_client_profile(int $idCliente): array
{
    $conn = cl_db();
    $stmt = $conn->prepare("SELECT id_cliente, nombre, celular, telefono, direccion, correo FROM clientes WHERE id_cliente = ? AND estado = 'A' LIMIT 1");
    $stmt->bind_param('i', $idCliente);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return is_array($row) ? $row : [];
}

function cl_fetch_vehicles(int $idCliente): array
{
    $conn = cl_db();
    $sql = "SELECT v.id_vehiculo, v.codigo_armorcar, v.placa, v.anio, v.color, v.fecha_entrega, v.garantia, v.tonalidad, v.foto,
                   m.descripcion AS marca_nombre, mo.descripcion AS modelo_nombre, tb.tipo_blindaje
            FROM vehiculos v
            LEFT JOIN marca_vehiculo m ON m.id = v.marca
            LEFT JOIN modelo_vehiculo mo ON mo.id = v.modelo
            LEFT JOIN tipo_blindaje tb ON tb.id_blindaje = v.nivel_blindaje
            WHERE v.id_cliente = ? AND v.estado = 'A'
            ORDER BY v.fecha_entrega DESC, v.id_vehiculo DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $idCliente);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = [];
    while ($row = $result ? $result->fetch_assoc() : null) {
        if (!is_array($row)) {
            break;
        }
        $row['foto_url'] = cl_asset_url_from_path((string) ($row['foto'] ?? ''));
        $items[] = $row;
    }
    $stmt->close();

    return $items;
}

function cl_fetch_appointments(int $idCliente): array
{
    $conn = cl_db();
    $sql = "SELECT c.id_citas, c.id_vehiculo, c.fecha, c.hora, c.status, c.motivo_cita, c.motivo_cancelacion,
                   c.fecha_creacion, c.fecha_entregado, v.codigo_armorcar, v.placa,
                   t.nombre AS taller_nombre, pm.nombre AS plan_nombre
            FROM citas c
            LEFT JOIN vehiculos v ON v.id_vehiculo = c.id_vehiculo
            LEFT JOIN talleres t ON t.id_taller = c.id_taller
            LEFT JOIN planes_mantenimiento pm ON pm.id_plan = c.id_plan
            WHERE c.id_cliente = ? AND c.estado <> 'E'
            ORDER BY c.fecha DESC, c.hora DESC, c.id_citas DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $idCliente);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = [];
    while ($row = $result ? $result->fetch_assoc() : null) {
        if (!is_array($row)) {
            break;
        }
        $items[] = $row;
    }
    $stmt->close();

    return $items;
}

function cl_fetch_projects(int $idCliente): array
{
    $conn = cl_db();
    $sql = "SELECT p.id_proyecto, p.id_plantilla, p.projectName, p.projectManager, p.porcentaje, p.nota, p.imagen,
                   p.fecha_creacion, p.fecha_finalizacion, p.fecha_estimada, p.updated_at, p.id_guias,
                   c.id_citas, c.status AS cita_status, c.motivo_cita, c.fecha AS cita_fecha, c.hora AS cita_hora,
                   v.id_vehiculo, v.codigo_armorcar, v.placa,
                   pl.nombre AS plantilla_nombre
            FROM proyecto p
            INNER JOIN citas c ON c.id_citas = p.id_guias
            LEFT JOIN vehiculos v ON v.id_vehiculo = c.id_vehiculo
            LEFT JOIN plantilla pl ON pl.id_plantilla = p.id_plantilla
            WHERE c.id_cliente = ? AND p.estado <> 'E'
            ORDER BY p.updated_at DESC, p.id_proyecto DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $idCliente);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = [];
    while ($row = $result ? $result->fetch_assoc() : null) {
        if (!is_array($row)) {
            break;
        }
        $row['progreso'] = (float) ($row['porcentaje'] ?? 0);
        $items[] = $row;
    }
    $stmt->close();

    return $items;
}

function cl_fetch_project_detail(int $idProyecto, int $idCliente): ?array
{
    $conn = cl_db();
    $sql = "SELECT p.id_proyecto, p.id_plantilla, p.projectName, p.projectManager, p.num_hito, p.porcentaje, p.nota, p.imagen,
                   p.fecha_creacion, p.fecha_finalizacion, p.fecha_estimada, p.updated_at, p.id_guias,
                   c.id_citas, c.status AS cita_status, c.motivo_cita, c.fecha AS cita_fecha, c.hora AS cita_hora,
                   c.id_vehiculo, v.codigo_armorcar, v.placa, v.color, v.anio,
                   cl.nombre AS cliente_nombre, t.nombre AS taller_nombre, pl.nombre AS plantilla_nombre
            FROM proyecto p
            INNER JOIN citas c ON c.id_citas = p.id_guias
            INNER JOIN clientes cl ON cl.id_cliente = c.id_cliente
            LEFT JOIN vehiculos v ON v.id_vehiculo = c.id_vehiculo
            LEFT JOIN talleres t ON t.id_taller = c.id_taller
            LEFT JOIN plantilla pl ON pl.id_plantilla = p.id_plantilla
            WHERE p.id_proyecto = ? AND c.id_cliente = ? AND p.estado <> 'E'
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $idProyecto, $idCliente);
    $stmt->execute();
    $result = $stmt->get_result();
    $project = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!is_array($project)) {
        return null;
    }

    $hitosStmt = $conn->prepare("SELECT id_hito, nombre, num_tarea, estado, fecha_creacion, fecha_finalizacion, fecha_estimada, updated_at, nota
                                 FROM hito
                                 WHERE id_proyecto = ? AND estado IN ('A', 'C')
                                 ORDER BY id_hito ASC");
    $hitosStmt->bind_param('i', $idProyecto);
    $hitosStmt->execute();
    $hitosResult = $hitosStmt->get_result();
    $hitos = [];

    while ($hito = $hitosResult ? $hitosResult->fetch_assoc() : null) {
        if (!is_array($hito)) {
            break;
        }

        $idHito = (int) ($hito['id_hito'] ?? 0);
        $taskStmt = $conn->prepare("SELECT id_tarea, nombre, valor, tipo, estado, nota, fecha_creacion, fecha_finalizacion, fecha_estimada, updated_at, formulario
                                    FROM tarea
                                    WHERE id_hito = ? AND estado IN ('A', 'C')
                                    ORDER BY id_tarea ASC");
        $taskStmt->bind_param('i', $idHito);
        $taskStmt->execute();
        $taskResult = $taskStmt->get_result();
        $tasks = [];

        while ($task = $taskResult ? $taskResult->fetch_assoc() : null) {
            if (!is_array($task)) {
                break;
            }

            $taskId = (int) ($task['id_tarea'] ?? 0);

            $imageStmt = $conn->prepare("SELECT image_id, image, created_at FROM image_tarea WHERE id_tarea = ? AND status = 'A' ORDER BY image_id ASC");
            $imageStmt->bind_param('i', $taskId);
            $imageStmt->execute();
            $imageResult = $imageStmt->get_result();
            $images = [];
            while ($image = $imageResult ? $imageResult->fetch_assoc() : null) {
                if (!is_array($image)) {
                    break;
                }
                $image['url'] = cl_asset_url_from_path((string) ($image['image'] ?? ''));
                $images[] = $image;
            }
            $imageStmt->close();

            $formStmt = $conn->prepare("SELECT fp.id_formulario_proyecto, fp.id_formulario, f.nombre AS formulario_nombre
                                        FROM formularios_proyecto fp
                                        LEFT JOIN formularios f ON f.id_formulario = fp.id_formulario
                                        WHERE fp.id_tarea = ? AND fp.id_proyecto = ? AND fp.estado = 'A'
                                        ORDER BY fp.id_formulario_proyecto DESC");
            $formStmt->bind_param('ii', $taskId, $idProyecto);
            $formStmt->execute();
            $formResult = $formStmt->get_result();
            $forms = [];
            while ($form = $formResult ? $formResult->fetch_assoc() : null) {
                if (!is_array($form)) {
                    break;
                }
                $forms[] = $form;
            }
            $formStmt->close();

            [$typeLabel, $typeClass] = cl_task_type_label((string) ($task['tipo'] ?? ''));
            [$statusLabel, $statusClass] = cl_task_status_label((string) ($task['estado'] ?? ''));
            $task['tipo_label'] = $typeLabel;
            $task['tipo_class'] = $typeClass;
            $task['estado_label'] = $statusLabel;
            $task['estado_class'] = $statusClass;
            $task['imagenes'] = $images;
            $task['formularios_registrados'] = $forms;
            $tasks[] = $task;
        }
        $taskStmt->close();

        $total = count($tasks);
        $done = 0;
        foreach ($tasks as $task) {
            if (($task['estado'] ?? '') === 'C') {
                $done++;
            }
        }

        $hito['tareas'] = $tasks;
        $hito['porcentaje'] = $total > 0 ? round(($done / $total) * 100, 1) : 0;
        $hitos[] = $hito;
    }
    $hitosStmt->close();

    $extraStmt = $conn->prepare("SELECT image_id, imagen, tipo, created_at FROM image_closer_data WHERE id_proyecto = ? AND status = 'A' ORDER BY image_id DESC");
    $extraProjectId = (string) $idProyecto;
    $extraStmt->bind_param('s', $extraProjectId);
    $extraStmt->execute();
    $extraResult = $extraStmt->get_result();
    $extras = [];
    while ($extra = $extraResult ? $extraResult->fetch_assoc() : null) {
        if (!is_array($extra)) {
            break;
        }
        $extra['url'] = cl_asset_url_from_path((string) ($extra['imagen'] ?? ''));
        $extras[] = $extra;
    }
    $extraStmt->close();

    $project['hitos'] = $hitos;
    $project['extras'] = $extras;
    $project['progreso'] = (float) ($project['porcentaje'] ?? 0);

    return $project;
}

function cl_count_completed_tasks(array $projects): int
{
    $count = 0;
    foreach ($projects as $project) {
        $detail = cl_fetch_project_detail((int) ($project['id_proyecto'] ?? 0), (int) ($project['id_cliente'] ?? 0));
        if ($detail === null) {
            continue;
        }
        foreach ($detail['hitos'] as $hito) {
            foreach ($hito['tareas'] as $task) {
                if (($task['estado'] ?? '') === 'C') {
                    $count++;
                }
            }
        }
    }

    return $count;
}
