<?php

declare(strict_types=1);

// Samakan zona waktu dengan skema database (UTC)
date_default_timezone_set('UTC');

// Atur batas waktu dan memori untuk memproses file Excel wilayah
@set_time_limit(240);
@ini_set('memory_limit', '512M');

// Muat resource koneksi, helper, dan rate limiter proyek
include '../../../_Config/Connection.php';
include '../../../_Config/Helper.php';
require '../../../_Config/RateLimiter.php';

/**
 * Mengirimkan respons JSON dan menghentikan eksekusi skrip.
 */
function sendJsonResponse(int $code, string $message, array $metadata = []): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'response' => [
            'message' => $message,
            'code'    => $code,
        ],
        'metadata' => $metadata,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Mengonversi nilai ukuran pada php.ini (misalnya "64M" atau "1G") menjadi byte.
 */
function parseIniSizeToBytes(string $size): int
{
    $size = trim($size);
    if ($size === '' || $size === '-1') {
        return PHP_INT_MAX;
    }

    $unit = strtolower(substr($size, -1));
    $number = (float) $size;

    return match ($unit) {
        'g'     => (int) round($number * 1024 * 1024 * 1024),
        'm'     => (int) round($number * 1024 * 1024),
        'k'     => (int) round($number * 1024),
        default => (int) round($number),
    };
}

/**
 * Mengonversi referensi sel Excel (misalnya "A", "L", "AA") ke indeks kolom berbasis 0.
 */
function columnLetterToIndex(string $cellRef): int
{
    $letters = preg_replace('/[^A-Z]/i', '', strtoupper($cellRef)) ?? '';
    $index = 0;
    $len = strlen($letters);

    for ($i = 0; $i < $len; $i++) {
        $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
    }

    return max(0, $index - 1);
}

/**
 * Memuat sharedStrings.xml dari arsip .xlsx ke array string.
 */
function loadXlsxSharedStrings(ZipArchive $zip): array
{
    $strings = [];
    $xmlContent = $zip->getFromName('xl/sharedStrings.xml');
    if ($xmlContent === false) {
        return $strings;
    }

    $reader = new XMLReader();
    $reader->XML($xmlContent, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT);

    while ($reader->read()) {
        if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
            $node = $reader->expand();
            if ($node !== false) {
                $text = '';
                foreach ($node->getElementsByTagName('t') as $tNode) {
                    $text .= $tNode->textContent;
                }
                $strings[] = $text;
            }
        }
    }

    $reader->close();
    return $strings;
}

/**
 * Menyimpan batch data provinsi ke tabel region_province lalu mengosongkan array batch.
 */
function flushProvinceBatch(PDO $pdo, array &$batch): void
{
    if (empty($batch)) {
        return;
    }

    $placeholders = [];
    $params = [];

    foreach ($batch as $idx => $item) {
        $placeholders[] = "(:id_{$idx}, :name_{$idx}, :bps_{$idx})";
        $params[":id_{$idx}"]   = $item['id'];
        $params[":name_{$idx}"] = $item['name'];
        $params[":bps_{$idx}"]  = $item['bps'];
    }

    $sql = 'INSERT INTO region_province (provinceId, name, bps) VALUES '
        . implode(', ', $placeholders)
        . ' ON DUPLICATE KEY UPDATE name = VALUES(name), bps = VALUES(bps)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $batch = [];
}

/**
 * Menyimpan batch data kabupaten/kota ke tabel region_city lalu mengosongkan array batch.
 * Selalu flush provinsi terlebih dahulu agar foreign key id_prov terpenuhi.
 */
function flushCityBatch(PDO $pdo, array &$cityBatch, array &$provinceBatch): void
{
    if (empty($cityBatch)) {
        return;
    }

    flushProvinceBatch($pdo, $provinceBatch);

    $placeholders = [];
    $params = [];

    foreach ($cityBatch as $idx => $item) {
        $placeholders[] = "(:id_{$idx}, :name_{$idx}, :bps_{$idx}, :provinceId_{$idx})";
        $params[":id_{$idx}"]         = $item['id'];
        $params[":name_{$idx}"]       = $item['name'];
        $params[":bps_{$idx}"]        = $item['bps'];
        $params[":provinceId_{$idx}"] = $item['provinceId'];
    }

    $sql = 'INSERT INTO region_city (cityId, name, bps, provinceId) VALUES '
        . implode(', ', $placeholders)
        . ' ON DUPLICATE KEY UPDATE name = VALUES(name), bps = VALUES(bps), provinceId = VALUES(provinceId)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cityBatch = [];
}

