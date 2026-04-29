<?php
declare(strict_types=1);

/**
 * Simple Excel preview page.
 *
 * Supports:
 * - .xlsx files using ZipArchive + XML parsing
 * - .csv files using fgetcsv
 *
 * This page keeps processing self-contained to avoid adding external dependencies.
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$errorMessage = '';
$successMessage = '';
$tableHeaders = [];
$tableRows = [];
$fileMeta = null;
$entityImportRows = [];
$entityImportSummary = null;
$entityRegistrationSummary = null;
$entityImportNotes = [];
$existingCodeRows = [];
$existingCodeSummary = null;
$existingUpdateSummary = null;
$batchDefinitions = [];
$completedBatchIndexes = [];
$selectedBatchIndex = 0;
$verificationBatchSummary = null;
$verificationSelectedBatchIndex = 0;
$shareToken = '';
$shareUrl = '';
$shareMeta = null;
$requestedShareToken = trim((string) ($_GET['share'] ?? ''));

if ($requestedShareToken !== '') {
    try {
        $loadedShare = loadSharedPreviewState($requestedShareToken, getRequestClientIp());
        $state = is_array($loadedShare['state'] ?? null) ? $loadedShare['state'] : [];
        $shareToken = (string) ($loadedShare['token'] ?? '');
        $shareMeta = is_array($loadedShare['meta'] ?? null) ? $loadedShare['meta'] : null;
        applyPreviewState(
            $state,
            $tableHeaders,
            $tableRows,
            $fileMeta,
            $entityImportRows,
            $entityImportSummary,
            $entityRegistrationSummary,
            $entityImportNotes,
            $existingCodeRows,
            $existingCodeSummary,
            $existingUpdateSummary,
            $completedBatchIndexes,
            $selectedBatchIndex,
            $verificationBatchSummary,
            $verificationSelectedBatchIndex
        );
        $_SESSION['excel_preview_state'] = $state;
    } catch (Throwable $e) {
        $errorMessage = $e->getMessage();
    }
} elseif (isset($_SESSION['excel_preview_state']) && is_array($_SESSION['excel_preview_state'])) {
    applyPreviewState(
        $_SESSION['excel_preview_state'],
        $tableHeaders,
        $tableRows,
        $fileMeta,
        $entityImportRows,
        $entityImportSummary,
        $entityRegistrationSummary,
        $entityImportNotes,
        $existingCodeRows,
        $existingCodeSummary,
        $existingUpdateSummary,
        $completedBatchIndexes,
        $selectedBatchIndex,
        $verificationBatchSummary,
        $verificationSelectedBatchIndex
    );
}

if (isset($_SESSION['excel_preview_share']) && is_array($_SESSION['excel_preview_share'])) {
    $shareSession = $_SESSION['excel_preview_share'];
    $shareToken = (string) ($shareSession['token'] ?? $shareToken);
    $shareMeta = is_array($shareSession['meta'] ?? null) ? $shareSession['meta'] : $shareMeta;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = (string) ($_POST['action'] ?? 'upload_excel');

        if ($action === 'create_share_link') {
            if ($tableHeaders === [] && $tableRows === []) {
                throw new RuntimeException('Primero debes cargar un archivo antes de generar un link compartido.');
            }

            $accessMode = (string) ($_POST['share_access_mode'] ?? 'same_ip');
            if (!in_array($accessMode, ['same_ip', 'public'], true)) {
                $accessMode = 'same_ip';
            }

            $snapshot = buildPreviewStateSnapshot(
                $tableHeaders,
                $tableRows,
                $fileMeta,
                $entityImportRows,
                $entityImportSummary,
                $entityRegistrationSummary,
                $entityImportNotes,
                $existingCodeRows,
                $existingCodeSummary,
                $existingUpdateSummary,
                $completedBatchIndexes,
                $selectedBatchIndex,
                $verificationBatchSummary,
                $verificationSelectedBatchIndex
            );

            $sharePayload = saveSharedPreviewState($snapshot, [
                'access_mode' => $accessMode,
                'creator_ip' => getRequestClientIp(),
                'file_name' => (string) ($fileMeta['name'] ?? ''),
            ]);
            $shareToken = (string) ($sharePayload['token'] ?? '');
            $shareMeta = is_array($sharePayload['meta'] ?? null) ? $sharePayload['meta'] : null;
            $_SESSION['excel_preview_share'] = [
                'token' => $shareToken,
                'meta' => $shareMeta,
            ];
            $successMessage = 'Link compartido generado correctamente.';
        } elseif ($action === 'verify_batch') {
            if ($entityImportRows === []) {
                throw new RuntimeException('Primero debes cargar un Excel con codigos Armorcar para verificar.');
            }

            $verificationSelectedBatchIndex = max(0, (int) ($_POST['batch_index'] ?? 0));
            $verificationBatchSummary = verifyImportRowsByBatch($entityImportRows, $verificationSelectedBatchIndex, 100);
            $successMessage = 'Verificacion del lote completada.';
        } elseif ($action === 'register_batch') {
            if ($entityImportRows === []) {
                throw new RuntimeException('Primero debes cargar y preparar un Excel con datos de clientes, companias y vehiculos.');
            }

            $selectedBatchIndex = max(0, (int) ($_POST['batch_index'] ?? 0));
            $entityRegistrationSummary = registerEntitiesFromRows($entityImportRows, $selectedBatchIndex, 100);
            if (!in_array($selectedBatchIndex, $completedBatchIndexes, true)) {
                $completedBatchIndexes[] = $selectedBatchIndex;
                sort($completedBatchIndexes);
            }
            $successMessage = 'Registro del lote completado.';
        } elseif ($action === 'update_existing') {
            if ($existingCodeRows === []) {
                throw new RuntimeException('Primero debes cargar un Excel con codigos existentes para actualizar.');
            }

            $existingUpdateSummary = updateExistingCodeRows($existingCodeRows);
            $successMessage = 'Actualizacion de codigos existentes completada.';
        } else {
            if (!isset($_FILES['excel_file'])) {
                throw new RuntimeException('No se recibio ningun archivo.');
            }

            $upload = $_FILES['excel_file'];

            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException(getUploadErrorMessage((int) $upload['error']));
            }

            $originalName = (string) ($upload['name'] ?? 'archivo');
            $tmpName = (string) ($upload['tmp_name'] ?? '');
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

            if (!in_array($extension, ['xlsx', 'csv'], true)) {
                throw new RuntimeException('Solo se permiten archivos .xlsx o .csv.');
            }

            if ($extension === 'xlsx') {
                [$tableHeaders, $tableRows] = parseXlsxFile($tmpName);
            } else {
                [$tableHeaders, $tableRows] = parseCsvFile($tmpName);
            }

            $fileMeta = [
                'name' => $originalName,
                'extension' => strtoupper($extension),
                'rows' => count($tableRows),
                'columns' => count($tableHeaders),
            ];

            [$entityImportRows, $entityImportSummary, $entityImportNotes] = prepareEntityImportRows($tableHeaders, $tableRows);
            [$existingCodeRows, $existingCodeSummary] = prepareExistingCodeRows($entityImportRows);
            $entityRegistrationSummary = null;
            $existingUpdateSummary = null;
            $completedBatchIndexes = [];
            $selectedBatchIndex = 0;
            $verificationBatchSummary = null;
            $verificationSelectedBatchIndex = 0;
            $shareToken = '';
            $shareMeta = null;
            unset($_SESSION['excel_preview_share']);
            $successMessage = 'Archivo procesado correctamente.';
        }

        $batchDefinitions = buildBatchDefinitions($entityImportRows, 100);

        $_SESSION['excel_preview_state'] = buildPreviewStateSnapshot(
            $tableHeaders,
            $tableRows,
            $fileMeta,
            $entityImportRows,
            $entityImportSummary,
            $entityRegistrationSummary,
            $entityImportNotes,
            $existingCodeRows,
            $existingCodeSummary,
            $existingUpdateSummary,
            $completedBatchIndexes,
            $selectedBatchIndex,
            $verificationBatchSummary,
            $verificationSelectedBatchIndex
        );
    } catch (Throwable $e) {
        $errorMessage = $e->getMessage();
    }
}

if ($entityImportRows !== []) {
    $batchDefinitions = buildBatchDefinitions($entityImportRows, 100);
    $maxBatchIndex = max(0, count($batchDefinitions) - 1);
    if ($selectedBatchIndex > $maxBatchIndex) {
        $selectedBatchIndex = 0;
    }
    if ($verificationSelectedBatchIndex > $maxBatchIndex) {
        $verificationSelectedBatchIndex = 0;
    }
}

if ($shareToken !== '') {
    $shareUrl = buildShareUrl($shareToken);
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
            if (strpos($target, 'xl/') === 0) {
                return $target;
            }
            return 'xl/' . ltrim($target, '/');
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

        if (is_scalar($value)) {
            return trim((string) $value);
        }

        return '';
    }, $row);
}

function armorcarStrContains(string $haystack, string $needle): bool
{
    if ($needle === '') {
        return true;
    }

    return strpos($haystack, $needle) !== false;
}

function armorcarStrStartsWith(string $haystack, string $needle): bool
{
    if ($needle === '') {
        return true;
    }

    return substr($haystack, 0, strlen($needle)) === $needle;
}

function armorcarStrEndsWith(string $haystack, string $needle): bool
{
    if ($needle === '') {
        return true;
    }

    return substr($haystack, -strlen($needle)) === $needle;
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

function validateRowsAgainstDump(array $headers, array $rows, string $dumpPath): array
{
    if (!is_file($dumpPath)) {
        throw new RuntimeException('No se encontro el dump SQL requerido para hacer la validacion.');
    }

    $headerMap = buildHeaderIndexMap($headers);
    $codigoIndex = $headerMap['CODIGO'] ?? null;

    if ($codigoIndex === null) {
        throw new RuntimeException('El archivo debe contener la columna CODIGO o CODIGO ARMORCAR.');
    }

    $reference = loadReferenceDataFromDump($dumpPath);
    $vehicleMatches = [];

    foreach ($rows as $rowNumber => $row) {
        $codigo = $codigoIndex !== null ? trim((string) ($row[$codigoIndex] ?? '')) : '';
        $codigoMatch = findExactNormalizedMatch($codigo, $reference['codes']);

        if ($codigoMatch !== null) {
            $vehicleMatches[] = [
                'row_number' => $rowNumber + 2,
                'codigo' => $codigo,
                'codigo_match' => $codigoMatch['original'] ?? '',
            ];
        }
    }

    $summary = [
        'vehicle_rows' => count($vehicleMatches),
        'codigo' => count($vehicleMatches),
    ];

    return [$vehicleMatches, $summary];
}

function extractBrandModelRows(array $headers, array $rows): array
{
    $headerMap = buildHeaderIndexMap($headers);
    $brandModelIndex = $headerMap['MARCA_MODELO'] ?? null;
    $fechaEntregaIndex = $headerMap['FECHA_ENTREGA'] ?? null;
    $fechaContratoIndex = $headerMap['FECHA_CONTRATO'] ?? null;

    if ($brandModelIndex === null) {
        throw new RuntimeException('El archivo debe contener la columna marca-modelo.');
    }

    $items = [];
    $uniquePairs = [];

    foreach ($rows as $rowNumber => $row) {
        $brandModelText = trim((string) ($row[$brandModelIndex] ?? ''));
        if ($brandModelText === '') {
            continue;
        }

        [$brand, $model] = splitBrandAndModel($brandModelText);
        if ($brand === '' || $model === '') {
            continue;
        }

        $fechaEntrega = $fechaEntregaIndex !== null ? normalizeDateForDisplay((string) ($row[$fechaEntregaIndex] ?? '')) : '';
        $fechaContrato = $fechaContratoIndex !== null ? normalizeDateForDisplay((string) ($row[$fechaContratoIndex] ?? '')) : '';
        $pairKey = canonicalText($brand) . '|' . canonicalText($model);
        $uniquePairs[$pairKey] = true;

        $items[] = [
            'row_number' => $rowNumber + 2,
            'marca_modelo' => normalizeInlineText($brandModelText),
            'marca' => $brand,
            'modelo' => $model,
            'fecha_entrega' => $fechaEntrega,
            'fecha_contrato' => $fechaContrato,
        ];
    }

    return [$items, [
        'rows' => count($items),
        'unique_pairs' => count($uniquePairs),
    ]];
}

function buildHeaderIndexMap(array $headers): array
{
    $map = [];
    $aliases = [
        'CODIGO ARMORCAR' => 'CODIGO',
        'CODIGO DE ARMORCAR' => 'CODIGO',
        'MARCA MODELO' => 'MARCA_MODELO',
        'MARCA MODELO VEHICULO' => 'MARCA_MODELO',
        'MARCA Y MODELO' => 'MARCA_MODELO',
        'PROPIETARIO' => 'PROPIETARIO',
        'DIRECCION' => 'DIRECCION',
        'DIRECCION PROPIETARIO' => 'DIRECCION',
        'COLOR VIDRIOS' => 'COLOR_VIDRIOS',
        'COLOR DE VIDRIOS' => 'COLOR_VIDRIOS',
        'NIVEL BLINDAJE' => 'BLINDAJE',
        'TIPO BLINDAJE' => 'BLINDAJE',
        'N' => 'BLINDAJE',
        'FECHA DE ENTREGA' => 'FECHA_ENTREGA',
        'FECHA ENTREGA' => 'FECHA_ENTREGA',
        'FECHA DEL CONTRATO' => 'FECHA_CONTRATO',
        'FECHA DE CONTRATO' => 'FECHA_CONTRATO',
        'FECHA CONTRATO' => 'FECHA_CONTRATO',
        'E MAIL' => 'EMAIL',
        'EMAIL' => 'EMAIL',
        'CORREO' => 'EMAIL',
        'CORREO ELECTRONICO' => 'EMAIL',
        'TELEFONO' => 'TELEFONO',
        'TELEFONO CONTACTO' => 'TELEFONO',
        'CELULAR' => 'TELEFONO',
    ];

    foreach ($headers as $index => $header) {
        $normalized = normalizeHeaderName((string) $header);
        if ($normalized !== '') {
            $map[$normalized] = $index;
            if (isset($aliases[$normalized]) && !isset($map[$aliases[$normalized]])) {
                $map[$aliases[$normalized]] = $index;
            }
        }
    }

    return $map;
}

function normalizeHeaderName(string $value): string
{
    return strtoupper(trim(canonicalText($value)));
}

function splitBrandAndModel(string $value): array
{
    $normalized = normalizeInlineText($value);
    if ($normalized === '') {
        return ['', ''];
    }

    $parts = preg_split('/\s+/', $normalized) ?: [];
    $brand = trim((string) ($parts[0] ?? ''));
    if ($brand === '') {
        return ['', ''];
    }

    return [$brand, $normalized];
}

function normalizeInlineText(string $value): string
{
    $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    return $value;
}

function normalizeDateForDisplay(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
        return isValidSqlDate($value) ? $value : '';
    }

    if (preg_match('/^\d{4}\/\d{2}\/\d{2}$/', $value) === 1) {
        $normalized = str_replace('/', '-', $value);
        return isValidSqlDate($normalized) ? $normalized : '';
    }

    if (preg_match('/^\d{8}$/', $value) === 1) {
        $year = substr($value, 0, 4);
        $month = substr($value, 4, 2);
        $day = substr($value, 6, 2);
        if (checkdate((int) $month, (int) $day, (int) $year)) {
            return $year . '-' . $month . '-' . $day;
        }
    }

    if (preg_match('/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4}$/', $value) === 1) {
        $separator = armorcarStrContains($value, '/') ? '/' : '-';
        [$day, $month, $year] = array_map('trim', explode($separator, $value));
        if (checkdate((int) $month, (int) $day, (int) $year)) {
            return sprintf('%04d-%02d-%02d', (int) $year, (int) $month, (int) $day);
        }
    }

    if (preg_match('/^\d+(?:\.\d+)?$/', $value) === 1) {
        $serial = (int) floor((float) $value);
        if ($serial > 0) {
            $base = new DateTimeImmutable('1899-12-30');
            return $base->modify('+' . $serial . ' days')->format('Y-m-d');
        }
    }

    $timestamp = strtotime($value);
    if ($timestamp !== false) {
        return date('Y-m-d', $timestamp);
    }

    return '';
}

function isValidSqlDate(string $value): bool
{
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches) !== 1) {
        return false;
    }

    return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
}

function prepareEntityImportRows(array $headers, array $rows): array
{
    $headerMap = buildHeaderIndexMap($headers);
    $requiredColumns = [
        'CODIGO' => 'codigo',
        'MARCA_MODELO' => 'marca-modelo',
        'PROPIETARIO' => 'Propietario',
        'PLACA' => 'placa',
        'COLOR' => 'color',
    ];

    $missing = [];
    foreach ($requiredColumns as $alias => $label) {
        if (!isset($headerMap[$alias])) {
            $missing[] = $label;
        }
    }

    if ($missing !== []) {
        throw new RuntimeException('Faltan columnas requeridas para el registro: ' . implode(', ', $missing) . '.');
    }

    $conn = getLiveDbConnection();
    $brandRegistry = loadBrandRegistry($conn);
    $modelRegistry = loadModelRegistry($conn);
    $blindajeRegistry = loadBlindajeRegistry($conn);

    $importRows = [];
    $summary = [
        'excel_rows' => 0,
        'ready_to_register' => 0,
        'batches' => 0,
    ];
    $notes = [];
    $notes[] = tableHasColumn($conn, 'vehiculos', 'fecha_contrato')
        ? 'La columna fecha_contrato existe en vehiculos y se incluira en el registro.'
        : 'La columna fecha_contrato no existe en vehiculos segun el esquema detectado y no se incluira en el insert.';
    $notes[] = tableHasColumn($conn, 'clientes', 'contrasena')
        ? 'La columna contrasena existe en clientes y se incluira junto con clave.'
        : 'La columna contrasena no existe en clientes segun el esquema detectado; solo se guardara clave con password_hash.';
    $notes[] = 'La validacion del codigo se hace solo al registrar cada lote. Si el codigo ya existe en ese momento, no se registra.';

    foreach ($rows as $rowNumber => $row) {
        $codigo = trim((string) ($row[$headerMap['CODIGO']] ?? ''));
        if ($codigo === '') {
            continue;
        }

        $summary['excel_rows']++;
        $brandModelText = trim((string) ($row[$headerMap['MARCA_MODELO']] ?? ''));
        [$brandDisplay, $fullModel] = splitBrandAndModel($brandModelText);
        $brandMatch = findBestBrandMatch($brandModelText, $brandRegistry);
        $modelMatch = findBestModelMatch($fullModel, $brandMatch, $modelRegistry);

        $blindajeValue = isset($headerMap['BLINDAJE']) ? trim((string) ($row[$headerMap['BLINDAJE']] ?? '')) : '';
        $blindajeMatch = findBlindajeMatch($blindajeValue, $blindajeRegistry);
        $owner = trim((string) ($row[$headerMap['PROPIETARIO']] ?? ''));
        $address = isset($headerMap['DIRECCION']) ? trim((string) ($row[$headerMap['DIRECCION']] ?? '')) : '';
        $email = isset($headerMap['EMAIL']) ? trim((string) ($row[$headerMap['EMAIL']] ?? '')) : '';
        $phone = isset($headerMap['TELEFONO']) ? trim((string) ($row[$headerMap['TELEFONO']] ?? '')) : '';
        $plate = trim((string) ($row[$headerMap['PLACA']] ?? ''));
        $color = trim((string) ($row[$headerMap['COLOR']] ?? ''));
        $tonalidad = isset($headerMap['COLOR_VIDRIOS']) ? trim((string) ($row[$headerMap['COLOR_VIDRIOS']] ?? '')) : '';
        $fechaEntrega = isset($headerMap['FECHA_ENTREGA']) ? normalizeDateForDisplay((string) ($row[$headerMap['FECHA_ENTREGA']] ?? '')) : '';
        $fechaContrato = isset($headerMap['FECHA_CONTRATO']) ? normalizeDateForDisplay((string) ($row[$headerMap['FECHA_CONTRATO']] ?? '')) : '';
        $plainPassword = generateNumericPassword(8);
        $passwordHash = password_hash($plainPassword, PASSWORD_BCRYPT);

        $summary['ready_to_register']++;
        $importRows[] = [
            'row_number' => $rowNumber + 2,
            'codigo' => $codigo,
            'propietario' => $owner,
            'direccion' => $address,
            'correo' => $email,
            'telefono' => $phone,
            'clave_hash' => $passwordHash,
            'contrasena' => $plainPassword,
            'placa' => $plate,
            'modelo_texto' => $fullModel,
            'marca_texto' => $brandDisplay,
            'id_marca' => $brandMatch['id'] ?? 0,
            'marca_match' => $brandMatch['descripcion'] ?? '',
            'id_modelo' => $modelMatch['id'] ?? 0,
            'modelo_match' => $modelMatch['descripcion'] ?? '',
            'color' => $color,
            'tonalidad' => $tonalidad,
            'nivel_blindaje_texto' => $blindajeValue,
            'id_nivel_blindaje' => $blindajeMatch['id_blindaje'] ?? 0,
            'blindaje_match' => $blindajeMatch['tipo_blindaje'] ?? '',
            'fecha_entrega' => $fechaEntrega,
            'fecha_contrato' => $fechaContrato,
            'garantia' => 3,
        ];
    }

    $summary['batches'] = (int) ceil(max(1, count($importRows)) / 100);

    return [$importRows, $summary, $notes];
}

function prepareExistingCodeRows(array $items): array
{
    if ($items === []) {
        return [[], ['rows' => 0, 'matched_vehicles' => 0]];
    }

    $conn = getLiveDbConnection();
    $vehicleRegistry = loadVehicleRegistry($conn);
    $rows = [];
    $matchedVehicles = 0;

    foreach ($items as $item) {
        $codeKey = canonicalText((string) ($item['codigo'] ?? ''));
        if ($codeKey === '') {
            continue;
        }

        $matches = $vehicleRegistry['by_code'][$codeKey] ?? [];
        if ($matches === []) {
            continue;
        }

        $matchedVehicles += count($matches);
        $rows[] = [
            'row_number' => (int) ($item['row_number'] ?? 0),
            'codigo' => (string) ($item['codigo'] ?? ''),
            'propietario' => (string) ($item['propietario'] ?? ''),
            'direccion' => (string) ($item['direccion'] ?? ''),
            'correo' => (string) ($item['correo'] ?? ''),
            'telefono' => (string) ($item['telefono'] ?? ''),
            'placa' => (string) ($item['placa'] ?? ''),
            'modelo_texto' => (string) ($item['modelo_texto'] ?? ''),
            'id_modelo' => (int) ($item['id_modelo'] ?? 0),
            'id_marca' => (int) ($item['id_marca'] ?? 0),
            'color' => (string) ($item['color'] ?? ''),
            'tonalidad' => (string) ($item['tonalidad'] ?? ''),
            'fecha_entrega' => (string) ($item['fecha_entrega'] ?? ''),
            'fecha_contrato' => (string) ($item['fecha_contrato'] ?? ''),
            'id_nivel_blindaje' => (int) ($item['id_nivel_blindaje'] ?? 0),
            'blindaje_match' => (string) ($item['blindaje_match'] ?? ''),
            'garantia' => (int) ($item['garantia'] ?? 3),
            'existing_vehicles' => $matches,
        ];
    }

    return [$rows, [
        'rows' => count($rows),
        'matched_vehicles' => $matchedVehicles,
    ]];
}

function buildOwnerPreviewGroups(array $headers, array $rows, array $entityImportRows): array
{
    $groups = [];

    if ($entityImportRows !== []) {
        foreach ($entityImportRows as $item) {
            $owner = trim((string) ($item['propietario'] ?? ''));
            $codigo = trim((string) ($item['codigo'] ?? ''));
            $placa = trim((string) ($item['placa'] ?? ''));

            if ($owner === '' && $codigo === '' && $placa === '') {
                continue;
            }

            $groupKey = canonicalText($owner !== '' ? $owner : 'SIN PROPIETARIO');
            if (!isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'propietario' => $owner !== '' ? $owner : 'SIN PROPIETARIO',
                    'vehiculos' => [],
                ];
            }

            $groups[$groupKey]['vehiculos'][] = [
                'codigo' => $codigo,
                'placa' => $placa,
            ];
        }
    } elseif ($headers !== [] && $rows !== []) {
        $headerMap = buildHeaderIndexMap($headers);
        $ownerIndex = $headerMap['PROPIETARIO'] ?? null;
        $codeIndex = $headerMap['CODIGO'] ?? null;
        $plateIndex = $headerMap['PLACA'] ?? null;

        foreach ($rows as $row) {
            $owner = $ownerIndex !== null ? trim((string) ($row[$ownerIndex] ?? '')) : '';
            $codigo = $codeIndex !== null ? trim((string) ($row[$codeIndex] ?? '')) : '';
            $placa = $plateIndex !== null ? trim((string) ($row[$plateIndex] ?? '')) : '';

            if ($owner === '' && $codigo === '' && $placa === '') {
                continue;
            }

            $groupKey = canonicalText($owner !== '' ? $owner : 'SIN PROPIETARIO');
            if (!isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'propietario' => $owner !== '' ? $owner : 'SIN PROPIETARIO',
                    'vehiculos' => [],
                ];
            }

            $groups[$groupKey]['vehiculos'][] = [
                'codigo' => $codigo,
                'placa' => $placa,
            ];
        }
    }

    return array_values($groups);
}

function buildBatchDefinitions(array $items, int $batchSize): array
{
    if ($batchSize <= 0 || $items === []) {
        return [];
    }

    $definitions = [];
    $total = count($items);
    $chunks = array_chunk($items, $batchSize);

    foreach ($chunks as $batchIndex => $chunk) {
        $start = ($batchIndex * $batchSize) + 1;
        $end = min(($batchIndex + 1) * $batchSize, $total);
        $definitions[] = [
            'index' => $batchIndex,
            'start' => $start,
            'end' => $end,
            'count' => count($chunk),
            'items' => $chunk,
        ];
    }

    return $definitions;
}

function applyPreviewState(
    array $state,
    array &$tableHeaders,
    array &$tableRows,
    ?array &$fileMeta,
    array &$entityImportRows,
    ?array &$entityImportSummary,
    ?array &$entityRegistrationSummary,
    array &$entityImportNotes,
    array &$existingCodeRows,
    ?array &$existingCodeSummary,
    ?array &$existingUpdateSummary,
    array &$completedBatchIndexes,
    int &$selectedBatchIndex,
    ?array &$verificationBatchSummary,
    int &$verificationSelectedBatchIndex
): void {
    $tableHeaders = is_array($state['tableHeaders'] ?? null) ? $state['tableHeaders'] : [];
    $tableRows = is_array($state['tableRows'] ?? null) ? $state['tableRows'] : [];
    $fileMeta = is_array($state['fileMeta'] ?? null) ? $state['fileMeta'] : null;
    $entityImportRows = is_array($state['entityImportRows'] ?? null) ? $state['entityImportRows'] : [];
    $entityImportSummary = is_array($state['entityImportSummary'] ?? null) ? $state['entityImportSummary'] : null;
    $entityRegistrationSummary = is_array($state['entityRegistrationSummary'] ?? null) ? $state['entityRegistrationSummary'] : null;
    $entityImportNotes = is_array($state['entityImportNotes'] ?? null) ? $state['entityImportNotes'] : [];
    $existingCodeRows = is_array($state['existingCodeRows'] ?? null) ? $state['existingCodeRows'] : [];
    $existingCodeSummary = is_array($state['existingCodeSummary'] ?? null) ? $state['existingCodeSummary'] : null;
    $existingUpdateSummary = is_array($state['existingUpdateSummary'] ?? null) ? $state['existingUpdateSummary'] : null;
    $completedBatchIndexes = is_array($state['completedBatchIndexes'] ?? null) ? $state['completedBatchIndexes'] : [];
    $selectedBatchIndex = (int) ($state['selectedBatchIndex'] ?? 0);
    $verificationBatchSummary = is_array($state['verificationBatchSummary'] ?? null) ? $state['verificationBatchSummary'] : null;
    $verificationSelectedBatchIndex = (int) ($state['verificationSelectedBatchIndex'] ?? 0);
}

function buildPreviewStateSnapshot(
    array $tableHeaders,
    array $tableRows,
    ?array $fileMeta,
    array $entityImportRows,
    ?array $entityImportSummary,
    ?array $entityRegistrationSummary,
    array $entityImportNotes,
    array $existingCodeRows,
    ?array $existingCodeSummary,
    ?array $existingUpdateSummary,
    array $completedBatchIndexes,
    int $selectedBatchIndex,
    ?array $verificationBatchSummary,
    int $verificationSelectedBatchIndex
): array {
    return [
        'tableHeaders' => $tableHeaders,
        'tableRows' => $tableRows,
        'fileMeta' => $fileMeta,
        'entityImportRows' => $entityImportRows,
        'entityImportSummary' => $entityImportSummary,
        'entityRegistrationSummary' => $entityRegistrationSummary,
        'entityImportNotes' => $entityImportNotes,
        'existingCodeRows' => $existingCodeRows,
        'existingCodeSummary' => $existingCodeSummary,
        'existingUpdateSummary' => $existingUpdateSummary,
        'completedBatchIndexes' => $completedBatchIndexes,
        'selectedBatchIndex' => $selectedBatchIndex,
        'verificationBatchSummary' => $verificationBatchSummary,
        'verificationSelectedBatchIndex' => $verificationSelectedBatchIndex,
    ];
}

function getRequestClientIp(): string
{
    return trim((string) ($_SERVER['REMOTE_ADDR'] ?? 'desconocida'));
}

function getShareStorageDir(): string
{
    return sys_get_temp_dir() . '/armorcar_excel_preview_shares';
}

function ensureShareStorageDir(): string
{
    $dir = getShareStorageDir();
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('No se pudo preparar el almacenamiento para links compartidos.');
    }

    return $dir;
}

function generateShareToken(): string
{
    return bin2hex(random_bytes(16));
}

function getShareFilePath(string $token): string
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        throw new RuntimeException('El token compartido no es valido.');
    }

    return ensureShareStorageDir() . '/' . $token . '.json';
}

function saveSharedPreviewState(array $state, array $options): array
{
    $token = generateShareToken();
    $accessMode = (string) ($options['access_mode'] ?? 'same_ip');
    $creatorIp = (string) ($options['creator_ip'] ?? '');
    $fileName = (string) ($options['file_name'] ?? '');
    $createdAt = date('c');
    $expiresAt = date('c', time() + (7 * 24 * 60 * 60));

    $payload = [
        'token' => $token,
        'meta' => [
            'access_mode' => $accessMode,
            'creator_ip' => $creatorIp,
            'file_name' => $fileName,
            'created_at' => $createdAt,
            'expires_at' => $expiresAt,
        ],
        'state' => $state,
    ];

    $path = getShareFilePath($token);
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents($path, $json, LOCK_EX) === false) {
        throw new RuntimeException('No se pudo guardar el link compartido.');
    }

    return $payload;
}

function loadSharedPreviewState(string $token, string $requestIp): array
{
    $path = getShareFilePath($token);
    if (!is_file($path)) {
        throw new RuntimeException('El link compartido no existe o ya no esta disponible.');
    }

    $content = file_get_contents($path);
    $payload = json_decode((string) $content, true);
    if (!is_array($payload)) {
        throw new RuntimeException('El contenido del link compartido no se pudo leer.');
    }

    $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];
    $expiresAt = strtotime((string) ($meta['expires_at'] ?? ''));
    if ($expiresAt !== false && $expiresAt < time()) {
        throw new RuntimeException('El link compartido ya expiro.');
    }

    $accessMode = (string) ($meta['access_mode'] ?? 'same_ip');
    $creatorIp = (string) ($meta['creator_ip'] ?? '');
    if ($accessMode === 'same_ip' && $creatorIp !== '' && $creatorIp !== $requestIp) {
        throw new RuntimeException('Este link solo permite acceso desde la misma IP publica con la que fue generado.');
    }

    return $payload;
}

function buildShareUrl(string $token): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');
    $scheme = $https ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/excel_preview.php'), PHP_URL_PATH);

    return $scheme . '://' . $host . $path . '?share=' . urlencode($token);
}

function getShareAccessLabel(?array $shareMeta): string
{
    $mode = (string) ($shareMeta['access_mode'] ?? '');
    if ($mode === 'same_ip') {
        return 'Solo misma IP publica';
    }
    if ($mode === 'public') {
        return 'Cualquiera con el link';
    }

    return 'No definido';
}

function getLiveDbConnection(): mysqli
{
    require_once __DIR__ . '/api/include/DbConnect.php';

    $db = new DbConnect();
    return $db->connect();
}

function tableHasColumn(mysqli $conn, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $safeTable = str_replace('`', '``', $table);
    $result = $conn->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '" . $conn->real_escape_string($column) . "'");
    $cache[$key] = $result instanceof mysqli_result && $result->num_rows > 0;

    return $cache[$key];
}

function loadVehicleRegistry(mysqli $conn): array
{
    $registry = ['by_code' => []];
    $sql = "SELECT v.id_vehiculo, v.codigo_armorcar, v.placa, v.color, v.fecha_entrega, c.nombre AS cliente, cp.nombre AS compania
        FROM vehiculos v
        LEFT JOIN clientes c ON c.id_cliente = v.id_cliente
        LEFT JOIN compania cp ON cp.id_compania = v.id_compania
        WHERE v.codigo_armorcar IS NOT NULL AND v.codigo_armorcar <> ''";
    $result = $conn->query($sql);
    if ($result === false) {
        return $registry;
    }

    while ($row = $result->fetch_assoc()) {
        $key = canonicalText((string) ($row['codigo_armorcar'] ?? ''));
        if ($key === '') {
            continue;
        }
        $registry['by_code'][$key][] = [
            'id_vehiculo' => (int) ($row['id_vehiculo'] ?? 0),
            'codigo' => (string) ($row['codigo_armorcar'] ?? ''),
            'placa' => (string) ($row['placa'] ?? ''),
            'color' => (string) ($row['color'] ?? ''),
            'fecha_entrega' => (string) ($row['fecha_entrega'] ?? ''),
            'cliente' => (string) ($row['cliente'] ?? ''),
            'compania' => (string) ($row['compania'] ?? ''),
        ];
    }

    return $registry;
}

function verifyImportRowsByBatch(array $items, int $batchIndex, int $batchSize): array
{
    $batches = buildBatchDefinitions($items, $batchSize);
    if ($batches === [] || !isset($batches[$batchIndex])) {
        throw new RuntimeException('No se encontro el lote solicitado para la verificacion.');
    }

    $batch = $batches[$batchIndex];
    $conn = getLiveDbConnection();
    $vehicleRegistry = loadVehicleRegistry($conn);
    $rows = [];
    $found = 0;
    $missing = 0;

    foreach ($batch['items'] as $item) {
        $codigo = trim((string) ($item['codigo'] ?? ''));
        $matches = $codigo !== '' ? ($vehicleRegistry['by_code'][canonicalText($codigo)] ?? []) : [];
        $exists = $matches !== [];

        if ($exists) {
            $found++;
        } else {
            $missing++;
        }

        $rows[] = [
            'row_number' => (int) ($item['row_number'] ?? 0),
            'codigo' => $codigo,
            'propietario' => (string) ($item['propietario'] ?? ''),
            'placa' => (string) ($item['placa'] ?? ''),
            'exists' => $exists,
            'matches' => $matches,
            'reason' => $exists ? 'Existe en base' : 'No existe en base',
        ];
    }

    $conn->close();

    return [
        'batch_index' => $batchIndex,
        'batch_start' => (int) $batch['start'],
        'batch_end' => (int) $batch['end'],
        'processed' => count($rows),
        'found' => $found,
        'missing' => $missing,
        'rows' => $rows,
    ];
}

function loadBrandRegistry(mysqli $conn): array
{
    $groups = [];
    $result = $conn->query("SELECT id, descripcion, estado FROM marca_vehiculo ORDER BY CASE WHEN estado = 'A' THEN 0 ELSE 1 END, id ASC");
    if ($result === false) {
        return $groups;
    }

    while ($row = $result->fetch_assoc()) {
        $canonical = normalizeBrandCanonical((string) ($row['descripcion'] ?? ''));
        if ($canonical === '') {
            continue;
        }
        $groups[$canonical][] = [
            'id' => (int) ($row['id'] ?? 0),
            'descripcion' => (string) ($row['descripcion'] ?? ''),
            'estado' => (string) ($row['estado'] ?? ''),
        ];
    }

    return $groups;
}

function loadModelRegistry(mysqli $conn): array
{
    $models = [];
    $result = $conn->query("SELECT id, descripcion, id_marca, estado FROM modelo_vehiculo WHERE estado = 'A' ORDER BY id ASC");
    if ($result === false) {
        return $models;
    }

    while ($row = $result->fetch_assoc()) {
        $brandId = (int) ($row['id_marca'] ?? 0);
        $models[$brandId][] = [
            'id' => (int) ($row['id'] ?? 0),
            'descripcion' => (string) ($row['descripcion'] ?? ''),
            'normalized' => canonicalText((string) ($row['descripcion'] ?? '')),
        ];
    }

    return $models;
}

function loadBlindajeRegistry(mysqli $conn): array
{
    $items = [];
    $result = $conn->query("SELECT id_blindaje, tipo_blindaje, descripcion FROM tipo_blindaje WHERE estado = 'A' ORDER BY id_blindaje ASC");
    if ($result === false) {
        return $items;
    }

    while ($row = $result->fetch_assoc()) {
        $items[] = [
            'id_blindaje' => (int) ($row['id_blindaje'] ?? 0),
            'tipo_blindaje' => (string) ($row['tipo_blindaje'] ?? ''),
            'descripcion' => (string) ($row['descripcion'] ?? ''),
            'normalized_tipo' => canonicalText((string) ($row['tipo_blindaje'] ?? '')),
            'normalized_desc' => canonicalText((string) ($row['descripcion'] ?? '')),
        ];
    }

    return $items;
}

function normalizeBrandCanonical(string $value): string
{
    $text = canonicalText($value);
    $map = [
        'AUDI' => 'AUDI',
        'KIA' => 'KIA',
        'BMW' => 'BMW',
        'CHEVROLET' => 'CHEVROLET',
        'CEVROLET' => 'CHEVROLET',
        'CHEVROELT' => 'CHEVROLET',
        'CEHVROLET' => 'CHEVROLET',
        'MITSUBISHI' => 'MITSUBISHI',
        'MITSIBISHI' => 'MITSUBISHI',
        'MIT' => 'MITSUBISHI',
        'FORD' => 'FORD',
        'FORF' => 'FORD',
        'FOR' => 'FORD',
        'TOYOTA' => 'TOYOTA',
        'TOTYOTA' => 'TOYOTA',
        'MERCEDES' => 'MERCEDES BENZ',
        'MERCEDEZ' => 'MERCEDES BENZ',
        'MERCEDES BENZ' => 'MERCEDES BENZ',
        'LAND ROVER' => 'LAND ROVER',
        'RANGE ROVER' => 'LAND ROVER',
        'JEEP' => 'JEEP',
        'JEPP' => 'JEEP',
        'GREAT WALL' => 'GREAT WALL',
        'GREAT' => 'GREAT WALL',
    ];

    return $map[$text] ?? $text;
}

function deriveBrandCandidateKeys(string $fullText): array
{
    $text = canonicalText($fullText);
    if ($text === '') {
        return [];
    }

    $keys = [];
    $specialBrands = ['LAND ROVER', 'RANGE ROVER', 'MERCEDES BENZ', 'GREAT WALL'];
    foreach ($specialBrands as $special) {
        if (armorcarStrStartsWith($text, $special . ' ') || $text === $special) {
            $keys[] = normalizeBrandCanonical($special);
        }
    }

    $parts = preg_split('/\s+/', $text) ?: [];
    if ($parts !== []) {
        $keys[] = normalizeBrandCanonical((string) $parts[0]);
    }

    return array_values(array_unique(array_filter($keys)));
}

function findBestBrandMatch(string $brandModelText, array $brandRegistry): ?array
{
    foreach (deriveBrandCandidateKeys($brandModelText) as $key) {
        if (isset($brandRegistry[$key][0])) {
            return $brandRegistry[$key][0];
        }
    }

    return null;
}

function normalizeModelForMatching(string $modelText): string
{
    $normalized = canonicalText($modelText);
    $normalized = preg_replace('/\b20\d{2}\b/', ' ', $normalized) ?? $normalized;
    $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;
    return trim($normalized);
}

function findBestModelMatch(string $modelText, ?array $brandMatch, array $modelRegistry): ?array
{
    if ($brandMatch === null) {
        return null;
    }

    $brandId = (int) ($brandMatch['id'] ?? 0);
    $candidates = $modelRegistry[$brandId] ?? [];
    if ($candidates === []) {
        return null;
    }

    $haystack = normalizeModelForMatching($modelText);
    $best = null;
    $bestScore = 0.0;

    foreach ($candidates as $candidate) {
        $needle = normalizeModelForMatching((string) ($candidate['descripcion'] ?? ''));
        if ($needle === '') {
            continue;
        }

        $score = 0.0;
        if ($haystack === $needle) {
            $score = 100.0;
        } elseif (armorcarStrContains($haystack, $needle) || armorcarStrContains($needle, $haystack)) {
            $score = 92.0;
        } else {
            similar_text($haystack, $needle, $percent);
            $score = (float) $percent;
        }

        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $candidate;
        }
    }

    return $bestScore >= 55.0 ? $best : null;
}

function findBlindajeMatch(string $value, array $blindajeRegistry): ?array
{
    $normalized = canonicalText($value);
    if ($normalized === '') {
        return null;
    }

    foreach ($blindajeRegistry as $item) {
        if ($normalized === $item['normalized_tipo'] || $normalized === $item['normalized_desc']) {
            return $item;
        }
    }

    foreach ($blindajeRegistry as $item) {
        if (
            armorcarStrContains($item['normalized_tipo'], $normalized) ||
            armorcarStrContains($normalized, $item['normalized_tipo']) ||
            armorcarStrContains($item['normalized_desc'], $normalized) ||
            armorcarStrContains($normalized, $item['normalized_desc'])
        ) {
            return $item;
        }
    }

    return null;
}

function generateNumericPassword(int $length): string
{
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= (string) random_int(0, 9);
    }

    return $password;
}

function loadReferenceDataFromDump(string $dumpPath): array
{
    $content = file_get_contents($dumpPath);

    if ($content === false || $content === '') {
        throw new RuntimeException('No se pudo leer el dump SQL.');
    }

    return [
        'codes' => extractValuesByTableAndColumn($content, 'vehiculos', 'codigo_armorcar'),
    ];
}

function extractEmailValuesFromDump(string $sql): array
{
    $emails = [];
    $source = extractValuesByTableAndColumn($sql, 'clientes', 'correo');

    foreach ($source as $item) {
        $normalized = normalizeEmail((string) ($item['original'] ?? ''));
        if ($normalized === '' || isset($emails[$normalized])) {
            continue;
        }

        $emails[$normalized] = [
            'normalized' => $normalized,
            'original' => (string) ($item['original'] ?? ''),
        ];
    }

    return $emails;
}

function extractPhoneValuesFromDump(string $sql): array
{
    $phones = [];
    $phoneSources = [
        extractValuesByTableAndColumn($sql, 'clientes', 'telefono'),
        extractValuesByTableAndColumn($sql, 'clientes', 'celular'),
    ];

    foreach ($phoneSources as $source) {
        foreach ($source as $item) {
            $normalized = normalizePhone((string) ($item['original'] ?? ''));
            if ($normalized === '' || isset($phones[$normalized])) {
                continue;
            }

            $phones[$normalized] = [
                'normalized' => $normalized,
                'original' => (string) ($item['original'] ?? ''),
            ];
        }
    }

    return $phones;
}

function extractValuesByTableAndColumn(string $sql, string $table, string $column): array
{
    $columns = extractTableColumns($sql, $table);
    if ($columns === []) {
        return [];
    }

    $columnIndex = array_search($column, $columns, true);
    if ($columnIndex === false) {
        return [];
    }

    $rows = extractInsertRows($sql, $table);
    $values = [];

    foreach ($rows as $row) {
        if (!array_key_exists($columnIndex, $row)) {
            continue;
        }

        $original = trim((string) $row[$columnIndex]);
        if ($original === '') {
            continue;
        }

        $normalized = canonicalText($original);
        if ($normalized === '') {
            continue;
        }

        if (!isset($values[$normalized])) {
            $values[$normalized] = [
                'normalized' => $normalized,
                'original' => $original,
            ];
        }
    }

    return $values;
}

function extractTableColumns(string $sql, string $table): array
{
    $pattern = '/CREATE TABLE `' . preg_quote($table, '/') . '` \((.*?)\)\s*ENGINE=/s';
    if (!preg_match($pattern, $sql, $matches)) {
        return [];
    }

    preg_match_all('/^\s*`([^`]+)`/m', $matches[1], $columnMatches);
    return $columnMatches[1] ?? [];
}

function extractInsertRows(string $sql, string $table): array
{
    $pattern = '/INSERT INTO `' . preg_quote($table, '/') . '` VALUES\s*(.*?);/s';
    if (!preg_match_all($pattern, $sql, $matches)) {
        return [];
    }

    $rows = [];

    foreach ($matches[1] as $valuesBlock) {
        $rows = array_merge($rows, parseSqlValuesList($valuesBlock));
    }

    return $rows;
}

function parseSqlValuesList(string $valuesBlock): array
{
    $rows = [];
    $currentRow = [];
    $currentValue = '';
    $inString = false;
    $escape = false;
    $depth = 0;
    $length = strlen($valuesBlock);

    for ($i = 0; $i < $length; $i++) {
        $char = $valuesBlock[$i];

        if ($inString) {
            if ($escape) {
                $currentValue .= $char;
                $escape = false;
                continue;
            }

            if ($char === '\\') {
                $escape = true;
                continue;
            }

            if ($char === "'") {
                $inString = false;
                continue;
            }

            $currentValue .= $char;
            continue;
        }

        if ($char === "'") {
            $inString = true;
            continue;
        }

        if ($char === '(') {
            $depth++;
            if ($depth === 1) {
                $currentRow = [];
                $currentValue = '';
            } else {
                $currentValue .= $char;
            }
            continue;
        }

        if ($char === ')') {
            if ($depth === 1) {
                $currentRow[] = convertSqlToken($currentValue);
                $rows[] = $currentRow;
                $currentRow = [];
                $currentValue = '';
            } else {
                $currentValue .= $char;
            }
            $depth--;
            continue;
        }

        if ($char === ',' && $depth === 1) {
            $currentRow[] = convertSqlToken($currentValue);
            $currentValue = '';
            continue;
        }

        if ($depth >= 1) {
            $currentValue .= $char;
        }
    }

    return $rows;
}

function convertSqlToken(string $token): string
{
    $token = trim($token);

    if ($token === '' || strtoupper($token) === 'NULL') {
        return '';
    }

    return str_replace(["\\r", "\\n", "\\'"], ["\r", "\n", "'"], $token);
}

function canonicalText(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if (is_string($converted) && $converted !== '') {
            $value = $converted;
        }
    }

    $value = strtoupper($value);
    $value = preg_replace('/[^A-Z0-9]+/', ' ', $value) ?? $value;
    $value = preg_replace('/\s+/', ' ', $value) ?? $value;

    return trim($value);
}

function findExactNormalizedMatch(string $value, array $referenceMap): ?array
{
    $normalized = canonicalText($value);
    if ($normalized === '') {
        return null;
    }

    return $referenceMap[$normalized] ?? null;
}

function findOwnerMatch(string $value, array $referenceMap): ?array
{
    $normalized = canonicalText($value);
    if ($normalized === '') {
        return null;
    }

    if (isset($referenceMap[$normalized])) {
        return $referenceMap[$normalized];
    }

    foreach ($referenceMap as $candidate) {
        $candidateText = $candidate['normalized'];
        if ($candidateText === '') {
            continue;
        }

        if (armorcarStrContains($candidateText, $normalized) || armorcarStrContains($normalized, $candidateText)) {
            return $candidate;
        }
    }

    return null;
}

function findEmailMatch(string $value, array $referenceMap): ?array
{
    $normalized = normalizeEmail($value);
    if ($normalized === '') {
        return null;
    }

    return $referenceMap[$normalized] ?? null;
}

function findPhoneMatch(string $value, array $referenceMap): ?array
{
    $normalized = normalizePhone($value);
    if ($normalized === '') {
        return null;
    }

    return $referenceMap[$normalized] ?? null;
}

function normalizeEmail(string $value): string
{
    return strtolower(trim($value));
}

function normalizePhone(string $value): string
{
    $normalized = preg_replace('/\D+/', '', $value) ?? '';
    return trim($normalized);
}

function registerBrandAndModelRows(array $items): array
{
    $conn = getLiveDbConnection();

    $brandCache = loadBrandCache($conn);
    $modelCache = loadModelCache($conn);
    $processedPairs = [];
    $summary = [
        'pairs_processed' => 0,
        'brands_inserted' => 0,
        'brands_existing' => 0,
        'models_inserted' => 0,
        'models_existing' => 0,
    ];

    foreach ($items as $item) {
        $brand = trim((string) ($item['marca'] ?? ''));
        $model = trim((string) ($item['modelo'] ?? ''));
        if ($brand === '' || $model === '') {
            continue;
        }

        $pairKey = canonicalText($brand) . '|' . canonicalText($model);
        if (isset($processedPairs[$pairKey])) {
            continue;
        }
        $processedPairs[$pairKey] = true;
        $summary['pairs_processed']++;

        $brandKey = canonicalText($brand);
        if (isset($brandCache[$brandKey])) {
            $brandId = (int) $brandCache[$brandKey]['id'];
            $summary['brands_existing']++;
        } else {
            $stmt = $conn->prepare("INSERT INTO marca_vehiculo (descripcion, estado) VALUES (?, 'A')");
            $stmt->bind_param('s', $brand);
            $stmt->execute();
            $brandId = (int) $conn->insert_id;
            $stmt->close();
            $brandCache[$brandKey] = ['id' => $brandId, 'descripcion' => $brand];
            $summary['brands_inserted']++;
        }

        $modelKey = $brandId . '|' . canonicalText($model);
        if (isset($modelCache[$modelKey])) {
            $summary['models_existing']++;
            continue;
        }

        $stmt = $conn->prepare("INSERT INTO modelo_vehiculo (descripcion, id_marca, estado) VALUES (?, ?, 'A')");
        $stmt->bind_param('si', $model, $brandId);
        $stmt->execute();
        $stmt->close();

        $modelCache[$modelKey] = true;
        $summary['models_inserted']++;
    }

    return $summary;
}

function loadBrandCache(mysqli $conn): array
{
    $cache = [];
    $result = $conn->query("SELECT id, descripcion FROM marca_vehiculo");
    if ($result === false) {
        return $cache;
    }

    while ($row = $result->fetch_assoc()) {
        $key = canonicalText((string) ($row['descripcion'] ?? ''));
        if ($key === '') {
            continue;
        }
        $cache[$key] = [
            'id' => (int) $row['id'],
            'descripcion' => (string) $row['descripcion'],
        ];
    }

    return $cache;
}

function loadModelCache(mysqli $conn): array
{
    $cache = [];
    $result = $conn->query("SELECT id_marca, descripcion FROM modelo_vehiculo");
    if ($result === false) {
        return $cache;
    }

    while ($row = $result->fetch_assoc()) {
        $key = (int) $row['id_marca'] . '|' . canonicalText((string) ($row['descripcion'] ?? ''));
        if (armorcarStrEndsWith($key, '|')) {
            continue;
        }
        $cache[$key] = true;
    }

    return $cache;
}

function registerEntitiesFromRows(array $items, int $batchIndex, int $batchSize): array
{
    $conn = getLiveDbConnection();
    $offset = max(0, $batchIndex) * max(1, $batchSize);
    $batchItems = array_slice($items, $offset, max(1, $batchSize));
    $summary = [
        'processed' => 0,
        'batch_index' => $batchIndex,
        'batch_start' => $offset + 1,
        'batch_end' => $offset + count($batchItems),
        'companies_created' => 0,
        'companies_reused' => 0,
        'clients_created' => 0,
        'clients_reused' => 0,
        'vehicles_created' => 0,
        'vehicles_skipped' => 0,
        'registered_rows' => [],
        'skipped_rows' => [],
    ];

    foreach ($batchItems as $item) {
        if (!isImportRowRegistrable($item)) {
            $summary['vehicles_skipped']++;
            $summary['skipped_rows'][] = [
                'row_number' => (int) ($item['row_number'] ?? 0),
                'codigo' => (string) ($item['codigo'] ?? ''),
                'propietario' => (string) ($item['propietario'] ?? ''),
                'placa' => (string) ($item['placa'] ?? ''),
                'reason' => 'Fila no registrable',
            ];
            continue;
        }

        $summary['processed']++;
        $companyId = ensureCompanyExists($conn, (string) ($item['propietario'] ?? ''), $summary);
        $clientId = ensureClientExists($conn, $item, $summary);
        $vehicleResult = insertVehicleFromImportRow($conn, $item, $clientId, $companyId);

        if (($vehicleResult['inserted'] ?? false) === true) {
            $summary['vehicles_created']++;
            $summary['registered_rows'][] = [
                'row_number' => (int) ($item['row_number'] ?? 0),
                'codigo' => (string) ($item['codigo'] ?? ''),
                'propietario' => (string) ($item['propietario'] ?? ''),
                'placa' => (string) ($item['placa'] ?? ''),
                'id_cliente' => $clientId,
                'id_compania' => $companyId,
                'id_vehiculo' => (int) ($vehicleResult['id_vehiculo'] ?? 0),
                'reason' => 'Registrado correctamente',
            ];
        } else {
            $summary['vehicles_skipped']++;
            $summary['skipped_rows'][] = [
                'row_number' => (int) ($item['row_number'] ?? 0),
                'codigo' => (string) ($item['codigo'] ?? ''),
                'propietario' => (string) ($item['propietario'] ?? ''),
                'placa' => (string) ($item['placa'] ?? ''),
                'reason' => (string) ($vehicleResult['reason'] ?? 'No se pudo registrar'),
            ];
        }
    }

    return $summary;
}

function updateExistingCodeRows(array $items): array
{
    $conn = getLiveDbConnection();
    $summary = [
        'processed' => 0,
        'updated_rows' => [],
        'skipped_rows' => [],
        'vehicles_updated' => 0,
    ];

    foreach ($items as $item) {
        $codigo = trim((string) ($item['codigo'] ?? ''));
        if ($codigo === '') {
            $summary['skipped_rows'][] = [
                'row_number' => (int) ($item['row_number'] ?? 0),
                'codigo' => '',
                'propietario' => (string) ($item['propietario'] ?? ''),
                'placa' => (string) ($item['placa'] ?? ''),
                'reason' => 'Codigo vacio',
            ];
            continue;
        }

        $summary['processed']++;
        $companyId = ensureCompanyExists($conn, (string) ($item['propietario'] ?? ''), $summary);
        $clientId = ensureClientExists($conn, $item, $summary);
        $updateResult = updateVehicleByCode($conn, $item, $clientId, $companyId);

        if (($updateResult['updated'] ?? false) === true) {
            $summary['vehicles_updated'] += (int) ($updateResult['updated_count'] ?? 0);
            $summary['updated_rows'][] = [
                'row_number' => (int) ($item['row_number'] ?? 0),
                'codigo' => $codigo,
                'propietario' => (string) ($item['propietario'] ?? ''),
                'placa' => (string) ($item['placa'] ?? ''),
                'updated_count' => (int) ($updateResult['updated_count'] ?? 0),
                'reason' => (string) ($updateResult['reason'] ?? 'Actualizado'),
            ];
        } else {
            $summary['skipped_rows'][] = [
                'row_number' => (int) ($item['row_number'] ?? 0),
                'codigo' => $codigo,
                'propietario' => (string) ($item['propietario'] ?? ''),
                'placa' => (string) ($item['placa'] ?? ''),
                'reason' => (string) ($updateResult['reason'] ?? 'No se pudo actualizar'),
            ];
        }
    }

    return $summary;
}

function isImportRowRegistrable(array $item): bool
{
    return trim((string) ($item['codigo'] ?? '')) !== '';
}

function ensureCompanyExists(mysqli $conn, string $ownerName, array &$summary): int
{
    $ownerName = trim($ownerName);
    if ($ownerName === '') {
        return 0;
    }

    $stmt = $conn->prepare("SELECT id_compania, nombre FROM compania WHERE nombre = ? LIMIT 1");
    $stmt->bind_param('s', $ownerName);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (is_array($row) && isset($row['id_compania'])) {
        $summary['companies_reused']++;
        return (int) $row['id_compania'];
    }

    $defaultRuc = '0';
    $stmt = $conn->prepare("INSERT INTO compania (nombre, ruc, estado) VALUES (?, ?, 'A')");
    $stmt->bind_param('ss', $ownerName, $defaultRuc);
    $stmt->execute();
    $id = (int) $conn->insert_id;
    $stmt->close();
    $summary['companies_created']++;

    return $id;
}

function ensureClientExists(mysqli $conn, array $item, array &$summary): int
{
    $email = trim((string) ($item['correo'] ?? ''));
    $ownerName = trim((string) ($item['propietario'] ?? ''));
    $phone = trim((string) ($item['telefono'] ?? ''));

    if ($email !== '') {
        $stmt = $conn->prepare("SELECT id_cliente FROM clientes WHERE correo = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (is_array($row) && isset($row['id_cliente'])) {
            $summary['clients_reused']++;
            return (int) $row['id_cliente'];
        }
    }

    if ($email === '' && $ownerName !== '' && $phone !== '') {
        $stmt = $conn->prepare("SELECT id_cliente FROM clientes WHERE nombre = ? AND telefono = ? LIMIT 1");
        $stmt->bind_param('ss', $ownerName, $phone);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (is_array($row) && isset($row['id_cliente'])) {
            $summary['clients_reused']++;
            return (int) $row['id_cliente'];
        }
    }

    $nombre = $ownerName !== '' ? $ownerName : 'SIN NOMBRE';
    $direccion = trim((string) ($item['direccion'] ?? ''));
    $direccion = $direccion !== '' ? $direccion : 'SIN DIRECCION';
    $telefono = $phone !== '' ? $phone : '0000000';
    $claveHash = (string) ($item['clave_hash'] ?? '');
    $contrasena = (string) ($item['contrasena'] ?? '');
    $fecha = date('Y-m-d H:i:s');
    $empty = null;
    $completed = 0;

    $columns = ['dispositivo', 'nombre', 'celular', 'direccion', 'telefono', 'correo', 'cedula', 'ruc', 'razon_social', 'clave'];
    $placeholders = array_fill(0, count($columns), '?');
    $types = 'ssssssssss';
    $params = [$empty, $nombre, $empty, $direccion, $telefono, $email, $empty, $empty, $empty, $claveHash];

    if (tableHasColumn($conn, 'clientes', 'contrasena')) {
        $columns[] = 'contrasena';
        $placeholders[] = '?';
        $types .= 's';
        $params[] = $contrasena;
    }

    $columns = array_merge($columns, ['reset', 'estado', 'completed', 'fecha_creacion', 'fecha_modificado']);
    $placeholders = array_merge($placeholders, ["'N'", "'A'", '?', '?', '?']);
    $types .= 'iss';
    $params[] = $completed;
    $params[] = $fecha;
    $params[] = $empty;

    $sql = "INSERT INTO clientes (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $id = (int) $conn->insert_id;
    $stmt->close();
    $summary['clients_created']++;

    return $id;
}

function insertVehicleFromImportRow(mysqli $conn, array $item, int $clientId, int $companyId): array
{
    $codigo = trim((string) ($item['codigo'] ?? ''));
    if ($codigo === '') {
        return [
            'inserted' => false,
            'reason' => 'Codigo vacio',
        ];
    }

    $stmt = $conn->prepare("SELECT id_vehiculo FROM vehiculos WHERE codigo_armorcar = ? LIMIT 1");
    $stmt->bind_param('s', $codigo);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (is_array($existing) && isset($existing['id_vehiculo'])) {
        return [
            'inserted' => false,
            'reason' => 'El codigo ya existe en la base de datos',
            'id_vehiculo' => (int) $existing['id_vehiculo'],
        ];
    }

    $placa = trim((string) ($item['placa'] ?? ''));
    $color = trim((string) ($item['color'] ?? ''));
    $fechaEntrega = trim((string) ($item['fecha_entrega'] ?? ''));
    $fechaContrato = trim((string) ($item['fecha_contrato'] ?? ''));
    $fechaCreacion = date('Y-m-d H:i:s');
    $idModelo = (int) ($item['id_modelo'] ?? 0);
    $idMarca = (int) ($item['id_marca'] ?? 0);
    $idBlindaje = (int) ($item['id_nivel_blindaje'] ?? 0);
    $tonalidad = trim((string) ($item['tonalidad'] ?? ''));
    $garantia = (int) ($item['garantia'] ?? 3);
    $foto = null;
    $empty = '';

    $columns = [
        'id_cliente', 'placa', 'modelo', 'chasis', 'anio', 'color', 'ruc', 'razon', 'foto',
        'estado', 'enTaller', 'agendado', 'transmitiendo', 'fecha_creacion', 'codigo_armorcar',
        'fecha_entrega', 'garantia', 'marca', 'nivel_blindaje', 'tonalidad', 'id_compania'
    ];
    $placeholders = [
        '?', '?', '?', '?', '?', '?', '?', '?', '?',
        "'A'", '0', '0', '0', '?', '?',
        '?', '?', '?', '?', '?', '?'
    ];
    $types = 'isisssssssssiiisi';
    $params = [
        $clientId, $placa, $idModelo, $empty, $empty, $color, $empty, $empty, $foto,
        $fechaCreacion, $codigo, $fechaEntrega, $garantia, $idMarca, $idBlindaje, $tonalidad, $companyId
    ];

    if (tableHasColumn($conn, 'vehiculos', 'fecha_contrato')) {
        $columns[] = 'fecha_contrato';
        $placeholders[] = '?';
        $types .= 's';
        $params[] = $fechaContrato;
    }

    $sql = "INSERT INTO vehiculos (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $result = $stmt->execute();
    $vehicleId = (int) $conn->insert_id;
    $stmt->close();

    if ($result) {
        return [
            'inserted' => true,
            'reason' => 'Registrado',
            'id_vehiculo' => $vehicleId,
        ];
    }

    return [
        'inserted' => false,
        'reason' => 'Error al insertar el vehiculo',
    ];
}

function updateVehicleByCode(mysqli $conn, array $item, int $clientId, int $companyId): array
{
    $codigo = trim((string) ($item['codigo'] ?? ''));
    if ($codigo === '') {
        return ['updated' => false, 'reason' => 'Codigo vacio'];
    }

    $stmt = $conn->prepare("SELECT id_vehiculo FROM vehiculos WHERE codigo_armorcar = ?");
    $stmt->bind_param('s', $codigo);
    $stmt->execute();
    $result = $stmt->get_result();
    $ids = [];
    while ($row = $result ? $result->fetch_assoc() : null) {
        if (!is_array($row)) {
            break;
        }
        $ids[] = (int) $row['id_vehiculo'];
    }
    $stmt->close();

    if ($ids === []) {
        return ['updated' => false, 'reason' => 'El codigo no existe en la base de datos'];
    }

    $placa = trim((string) ($item['placa'] ?? ''));
    $color = trim((string) ($item['color'] ?? ''));
    $fechaEntrega = trim((string) ($item['fecha_entrega'] ?? ''));
    $fechaContrato = trim((string) ($item['fecha_contrato'] ?? ''));
    $idModelo = (int) ($item['id_modelo'] ?? 0);
    $idMarca = (int) ($item['id_marca'] ?? 0);
    $idBlindaje = (int) ($item['id_nivel_blindaje'] ?? 0);
    $tonalidad = trim((string) ($item['tonalidad'] ?? ''));
    $garantia = (int) ($item['garantia'] ?? 3);
    $empty = '';

    $setParts = [
        'id_cliente = ?',
        'placa = ?',
        'modelo = ?',
        'chasis = ?',
        'anio = ?',
        'color = ?',
        'ruc = ?',
        'razon = ?',
        'fecha_entrega = ?',
        'garantia = ?',
        'marca = ?',
        'nivel_blindaje = ?',
        'tonalidad = ?',
        'id_compania = ?',
    ];
    $types = 'isisssssiiiiii';
    $params = [$clientId, $placa, $idModelo, $empty, $empty, $color, $empty, $empty, $fechaEntrega, $garantia, $idMarca, $idBlindaje, $tonalidad, $companyId];

    if (tableHasColumn($conn, 'vehiculos', 'fecha_contrato')) {
        $setParts[] = 'fecha_contrato = ?';
        $types .= 's';
        $params[] = $fechaContrato;
    }

    $updatedCount = 0;
    foreach ($ids as $vehicleId) {
        $sql = "UPDATE vehiculos SET " . implode(', ', $setParts) . " WHERE id_vehiculo = ?";
        $stmt = $conn->prepare($sql);
        $localTypes = $types . 'i';
        $localParams = $params;
        $localParams[] = $vehicleId;
        $stmt->bind_param($localTypes, ...$localParams);
        $result = $stmt->execute();
        $stmt->close();
        if ($result) {
            $updatedCount++;
        }
    }

    if ($updatedCount > 0) {
        return [
            'updated' => true,
            'updated_count' => $updatedCount,
            'reason' => 'Datos actualizados',
        ];
    }

    return [
        'updated' => false,
        'reason' => 'Error al actualizar los vehiculos existentes',
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Previsualizador de Excel | ARMORCAR</title>
    <style>
        :root {
            --bg: #f5f7fb;
            --surface: #ffffff;
            --surface-2: #f9fafb;
            --text: #14213d;
            --muted: #6b7280;
            --line: #d7deea;
            --brand: #c36d15;
            --brand-dark: #9c550f;
            --danger: #c2410c;
            --danger-bg: #fff7ed;
            --success: #166534;
            --success-bg: #f0fdf4;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background:
                radial-gradient(circle at top right, rgba(195, 109, 21, 0.10), transparent 28%),
                linear-gradient(180deg, #fbfcff 0%, var(--bg) 100%);
            color: var(--text);
        }

        .page {
            max-width: 1360px;
            margin: 0 auto;
            padding: 32px 20px 48px;
        }

        .hero {
            background: linear-gradient(135deg, #1c1f26 0%, #2f3f58 54%, var(--brand) 100%);
            color: #fff;
            border-radius: 22px;
            padding: 28px;
            box-shadow: 0 20px 50px rgba(20, 33, 61, 0.16);
        }

        .hero h1 {
            margin: 0 0 8px;
            font-size: 30px;
            line-height: 1.1;
        }

        .hero p {
            margin: 0;
            color: rgba(255, 255, 255, 0.88);
            max-width: 760px;
            line-height: 1.5;
        }

        .card {
            margin-top: 22px;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 20px;
            box-shadow: 0 16px 38px rgba(20, 33, 61, 0.06);
            overflow: hidden;
        }

        .card-header {
            padding: 22px 24px 10px;
        }

        .card-header h2 {
            margin: 0 0 6px;
            font-size: 20px;
        }

        .card-header p {
            margin: 0;
            color: var(--muted);
        }

        .card-body {
            padding: 24px;
        }

        .upload-form {
            display: grid;
            grid-template-columns: minmax(240px, 1fr) auto;
            gap: 14px;
            align-items: end;
        }

        .share-form {
            display: grid;
            grid-template-columns: minmax(240px, 1fr) auto;
            gap: 14px;
            align-items: end;
            margin-top: 18px;
        }

        .field label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .field input[type="file"] {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--surface-2);
        }

        .button {
            border: 0;
            border-radius: 14px;
            background: var(--brand);
            color: #fff;
            font-weight: 700;
            padding: 14px 20px;
            cursor: pointer;
            min-width: 180px;
            transition: background .18s ease;
        }

        .button:hover {
            background: var(--brand-dark);
        }

        .radio-group {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--surface-2);
        }

        .radio-group label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        .alert {
            margin-top: 18px;
            padding: 14px 16px;
            border-radius: 14px;
            border: 1px solid transparent;
            font-weight: 500;
        }

        .alert-error {
            background: var(--danger-bg);
            color: var(--danger);
            border-color: #fdba74;
        }

        .alert-success {
            background: var(--success-bg);
            color: var(--success);
            border-color: #86efac;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(150px, 1fr));
            gap: 12px;
            margin-top: 18px;
        }

        .meta-item {
            background: var(--surface-2);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 14px 16px;
        }

        .meta-label {
            display: block;
            color: var(--muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: 6px;
        }

        .meta-value {
            font-size: 16px;
            font-weight: 700;
            word-break: break-word;
        }

        .table-wrap {
            margin-top: 18px;
            border: 1px solid var(--line);
            border-radius: 18px;
            overflow: auto;
            background: #fff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 920px;
        }

        thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: #eef2f7;
            color: #24324a;
            text-align: left;
            padding: 12px 14px;
            border-bottom: 1px solid var(--line);
            font-size: 13px;
            white-space: nowrap;
        }

        tbody td {
            padding: 11px 14px;
            border-bottom: 1px solid #edf1f6;
            vertical-align: top;
            font-size: 13px;
            color: #23324b;
        }

        .status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 92px;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .03em;
        }

        .status-ok {
            color: #166534;
            background: #dcfce7;
        }

        .status-no {
            color: #9a3412;
            background: #ffedd5;
        }

        tbody tr:nth-child(even) td {
            background: #fbfcfe;
        }

        .empty-state {
            padding: 28px;
            color: var(--muted);
            text-align: center;
        }

        .share-box {
            margin-top: 18px;
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #f8fafc;
        }

        .share-link {
            display: block;
            margin-top: 8px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #ffffff;
            border: 1px solid var(--line);
            color: #1d4ed8;
            word-break: break-all;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 820px) {
            .upload-form {
                grid-template-columns: 1fr;
            }

            .button {
                width: 100%;
            }

            .meta-grid {
                grid-template-columns: repeat(2, minmax(140px, 1fr));
            }

            .hero h1 {
                font-size: 25px;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <section class="hero">
            <h1>Previsualizador de Excel</h1>
            <p>Sube un archivo Excel para leer sus datos y mostrarlos en una tabla dentro de esta misma ventana. Esta pantalla sirve para inspeccionar rapidamente el contenido antes de hacer cruces o migraciones.</p>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Cargar archivo</h2>
                <p>Formatos soportados: <strong>.xlsx</strong> y <strong>.csv</strong>.</p>
            </div>
            <div class="card-body">
                <form class="upload-form" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_excel">
                    <div class="field">
                        <label for="excel_file">Selecciona el archivo</label>
                        <input id="excel_file" name="excel_file" type="file" accept=".xlsx,.csv" required>
                    </div>
                    <button class="button" type="submit">Subir y mostrar</button>
                </form>

                <?php if ($errorMessage !== ''): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <?php if ($successMessage !== ''): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <?php if ($fileMeta !== null): ?>
                    <div class="meta-grid">
                        <div class="meta-item">
                            <span class="meta-label">Archivo</span>
                            <span class="meta-value"><?php echo htmlspecialchars($fileMeta['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Formato</span>
                            <span class="meta-value"><?php echo htmlspecialchars((string) $fileMeta['extension'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Columnas</span>
                            <span class="meta-value"><?php echo (int) $fileMeta['columns']; ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Filas</span>
                            <span class="meta-value"><?php echo (int) $fileMeta['rows']; ?></span>
                        </div>
                    </div>

                    <form class="share-form" method="post">
                        <input type="hidden" name="action" value="create_share_link">
                        <div class="field">
                            <label>Acceso del link compartido</label>
                            <div class="radio-group">
                                <label>
                                    <input type="radio" name="share_access_mode" value="same_ip" <?php echo (($shareMeta['access_mode'] ?? 'same_ip') === 'same_ip') ? 'checked' : ''; ?>>
                                    Solo misma IP publica
                                </label>
                                <label>
                                    <input type="radio" name="share_access_mode" value="public" <?php echo (($shareMeta['access_mode'] ?? '') === 'public') ? 'checked' : ''; ?>>
                                    Cualquiera con el link
                                </label>
                            </div>
                        </div>
                        <button class="button" type="submit">Generar link</button>
                    </form>

                    <?php if ($shareUrl !== ''): ?>
                        <div class="share-box">
                            <strong>Link compartido listo</strong>
                            <a class="share-link" href="<?php echo htmlspecialchars($shareUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars($shareUrl, ENT_QUOTES, 'UTF-8'); ?></a>
                            <div class="meta-grid" style="margin-top:14px;">
                                <div class="meta-item">
                                    <span class="meta-label">Acceso</span>
                                    <span class="meta-value"><?php echo htmlspecialchars(getShareAccessLabel($shareMeta), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">IP origen</span>
                                    <span class="meta-value"><?php echo htmlspecialchars((string) ($shareMeta['creator_ip'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">Creado</span>
                                    <span class="meta-value"><?php echo htmlspecialchars((string) ($shareMeta['created_at'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">Expira</span>
                                    <span class="meta-value"><?php echo htmlspecialchars((string) ($shareMeta['expires_at'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Propietarios</h2>
                <p>Se muestra unicamente cada propietario con su lista de codigo y placa.</p>
            </div>
            <div class="card-body">
                <?php $ownerPreviewGroups = buildOwnerPreviewGroups($tableHeaders, $tableRows, $entityImportRows); ?>
                <?php if ($ownerPreviewGroups !== []): ?>
                    <div style="display:grid; gap:18px;">
                        <?php foreach ($ownerPreviewGroups as $group): ?>
                            <div style="border:1px solid #dbe3ef; border-radius:16px; padding:18px; background:#f8fbff;">
                                <h3 style="margin:0 0 12px; font-size:18px;">
                                    <?php echo htmlspecialchars((string) $group['propietario'], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>
                                <div class="table-wrap">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Codigo</th>
                                                <th>Placa</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (($group['vehiculos'] ?? []) as $vehicle): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars((string) ($vehicle['codigo'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                                    <td><?php echo htmlspecialchars((string) ($vehicle['placa'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">Todavia no hay datos cargados. Sube un archivo para visualizar propietarios, codigos y placas.</div>
                <?php endif; ?>
            </div>
        </section>

    </div>
</body>
</html>
