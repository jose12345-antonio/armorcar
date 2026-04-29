<?php
declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$errorMessage = '';
$successMessage = '';
$fileMeta = null;
$comparisonRows = [];
$assignedVehicleRows = [];
$similarClientRows = [];
$summary = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_FILES['excel_file'])) {
            throw new RuntimeException('No se recibio ningun archivo.');
        }

        $upload = $_FILES['excel_file'];
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(getUploadErrorMessage((int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE)));
        }

        $originalName = (string) ($upload['name'] ?? 'archivo');
        $tmpName = (string) ($upload['tmp_name'] ?? '');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($extension, ['xlsx', 'csv'], true)) {
            throw new RuntimeException('Solo se permiten archivos .xlsx o .csv.');
        }

        if ($extension === 'xlsx') {
            [$headers, $rows] = parseXlsxFile($tmpName);
        } else {
            [$headers, $rows] = parseCsvFile($tmpName);
        }

        $fileMeta = [
            'name' => $originalName,
            'extension' => strtoupper($extension),
            'rows' => count($rows),
            'columns' => count($headers),
        ];

        [$comparisonRows, $assignedVehicleRows, $similarClientRows, $summary] = compareExcelClientsAgainstDatabase($headers, $rows);
        $successMessage = 'Archivo analizado correctamente.';
    } catch (Throwable $e) {
        $errorMessage = $e->getMessage();
    }
}

function getUploadErrorMessage(int $errorCode): string
{
    $messages = [
        UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamano permitido por el servidor.',
        UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamano permitido por el formulario.',
        UPLOAD_ERR_PARTIAL => 'El archivo se subio parcialmente.',
        UPLOAD_ERR_NO_FILE => 'Debes seleccionar un archivo.',
        UPLOAD_ERR_NO_TMP_DIR => 'No existe directorio temporal para la carga.',
        UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en disco.',
        UPLOAD_ERR_EXTENSION => 'La carga fue detenida por una extension del servidor.',
    ];

    return $messages[$errorCode] ?? 'Ocurrio un error desconocido al subir el archivo.';
}

function parseCsvFile(string $path): array
{
    $handle = fopen($path, 'rb');
    if ($handle === false) {
        throw new RuntimeException('No se pudo abrir el archivo CSV.');
    }

    $rows = [];
    $headers = [];
    $line = 0;

    while (($data = fgetcsv($handle, 0, ',')) !== false) {
        $line++;
        $data = normalizeRowValues($data);

        if ($line === 1) {
            $headers = buildHeaders($data);
            continue;
        }

        if (isEmptyRow($data)) {
            continue;
        }

        $rows[] = fitRowToHeaders($data, count($headers));
    }

    fclose($handle);

    if ($headers === []) {
        throw new RuntimeException('El archivo CSV no contiene datos legibles.');
    }

    return [$headers, $rows];
}

function parseXlsxFile(string $path): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('ZipArchive no esta disponible en este servidor PHP.');
    }

    $zip = new ZipArchive();
    $result = $zip->open($path);
    if ($result !== true) {
        throw new RuntimeException('No se pudo abrir el archivo XLSX.');
    }

    $sharedStrings = readSharedStrings($zip);
    $sheetPath = detectFirstWorksheetPath($zip);
    $sheetXml = $zip->getFromName($sheetPath);

    if ($sheetXml === false) {
        $zip->close();
        throw new RuntimeException('No se encontro la hoja principal dentro del XLSX.');
    }

    $xml = simplexml_load_string($sheetXml);
    if ($xml === false || !isset($xml->sheetData)) {
        $zip->close();
        throw new RuntimeException('No se pudo interpretar la hoja del archivo XLSX.');
    }

    $rawRows = [];
    $maxColumns = 0;

    foreach ($xml->sheetData->row as $rowNode) {
        $row = [];
        foreach ($rowNode->c as $cellNode) {
            $cellRef = (string) $cellNode['r'];
            $columnIndex = getColumnIndexFromReference($cellRef);
            $row[$columnIndex] = readXlsxCellValue($cellNode, $sharedStrings);
        }

        if ($row === []) {
            continue;
        }

        ksort($row);
        $maxColumns = max($maxColumns, (int) max(array_keys($row)) + 1);
        $rawRows[] = $row;
    }

    $zip->close();

    if ($rawRows === []) {
        throw new RuntimeException('El archivo XLSX no contiene filas legibles.');
    }

    $normalizedRows = [];
    foreach ($rawRows as $row) {
        $line = array_fill(0, $maxColumns, '');
        foreach ($row as $index => $value) {
            $line[$index] = $value;
        }
        $normalizedRows[] = normalizeRowValues($line);
    }

    $headers = buildHeaders($normalizedRows[0]);
    $rows = [];

    for ($i = 1, $len = count($normalizedRows); $i < $len; $i++) {
        if (isEmptyRow($normalizedRows[$i])) {
            continue;
        }
        $rows[] = fitRowToHeaders($normalizedRows[$i], count($headers));
    }

    return [$headers, $rows];
}