/**
 * Menyimpan batch data kecamatan ke tabel region_district lalu mengosongkan array batch.
 * Selalu flush kabupaten dan provinsi terlebih dahulu agar foreign key cityId terpenuhi.
 */
function flushDistrictBatch(PDO $pdo, array &$districtBatch, array &$cityBatch, array &$provinceBatch): void
{
    if (empty($districtBatch)) {
        return;
    }

    flushCityBatch($pdo, $cityBatch, $provinceBatch);

    $placeholders = [];
    $params = [];

    foreach ($districtBatch as $idx => $item) {
        $placeholders[] = "(:id_{$idx}, :name_{$idx}, :bps_{$idx}, :cityId_{$idx})";
        $params[":id_{$idx}"]     = $item['id'];
        $params[":name_{$idx}"]   = $item['name'];
        $params[":bps_{$idx}"]    = $item['bps'];
        $params[":cityId_{$idx}"] = $item['cityId'];
    }

    $sql = 'INSERT INTO region_district (districtId, name, bps, cityId) VALUES '
        . implode(', ', $placeholders)
        . ' ON DUPLICATE KEY UPDATE name = VALUES(name), bps = VALUES(bps), cityId = VALUES(cityId)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $districtBatch = [];
}

/**
 * Menyimpan batch data desa/kelurahan ke tabel region_village lalu mengosongkan array batch.
 * Selalu flush kecamatan, kabupaten, dan provinsi terlebih dahulu agar foreign key districtId terpenuhi.
 */
function flushVillageBatch(
    PDO $pdo,
    array &$villageBatch,
    array &$districtBatch,
    array &$cityBatch,
    array &$provinceBatch
): void {
    if (empty($villageBatch)) {
        return;
    }

    flushDistrictBatch($pdo, $districtBatch, $cityBatch, $provinceBatch);

    $placeholders = [];
    $params = [];

    foreach ($villageBatch as $idx => $item) {
        $placeholders[] = "(:id_{$idx}, :name_{$idx}, :bps_{$idx}, :districtId_{$idx})";
        $params[":id_{$idx}"]         = $item['id'];
        $params[":name_{$idx}"]       = $item['name'];
        $params[":bps_{$idx}"]        = $item['bps'];
        $params[":districtId_{$idx}"] = $item['districtId'];
    }

    $sql = 'INSERT INTO region_village (villageId, name, bps, districtId) VALUES '
        . implode(', ', $placeholders)
        . ' ON DUPLICATE KEY UPDATE name = VALUES(name), bps = VALUES(bps), districtId = VALUES(districtId)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $villageBatch = [];
}

// Jalankan rate limiter untuk endpoint import_region
$Limiter = new RateLimiter($Conn);
$Limiter->check('import_region');

// Validasi metode request harus POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(405, 'Request method is not allowed');
}

// Ambil dan validasi token aplikasi pada header
$apiToken = getRequestHeader('token');
if (empty($apiToken)) {
    sendJsonResponse(401, 'Application token is required');
}

$stagedFile = null;
$zip = null;
$sheetReader = null;