function readSharedStrings(ZipArchive $zip): array
{
    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($sharedXml === false) {
        return [];
    }

    $xml = simplexml_load_string($sharedXml);
    if ($xml === false) {
        return [];
    }

    $strings = [];
    foreach ($xml->si as $item) {
        if (isset($item->t)) {
            $strings[] = trim((string) $item->t);
            continue;
        }

        $text = '';
        foreach ($item->r as $run) {
            $text .= (string) $run->t;
        }
        $strings[] = trim($text);
    }

    return $strings;
}

function detectFirstWorksheetPath(ZipArchive $zip): string
{
    $workbookRels = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if ($workbookRels === false) {
        return 'xl/worksheets/sheet1.xml';
    }

    $xml = simplexml_load_string($workbookRels);
    if ($xml === false) {
        return 'xl/worksheets/sheet1.xml';
    }

    foreach ($xml->Relationship as $relationship) {
        $type = (string) $relationship['Type'];
        if (substr($type, -10) === '/worksheet') {
            $target = (string) $relationship['Target'];
            return strpos($target, 'xl/') === 0 ? $target : 'xl/' . ltrim($target, '/');
        }
    }

    return 'xl/worksheets/sheet1.xml';
}

function getColumnIndexFromReference(string $reference): int
{
    $letters = preg_replace('/[^A-Z]/', '', strtoupper($reference));
    $index = 0;

    for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
        $index = ($index * 26) + (ord($letters[$i]) - 64);
    }

    return max(0, $index - 1);
}

function readXlsxCellValue(SimpleXMLElement $cellNode, array $sharedStrings): string
{
    $type = (string) $cellNode['t'];

    if ($type === 'inlineStr') {
        return trim((string) ($cellNode->is->t ?? ''));
    }

    if (!isset($cellNode->v)) {
        return '';
    }

    $value = (string) $cellNode->v;

    if ($type === 's') {
        $index = (int) $value;
        return isset($sharedStrings[$index]) ? (string) $sharedStrings[$index] : '';
    }

    if ($type === 'b') {
        return $value === '1' ? 'TRUE' : 'FALSE';
    }

    return trim($value);
}

function buildHeaders(array $headerRow): array
{
    $headers = [];
    foreach ($headerRow as $index => $value) {
        $label = trim((string) $value);
        $headers[] = $label !== '' ? $label : 'Columna ' . ($index + 1);
    }
    return $headers;
}

function normalizeRowValues(array $row): array
{
    return array_map(static function ($value): string {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'TRUE' : 'FALSE';
        }
        return is_scalar($value) ? trim((string) $value) : '';
    }, $row);
}

function fitRowToHeaders(array $row, int $headerCount): array
{
    $row = array_values($row);
    $currentCount = count($row);

    if ($currentCount < $headerCount) {
        $row = array_pad($row, $headerCount, '');
    } elseif ($currentCount > $headerCount) {
        $row = array_slice($row, 0, $headerCount);
    }

    return $row;
}

function isEmptyRow(array $row): bool
{
    foreach ($row as $value) {
        if (trim((string) $value) !== '') {
            return false;
        }
    }
    return true;
}

function canonicalText(string $value): string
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
    } else {
        $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if (is_string($transliterated) && $transliterated !== '') {
            $value = $transliterated;
        }
    }

    $value = strtoupper($value);
    $value = preg_replace('/[^A-Z0-9]+/', ' ', $value) ?? $value;
    return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
}

function normalizeHeaderName(string $value): string
{
    return strtoupper(trim(canonicalText($value)));
}

function buildHeaderIndexMap(array $headers): array
{
    $map = [];
    $aliases = [
        'CODIGO ARMORCAR' => 'CODIGO',
        'CODIGO DE ARMORCAR' => 'CODIGO',
        'CODIGO' => 'CODIGO',
        'PROPIETARIO' => 'PROPIETARIO',
        'NOMBRE PROPIETARIO' => 'PROPIETARIO',
        'PLACA' => 'PLACA',
    ];

    foreach ($headers as $index => $header) {
        $normalized = normalizeHeaderName((string) $header);
        if ($normalized === '') {
            continue;
        }

        $map[$normalized] = $index;
        if (isset($aliases[$normalized])) {
            $map[$aliases[$normalized]] = $index;
        }
    }

    return $map;
}

function getLiveDbConnection(): mysqli
{
    require_once __DIR__ . '/api/include/DbConnect.php';
    $db = new DbConnect();
    return $db->connect();
}

function loadClientRegistry(mysqli $conn): array
{
    $registry = [];
    $result = $conn->query("SELECT id_cliente, nombre FROM clientes WHERE nombre IS NOT NULL AND nombre <> '' AND estado = 'A'");
    if ($result === false) {
        return $registry;
    }

    while ($row = $result->fetch_assoc()) {
        $name = trim((string) ($row['nombre'] ?? ''));
        $key = canonicalText($name);
        if ($key === '') {
            continue;
        }

        $registry[$key][] = [
            'id_cliente' => (int) ($row['id_cliente'] ?? 0),
            'nombre' => $name,
            'key' => $key,
        ];
    }

    return $registry;
}

function loadOwnerVehicleAssignments(mysqli $conn): array
{
    $assignments = [];
    $sql = "SELECT v.id_vehiculo, v.id_cliente, v.codigo_armorcar, v.placa, c.nombre AS cliente
        FROM vehiculos v
        INNER JOIN clientes c ON c.id_cliente = v.id_cliente
        WHERE c.estado = 'A'";
    $result = $conn->query($sql);
    if ($result === false) {
        return $assignments;
    }

    while ($row = $result->fetch_assoc()) {
        $ownerName = trim((string) ($row['cliente'] ?? ''));
        $ownerKey = canonicalText($ownerName);
        if ($ownerKey === '') {
            continue;
        }

        $assignments[$ownerKey][] = [
            'id_vehiculo' => (int) ($row['id_vehiculo'] ?? 0),
            'id_cliente' => (int) ($row['id_cliente'] ?? 0),
            'cliente' => $ownerName,
            'codigo' => trim((string) ($row['codigo_armorcar'] ?? '')),
            'placa' => trim((string) ($row['placa'] ?? '')),
        ];
    }

    return $assignments;
}