try {
    // 1. Validasi token dan masa berlaku pada tabel api_token & api_key
    $stmt = $Conn->prepare(
        "SELECT t.*, k.client_id, k.api_name, k.id_api_key
         FROM api_token t
         JOIN api_key k ON t.id_api_key = k.id_api_key
         WHERE t.token = :token
         LIMIT 1"
    );
    $stmt->execute([':token' => $apiToken]);
    $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tokenData) {
        sendJsonResponse(401, 'Token is invalid');
    }

    $nowUtc = gmdate('Y-m-d H:i:s');
    if ($tokenData['datetime_expired'] < $nowUtc) {
        sendJsonResponse(401, 'Token has expired');
    }

    // 2. Cek batas ukuran POST di php.ini dan keberadaan field $_FILES['file']
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $postMaxRaw = (string) ini_get('post_max_size');
    $uploadMaxRaw = (string) ini_get('upload_max_filesize');
    $postMaxBytes = parseIniSizeToBytes($postMaxRaw);

    if ($contentLength > 0 && $contentLength > $postMaxBytes) {
        sendJsonResponse(413, "Ukuran request melebihi post_max_size ({$postMaxRaw}) pada php.ini.", [
            'content_length'      => $contentLength,
            'post_max_size'       => $postMaxRaw,
            'upload_max_filesize' => $uploadMaxRaw,
        ]);
    }

    if (!isset($_FILES['file'])) {
        sendJsonResponse(400, "Field 'file' tidak ditemukan dalam request.", [
            'received_files_keys' => array_keys($_FILES),
            'upload_max_filesize' => $uploadMaxRaw,
            'post_max_size'       => $postMaxRaw,
        ]);
    }

    $uploadedFile = $_FILES['file'];
    $uploadErrCode = (int) ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE);

    // 3. Tangani error upload secara spesifik
    if ($uploadErrCode !== UPLOAD_ERR_OK) {
        $uploadErrorMessages = [
            UPLOAD_ERR_INI_SIZE   => "Ukuran file melebihi upload_max_filesize ({$uploadMaxRaw}) di php.ini.",
            UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas MAX_FILE_SIZE pada form.',
            UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian (koneksi terputus atau dibatalkan).',
            UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang dipilih pada field "file".',
            UPLOAD_ERR_NO_TMP_DIR => 'Direktori temporary upload PHP tidak ditemukan di server.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk server.',
            UPLOAD_ERR_EXTENSION  => 'Upload dihentikan oleh ekstensi PHP.',
        ];

        $message = $uploadErrorMessages[$uploadErrCode]
            ?? "Kesalahan saat mengunggah file (kode error: {$uploadErrCode}).";

        sendJsonResponse(400, $message, [
            'upload_error_code'   => $uploadErrCode,
            'file_name'           => $uploadedFile['name'] ?? '',
            'upload_max_filesize' => $uploadMaxRaw,
            'post_max_size'       => $postMaxRaw,
        ]);
    }

    if (empty($uploadedFile['tmp_name']) || !is_uploaded_file($uploadedFile['tmp_name'])) {
        sendJsonResponse(400, 'File sementara hasil unggahan tidak valid.');
    }

    // Batasi ukuran file maksimal 20 MB
    $maxAllowedBytes = 20 * 1024 * 1024;
    $fileSize = (int) ($uploadedFile['size'] ?? 0);
    if ($fileSize <= 0 || $fileSize > $maxAllowedBytes) {
        sendJsonResponse(422, 'Ukuran file harus lebih dari 0 dan maksimal 20 MB.', [
            'file_size' => $fileSize,
        ]);
    }

    // Validasi ekstensi .xlsx
    $fileExtension = strtolower(pathinfo((string) ($uploadedFile['name'] ?? ''), PATHINFO_EXTENSION));
    if ($fileExtension !== 'xlsx') {
        sendJsonResponse(400, 'Format file harus .xlsx.', [
            'extension' => $fileExtension,
        ]);
    }

    // Pindahkan file ke direktori sementara terkontrol
    $tempBase = tempnam(sys_get_temp_dir(), 'import_wilayah_');
    if ($tempBase === false) {
        throw new RuntimeException('Gagal membuat file sementara.');
    }
    @unlink($tempBase);
    $stagedFile = $tempBase . '.xlsx';

    if (!move_uploaded_file($uploadedFile['tmp_name'], $stagedFile)) {
        throw new RuntimeException('Gagal memindahkan file unggahan ke direktori sementara.');
    }

    // 4. Buka file .xlsx sebagai arsip ZIP dan baca sheet1.xml secara streaming
    $zip = new ZipArchive();
    if ($zip->open($stagedFile) !== true) {
        sendJsonResponse(422, 'File .xlsx tidak dapat dibuka atau rusak.');
    }

    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($sheetXml === false) {
        sendJsonResponse(422, 'Worksheet pertama (xl/worksheets/sheet1.xml) tidak ditemukan pada file Excel.');
    }

    $sharedStrings = loadXlsxSharedStrings($zip);

    $sheetReader = new XMLReader();
    $sheetReader->XML($sheetXml, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT);

    // Cache ID induk untuk menghindari penulisan berulang untuk provinsi/kabupaten/kecamatan yang sama
    $seenProvinces = [];
    $seenCities = [];
    $seenDistricts = [];

    // Buffer batch per 250 baris
    $provinceBatch = [];
    $cityBatch = [];
    $districtBatch = [];
    $villageBatch = [];
    $batchSize = 250;

    $imported = 0;
    $errors = [];
    $maxErrors = 50;
    $hasDataRows = false;
    $headerChecked = false;
    $rowCounter = 0;

    // 5. Mulai transaksi database pada koneksi $Conn (rzf_medis)
    $Conn->beginTransaction();

    while ($sheetReader->read()) {
        if ($sheetReader->nodeType !== XMLReader::ELEMENT || $sheetReader->localName !== 'row') {
            continue;
        }

        $rowCounter++;
        $rowNode = $sheetReader->expand();
        if ($rowNode === false) {
            continue;
        }

        $rowValues = [];
        foreach ($rowNode->getElementsByTagName('c') as $cellNode) {
            $cellRef = (string) $cellNode->getAttribute('r');
            $colIdx = columnLetterToIndex($cellRef);
            $cellType = (string) $cellNode->getAttribute('t');

            $rawValue = '';
            $vNodes = $cellNode->getElementsByTagName('v');
            if ($vNodes->length > 0) {
                $rawValue = (string) $vNodes->item(0)->textContent;
            } elseif ($cellType === 'inlineStr') {
                $tNodes = $cellNode->getElementsByTagName('t');
                if ($tNodes->length > 0) {
                    $rawValue = (string) $tNodes->item(0)->textContent;
                }
            }

            if ($cellType === 's') {
                $strIdx = (int) $rawValue;
                $rawValue = $sharedStrings[$strIdx] ?? '';
            }

            $rowValues[$colIdx] = trim($rawValue);
        }

        // Baris pertama dianggap sebagai header
        if (!$headerChecked) {
            $headerChecked = true;
            if (count($rowValues) < 12) {
                if ($Conn->inTransaction()) {
                    $Conn->rollBack();
                }
                sendJsonResponse(422, 'File Excel harus memiliki minimal 12 kolom.', [
                    'detected_columns' => count($rowValues),
                ]);
            }
            continue;
        }

        // 0: Id Provinsi, 1: Nama Provinsi, 2: Kode BPS Provinsi
        // 3: ID Kabupaten/Kota, 4: Nama Kabupaten/Kota, 5: Kode BPS Kabupaten/Kota
        // 6: ID Kecamatan, 7: Nama Kecamatan, 8: Kode BPS Kecamatan
        // 9: ID Desa, 10: Nama Desa, 11: Kode BPS Desa
        $provId      = $rowValues[0] ?? '';
        $provNama    = $rowValues[1] ?? '';
        $provKodeBps = $rowValues[2] ?? '';
        $kabId       = $rowValues[3] ?? '';
        $kabNama     = $rowValues[4] ?? '';
        $kabKodeBps  = $rowValues[5] ?? '';
        $kecId       = $rowValues[6] ?? '';
        $kecNama     = $rowValues[7] ?? '';
        $kecKodeBps  = $rowValues[8] ?? '';
        $kelId       = $rowValues[9] ?? '';
        $kelNama     = $rowValues[10] ?? '';
        $kelKodeBps  = $rowValues[11] ?? '';

        // Lewati baris yang seluruh kolomnya kosong
        if (
            $provId === '' && $provNama === '' && $provKodeBps === '' &&
            $kabId === '' && $kabNama === '' && $kabKodeBps === '' &&
            $kecId === '' && $kecNama === '' && $kecKodeBps === '' &&
            $kelId === '' && $kelNama === '' && $kelKodeBps === ''
        ) {
            continue;
        }

        $hasDataRows = true;

        // Validasi data wajib provinsi
        if ($provId === '' || $provNama === '' || $provKodeBps === '') {
            if (count($errors) < $maxErrors) {
                $errors[] = "Baris {$rowCounter}: Id Provinsi, Nama Provinsi, dan Kode BPS Provinsi wajib diisi.";
            }
            continue;
        }

        // Validasi format angka pada ID wilayah
        if (!ctype_digit($provId)) {
            if (count($errors) < $maxErrors) {
                $errors[] = "Baris {$rowCounter}: Id Provinsi harus berupa angka.";
            }
            continue;
        }
        if ($kabId !== '' && !ctype_digit($kabId)) {
            if (count($errors) < $maxErrors) {
                $errors[] = "Baris {$rowCounter}: ID Kabupaten/Kota harus berupa angka.";
            }
            continue;
        }
        if ($kecId !== '' && !ctype_digit($kecId)) {
            if (count($errors) < $maxErrors) {
                $errors[] = "Baris {$rowCounter}: ID Kecamatan harus berupa angka.";
            }
            continue;
        }
        if ($kelId !== '' && !ctype_digit($kelId)) {
            if (count($errors) < $maxErrors) {
                $errors[] = "Baris {$rowCounter}: ID Desa harus berupa angka.";
            }
            continue;
        }

        // Validasi kelengkapan relasi hierarki
        if (($kabId !== '' || $kabNama !== '') && ($kabId === '' || $kabNama === '')) {
            if (count($errors) < $maxErrors) {
                $errors[] = "Baris {$rowCounter}: ID Kabupaten/Kota dan Nama Kabupaten/Kota harus diisi berpasangan.";
            }
            continue;
        }
        if (($kecId !== '' || $kecNama !== '') && ($kecId === '' || $kecNama === '' || $kabId === '')) {
            if (count($errors) < $maxErrors) {
                $errors[] = "Baris {$rowCounter}: Kecamatan membutuhkan ID Kabupaten/Kota, ID Kecamatan, dan Nama Kecamatan.";
            }
            continue;
        }
        if (($kelId !== '' || $kelNama !== '') && ($kelId === '' || $kelNama === '' || $kecId === '')) {
            if (count($errors) < $maxErrors) {
                $errors[] = "Baris {$rowCounter}: Desa membutuhkan ID Kecamatan, ID Desa, dan Nama Desa.";
            }
            continue;
        }

        $provIdInt = (int) $provId;

        if (!isset($seenProvinces[$provIdInt])) {
            $provinceBatch[] = [
                'id'   => $provIdInt,
                'name' => mb_substr($provNama, 0, 50),
                'bps'  => mb_substr($provKodeBps, 0, 11),
            ];
            $seenProvinces[$provIdInt] = true;
            if (count($provinceBatch) >= $batchSize) {
                flushProvinceBatch($Conn, $provinceBatch);
            }
        }

        if ($kabId !== '' && $kabNama !== '') {
            $kabIdInt = (int) $kabId;
            if (!isset($seenCities[$kabIdInt])) {
                $cityBatch[] = [
                    'id'         => $kabIdInt,
                    'name'       => mb_substr($kabNama, 0, 35),
                    'bps'        => mb_substr($kabKodeBps, 0, 8),
                    'provinceId' => $provIdInt,
                ];
                $seenCities[$kabIdInt] = true;
                if (count($cityBatch) >= $batchSize) {
                    flushCityBatch($Conn, $cityBatch, $provinceBatch);
                }
            }
        }

        if ($kecId !== '' && $kecNama !== '' && $kabId !== '') {
            $kecIdInt = (int) $kecId;
            if (!isset($seenDistricts[$kecIdInt])) {
                $districtBatch[] = [
                    'id'     => $kecIdInt,
                    'name'   => mb_substr($kecNama, 0, 31),
                    'bps'    => mb_substr($kecKodeBps, 0, 7),
                    'cityId' => (int) $kabId,
                ];
                $seenDistricts[$kecIdInt] = true;
                if (count($districtBatch) >= $batchSize) {
                    flushDistrictBatch($Conn, $districtBatch, $cityBatch, $provinceBatch);
                }
            }
        }

        if ($kelId !== '' && $kelNama !== '' && $kecId !== '') {
            $villageBatch[] = [
                'id'         => (int) $kelId,
                'name'       => mb_substr($kelNama, 0, 225),
                'bps'        => mb_substr($kelKodeBps, 0, 20),
                'districtId' => (int) $kecId,
            ];
            if (count($villageBatch) >= $batchSize) {
                flushVillageBatch($Conn, $villageBatch, $districtBatch, $cityBatch, $provinceBatch);
            }
        }

        $imported++;
    }

    $sheetReader->close();
    $sheetReader = null;
    $zip->close();
    $zip = null;

    if (!$hasDataRows) {
        if ($Conn->inTransaction()) {
            $Conn->rollBack();
        }
        sendJsonResponse(422, 'File Excel tidak memiliki baris data setelah header.');
    }

    if (!empty($errors)) {
        if ($Conn->inTransaction()) {
            $Conn->rollBack();
        }
        sendJsonResponse(422, 'Beberapa data gagal divalidasi.', [
            'imported' => 0,
            'errors'   => $errors,
        ]);
    }

    // Flush seluruh sisa batch dari tingkat tertinggi ke terendah
    flushVillageBatch($Conn, $villageBatch, $districtBatch, $cityBatch, $provinceBatch);
    flushDistrictBatch($Conn, $districtBatch, $cityBatch, $provinceBatch);
    flushCityBatch($Conn, $cityBatch, $provinceBatch);
    flushProvinceBatch($Conn, $provinceBatch);

    $Conn->commit();

    sendJsonResponse(200, 'Data wilayah berhasil diimpor', [
        'imported_rows' => $imported,
        'provinces'     => count($seenProvinces),
        'cities'        => count($seenCities),
        'districts'     => count($seenDistricts),
    ]);
} catch (Throwable $e) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[ImportWilayah] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    sendJsonResponse(500, 'Internal Server Error', [
        'debug_error' => $e->getMessage(),
    ]);
} finally {
    if ($sheetReader instanceof XMLReader) {
        @$sheetReader->close();
    }
    if ($zip instanceof ZipArchive) {
        @$zip->close();
    }
    if (is_string($stagedFile) && is_file($stagedFile)) {
        @unlink($stagedFile);
    }
}