function compareExcelClientsAgainstDatabase(array $headers, array $rows): array
{
    $headerMap = buildHeaderIndexMap($headers);
    $ownerIndex = $headerMap['PROPIETARIO'] ?? null;
    $codeIndex = $headerMap['CODIGO'] ?? null;
    $plateIndex = $headerMap['PLACA'] ?? null;

    if ($ownerIndex === null) {
        throw new RuntimeException('El Excel debe contener la columna Propietario.');
    }

    $conn = getLiveDbConnection();
    $clientRegistry = loadClientRegistry($conn);
    $ownerAssignments = loadOwnerVehicleAssignments($conn);
    $flatClients = [];
    foreach ($clientRegistry as $group) {
        foreach ($group as $client) {
            $flatClients[] = $client;
        }
    }

    $ownersFromExcel = [];
    foreach ($rows as $rowNumber => $row) {
        $owner = trim((string) ($row[$ownerIndex] ?? ''));
        $code = $codeIndex !== null ? trim((string) ($row[$codeIndex] ?? '')) : '';
        $plate = $plateIndex !== null ? trim((string) ($row[$plateIndex] ?? '')) : '';
        $ownerKey = canonicalText($owner);

        if ($ownerKey === '') {
            continue;
        }

        if (!isset($ownersFromExcel[$ownerKey])) {
            $ownersFromExcel[$ownerKey] = [
                'row_number' => $rowNumber + 2,
                'propietario_excel' => $owner,
                'codigos_excel' => [],
                'placas_excel' => [],
            ];
        }

        if ($code !== '' && !in_array($code, $ownersFromExcel[$ownerKey]['codigos_excel'], true)) {
            $ownersFromExcel[$ownerKey]['codigos_excel'][] = $code;
        }
        if ($plate !== '' && !in_array($plate, $ownersFromExcel[$ownerKey]['placas_excel'], true)) {
            $ownersFromExcel[$ownerKey]['placas_excel'][] = $plate;
        }
    }

    $comparisonRows = [];
    $assignedRows = [];
    $similarClientRows = [];
    $summary = [
        'processed' => count($ownersFromExcel),
        'registered_clients' => 0,
        'unregistered_clients' => 0,
        'clients_with_all_codes' => 0,
        'clients_missing_codes' => 0,
        'assigned_vehicles' => 0,
        'client_similarities' => 0,
    ];

    foreach ($ownersFromExcel as $ownerKey => $item) {
        $clients = $clientRegistry[$ownerKey] ?? [];
        $assignments = $ownerAssignments[$ownerKey] ?? [];
        $dbCodes = [];
        foreach ($assignments as $assignment) {
            $assignmentCode = trim((string) ($assignment['codigo'] ?? ''));
            if ($assignmentCode !== '') {
                $dbCodes[canonicalText($assignmentCode)] = $assignmentCode;
            }
        }

        $missingCodes = [];
        $foundCodes = [];
        foreach ($item['codigos_excel'] as $excelCode) {
            if (isset($dbCodes[canonicalText($excelCode)])) {
                $foundCodes[] = $excelCode;
            } else {
                $missingCodes[] = $excelCode;
            }
        }

        $isRegistered = $clients !== [];
        $status = 'cliente_no_registrado';
        $statusLabel = 'Cliente no registrado';

        if ($isRegistered) {
            $summary['registered_clients']++;
            if ($item['codigos_excel'] === []) {
                $status = 'cliente_registrado_sin_codigo_excel';
                $statusLabel = 'Cliente registrado, sin codigo en Excel';
            } elseif ($missingCodes === []) {
                $status = 'cliente_registrado_con_codigos';
                $statusLabel = 'Cliente registrado con todos sus codigos';
                $summary['clients_with_all_codes']++;
            } else {
                $status = 'cliente_registrado_codigos_faltantes';
                $statusLabel = 'Cliente registrado, pero le faltan codigos';
                $summary['clients_missing_codes']++;
            }
        } else {
            $summary['unregistered_clients']++;
        }

        foreach ($assignments as $assignment) {
            $assignedRows[] = [
                'row_number' => (int) $item['row_number'],
                'propietario_excel' => (string) $item['propietario_excel'],
                'id_cliente' => (int) ($assignment['id_cliente'] ?? 0),
                'codigo' => (string) ($assignment['codigo'] ?? ''),
                'placa' => (string) ($assignment['placa'] ?? ''),
            ];
            $summary['assigned_vehicles']++;
        }

        $comparisonRows[] = [
            'row_number' => (int) $item['row_number'],
            'propietario_excel' => (string) $item['propietario_excel'],
            'codigos_excel' => $item['codigos_excel'],
            'placas_excel' => $item['placas_excel'],
            'status' => $status,
            'status_label' => $statusLabel,
            'registered_clients' => $clients,
            'found_codes' => $foundCodes,
            'missing_codes' => $missingCodes,
            'assigned_vehicles' => $assignments,
        ];

        if (!$isRegistered) {
            $similarClients = findSimilarClients($item['propietario_excel'], $flatClients, 60.0, 5);
            if ($similarClients !== []) {
                $summary['client_similarities']++;
                $similarClientRows[] = [
                    'row_number' => (int) $item['row_number'],
                    'propietario_excel' => (string) $item['propietario_excel'],
                    'codigo_excel' => implode(', ', $item['codigos_excel']),
                    'clientes_parecidos' => $similarClients,
                ];
            }
        }
    }

    usort($assignedRows, static function (array $a, array $b): int {
        return strcmp($a['propietario_excel'], $b['propietario_excel']) ?: strcmp($a['codigo'], $b['codigo']);
    });

    return [$comparisonRows, $assignedRows, $similarClientRows, $summary];
}

function findSimilarClients(string $owner, array $clientNames, float $minimumPercent, int $limit): array
{
    $ownerKey = canonicalText($owner);
    if ($ownerKey === '') {
        return [];
    }

    $matches = [];
    foreach ($clientNames as $client) {
        $clientKey = (string) ($client['key'] ?? '');
        if ($clientKey === '') {
            continue;
        }

        similar_text($ownerKey, $clientKey, $percent);
        if ($percent < $minimumPercent) {
            continue;
        }

        $matches[] = [
            'id_cliente' => (int) ($client['id_cliente'] ?? 0),
            'nombre' => (string) ($client['nombre'] ?? ''),
            'percent' => round($percent, 2),
        ];
    }

    usort($matches, static function (array $a, array $b): int {
        return ($b['percent'] <=> $a['percent']) ?: strcmp($a['nombre'], $b['nombre']);
    });

    return array_slice($matches, 0, $limit);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Excel Preview 1 | ARMORCAR</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #1f2937;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 20px 48px;
        }
        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
            padding: 24px;
            margin-bottom: 24px;
        }
        h1, h2 {
            margin-top: 0;
        }
        .field {
            margin-bottom: 16px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
        }
        input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #fff;
            box-sizing: border-box;
        }
        .button {
            border: 0;
            border-radius: 10px;
            background: #c36d15;
            color: #fff;
            padding: 12px 18px;
            font-weight: 700;
            cursor: pointer;
        }
        .alert {
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 16px;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }
        .alert-success {
            background: #dcfce7;
            color: #166534;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
        }
        .meta-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px;
        }
        .meta-label {
            display: block;
            font-size: 12px;
            color: #64748b;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .meta-value {
            font-size: 20px;
            font-weight: 700;
        }
        .table-wrap {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }
        th {
            background: #f8fafc;
            font-size: 13px;
        }
        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }
        .status-ok {
            background: #dcfce7;
            color: #166534;
        }
        .status-warn {
            background: #fef3c7;
            color: #92400e;
        }
        .status-no {
            background: #fee2e2;
            color: #991b1b;
        }
        .stack div {
            margin-bottom: 6px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Excel Preview 1</h1>
            <p>Sube un Excel con las columnas <strong>Propietario</strong> y <strong>Codigo</strong> para comparar contra la base de datos de ARMORCAR.</p>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
                <div class="field">
                    <label for="excel_file">Archivo Excel o CSV</label>
                    <input id="excel_file" name="excel_file" type="file" accept=".xlsx,.csv" required>
                </div>
                <button class="button" type="submit">Analizar archivo</button>
            </form>
        </div>

        <?php if ($fileMeta !== null): ?>
            <div class="card">
                <h2>Resumen del archivo</h2>
                <div class="meta-grid">
                    <div class="meta-item">
                        <span class="meta-label">Archivo</span>
                        <span class="meta-value"><?php echo htmlspecialchars((string) $fileMeta['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Formato</span>
                        <span class="meta-value"><?php echo htmlspecialchars((string) $fileMeta['extension'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Filas</span>
                        <span class="meta-value"><?php echo (int) $fileMeta['rows']; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Columnas</span>
                        <span class="meta-value"><?php echo (int) $fileMeta['columns']; ?></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($summary !== null): ?>
            <div class="card">
                <h2>Resumen de comparacion</h2>
                <div class="meta-grid">
                    <div class="meta-item">
                        <span class="meta-label">Clientes del Excel</span>
                        <span class="meta-value"><?php echo (int) $summary['processed']; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Clientes registrados</span>
                        <span class="meta-value"><?php echo (int) $summary['registered_clients']; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Clientes no registrados</span>
                        <span class="meta-value"><?php echo (int) $summary['unregistered_clients']; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Con todos sus codigos</span>
                        <span class="meta-value"><?php echo (int) $summary['clients_with_all_codes']; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Con codigos faltantes</span>
                        <span class="meta-value"><?php echo (int) $summary['clients_missing_codes']; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Vehiculos asignados</span>
                        <span class="meta-value"><?php echo (int) $summary['assigned_vehicles']; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Clientes parecidos</span>
                        <span class="meta-value"><?php echo (int) $summary['client_similarities']; ?></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($comparisonRows !== []): ?>
            <div class="card">
                <h2>Clientes del Excel vs base de datos</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Fila Excel</th>
                                <th>Propietario Excel</th>
                                <th>Clientes registrados</th>
                                <th>Codigos Excel</th>
                                <th>Codigos encontrados</th>
                                <th>Codigos faltantes</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($comparisonRows as $item): ?>
                                <tr>
                                    <td><?php echo (int) $item['row_number']; ?></td>
                                    <td><?php echo htmlspecialchars((string) $item['propietario_excel'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="stack">
                                        <?php if (($item['registered_clients'] ?? []) !== []): ?>
                                            <?php foreach ($item['registered_clients'] as $client): ?>
                                                <div>#<?php echo (int) $client['id_cliente']; ?> | <?php echo htmlspecialchars((string) $client['nombre'], ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div>No registrado</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="stack">
                                        <?php if (($item['codigos_excel'] ?? []) !== []): ?>
                                            <?php foreach ($item['codigos_excel'] as $code): ?>
                                                <div><?php echo htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div>Sin codigo en Excel</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="stack">
                                        <?php if (($item['found_codes'] ?? []) !== []): ?>
                                            <?php foreach ($item['found_codes'] as $code): ?>
                                                <div><?php echo htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div>Sin codigos encontrados</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="stack">
                                        <?php if (($item['missing_codes'] ?? []) !== []): ?>
                                            <?php foreach ($item['missing_codes'] as $code): ?>
                                                <div><?php echo htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div>Todos cargados</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = 'status-no';
                                        if (($item['status'] ?? '') === 'cliente_registrado_con_codigos') {
                                            $statusClass = 'status-ok';
                                        } elseif (($item['status'] ?? '') === 'cliente_registrado_sin_codigo_excel' || ($item['status'] ?? '') === 'cliente_registrado_codigos_faltantes') {
                                            $statusClass = 'status-warn';
                                        }
                                        ?>
                                        <span class="status <?php echo $statusClass; ?>">
                                            <?php echo htmlspecialchars((string) $item['status_label'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($assignedVehicleRows !== []): ?>
            <div class="card">
                <h2>Codigo y placa por propietario asignado</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Fila Excel</th>
                                <th>Propietario</th>
                                <th>ID Cliente</th>
                                <th>Codigo</th>
                                <th>Placa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignedVehicleRows as $item): ?>
                                <tr>
                                    <td><?php echo (int) $item['row_number']; ?></td>
                                    <td><?php echo htmlspecialchars((string) $item['propietario_excel'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo (int) $item['id_cliente']; ?></td>
                                    <td><?php echo htmlspecialchars((string) $item['codigo'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars((string) $item['placa'], ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($similarClientRows !== []): ?>
            <div class="card">
                <h2>Clientes parecidos para revisar</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Fila Excel</th>
                                <th>Propietario Excel</th>
                                <th>Codigos Excel</th>
                                <th>Clientes parecidos en base</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($similarClientRows as $item): ?>
                                <tr>
                                    <td><?php echo (int) $item['row_number']; ?></td>
                                    <td><?php echo htmlspecialchars((string) $item['propietario_excel'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars((string) $item['codigo_excel'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="stack">
                                        <?php foreach (($item['clientes_parecidos'] ?? []) as $client): ?>
                                            <div>#<?php echo (int) $client['id_cliente']; ?> | <?php echo htmlspecialchars((string) $client['nombre'], ENT_QUOTES, 'UTF-8'); ?> | <?php echo htmlspecialchars((string) $client['percent'], ENT_QUOTES, 'UTF-8'); ?>%</div>
                                        <?php endforeach; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
