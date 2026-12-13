<?php

declare(strict_types=1);

// ============================================================================
// KONFIGURASI AWAL & ZONA WAKTU
// Menetapkan zona waktu UTC sesuai standar penyimpanan database,
// serta batas waktu eksekusi dan memori untuk proses update ICD.
// ============================================================================
date_default_timezone_set('UTC');

@set_time_limit(60);
@ini_set('memory_limit', '256M');

// ============================================================================
// AUTOLOADER & KONFIGURASI
// Memuat autoloader Composer, koneksi database (PDO), helper API,
// dan rate limiter.
// ============================================================================
require_once __DIR__ . '/../../../vendor/autoload.php';

include '../../../_Config/Connection.php';
include '../../../_Config/Helper.php';
require '../../../_Config/RateLimiter.php';

// ============================================================================
// FUNGSI HELPER RESPONSE ERROR
// Membuat response JSON error dengan membersihkan output buffer,
// mengatur HTTP status code, dan mengeluarkan pesan error dalam bahasa Inggris.
// ============================================================================
function sendJsonError(int $code, string $message, array $metadata = []): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'response' => ['message' => $message, 'code' => $code],
        'metadata' => $metadata,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// RATE LIMITER
// Membatasi jumlah request per interval waktu untuk mencegah penyalahgunaan
// pada endpoint update ICD.
// ============================================================================
// ============================================================================
// VALIDASI METODE REQUEST
// Endpoint ini hanya menerima metode PUT. Method lain akan ditolak dengan
// HTTP 405 Method Not Allowed.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    sendJsonError(405, 'Request method is not allowed');
}

// ============================================================================
// VALIDASI TOKEN APLIKASI & SESSION AKUN
// Menangkap token dari header request. Kedua token (api token dan account
// token) wajib disertakan, jika kosong akan menghasilkan HTTP 401.
// ============================================================================
$apiToken = getRequestHeader('token');
$accountToken = getRequestHeader('account_token');
if ($apiToken === '' || $accountToken === '') {
    sendJsonError(401, $apiToken === '' ? 'Application token is required' : 'Account session token is required');
}

// ============================================================================
// VALIDASI ID ICD
// Mengambil parameter `id_icd` dari query string. ID harus berupa
// integer positif, jika tidak akan menghasilkan HTTP 422.
// ============================================================================
$icdId = isset($_GET['id_icd']) ? (int) $_GET['id_icd'] : 0;
if ($icdId <= 0) {
    sendJsonError(422, 'id_icd is required and must be a positive integer');
}

// ============================================================================
// BACA & VALIDASI BODY REQUEST
// Membaca body JSON dari php://input dan mendekodnya. Jika body tidak valid
// atau bukan array, akan menghasilkan HTTP 400.
// ============================================================================
$raw = file_get_contents('php://input');
$requestBody = decodeApiRequestBody($raw === false ? '' : $raw);
if (!is_array($requestBody)) {
    sendJsonError(400, 'Invalid JSON request body');
}

// ============================================================================
// SANITASI & PERSIAPKAN NILAI FIELD
// Membersihkan spasi berlebih pada setiap field. Semua field opsional diatur
// null jika tidak disediakan atau bukan string.
// ============================================================================
$kode = isset($requestBody['kode']) && is_string($requestBody['kode'])
    ? trim($requestBody['kode'])
    : null;
$longDes = isset($requestBody['long_des']) && is_string($requestBody['long_des'])
    ? trim($requestBody['long_des'])
    : null;
$shortDes = isset($requestBody['short_des']) && is_string($requestBody['short_des'])
    ? trim($requestBody['short_des'])
    : null;
$icdVersion = isset($requestBody['icd']) && is_string($requestBody['icd'])
    ? trim($requestBody['icd'])
    : null;

// ============================================================================
// VALIDASI PANJANG FIELD
// Memastikan panjang string tidak melebihi batas kolom database.
// ============================================================================
if ($kode !== null && mb_strlen($kode) > 50) {
    sendJsonError(422, 'The kode field must not exceed 50 characters');
}
if ($longDes !== null && mb_strlen($longDes) > 255) {
    sendJsonError(422, 'The long_des field must not exceed 255 characters');
}
if ($shortDes !== null && mb_strlen($shortDes) > 255) {
    sendJsonError(422, 'The short_des field must not exceed 255 characters');
}

// ============================================================================
// VALIDASI NILAI ENUM ICD
// Memastikan nilai `icd` salah satu dari ICD9, ICD10, atau ICD11 jika diisi.
// ============================================================================
if ($icdVersion !== null && !in_array($icdVersion, ['ICD9', 'ICD10', 'ICD11'], true)) {
    sendJsonError(422, 'The icd field must be one of: ICD9, ICD10, ICD11');
}

// ============================================================================
// VALIDASI MINIMAL SATU FIELD
// Minimal satu field harus disediakan untuk dilakukan update,
// jika semua field kosong akan menghasilkan HTTP 422.
// ============================================================================
// ============================================================================
// VALIDASI TOKEN APLIKASI & KEDALUWARSA
// Memastikan token aplikasi terdaftar dan belum kedaluwarsa dibandingkan
// dengan waktu UTC saat ini.
// ============================================================================
try {
    $stmt = $Conn->prepare(
        "SELECT t.datetime_expired
         FROM api_token t
         INNER JOIN api_key k ON k.id_api_key = t.id_api_key
         WHERE t.token = :token
         LIMIT 1"
    );
    $stmt->execute([':token' => $apiToken]);
    $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);
    $nowUtc = gmdate('Y-m-d H:i:s');
    if (!$tokenData || $tokenData['datetime_expired'] < $nowUtc) {
        sendJsonError(401, 'Application token is invalid or expired');
    }

    // ========================================================================
    // VALIDASI SESSION TOKEN AKUN
    // Memastikan account token aktif dan belum kedaluwarsa.
    // ========================================================================
    $stmt = $Conn->prepare(
        "SELECT accountId
         FROM account_token
         WHERE account_token = :account_token
         AND datetime_expired >= :nowUtc
         LIMIT 1"
    );
    $stmt->execute([':account_token' => $accountToken, ':nowUtc' => $nowUtc]);
    $sessionData = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$sessionData) {
        sendJsonError(401, 'Account session token is invalid or expired');
    }

    // ========================================================================
    // CEK KEADAAN ICD
    // Memastikan ICD dengan ID yang diminta tersedia dalam database
    // (404 Not Found jika tidak ada).
    // ========================================================================
    $stmt = $Conn->prepare('SELECT id_icd FROM icd WHERE id_icd = :id LIMIT 1');
    $stmt->execute([':id' => $icdId]);
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        sendJsonError(404, 'ICD not found');
    }

    // ========================================================================
    // CEK DUPLIKASI KODE ICD
    // Jika kode diubah, cek apakah kode baru sudah digunakan oleh ICD lain
    // (409 Conflict).
    // ========================================================================
    if ($kode !== null) {
        $stmt = $Conn->prepare('SELECT id_icd FROM icd WHERE kode = :kode AND id_icd <> :id LIMIT 1');
        $stmt->execute([':kode' => $kode, ':id' => $icdId]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            sendJsonError(409, 'An ICD with this code already exists');
        }
    }

    // ========================================================================
    // SIAPKAN FIELD DAN PARAMETER UPDATE
    // Membangun daftar field yang akan diupdate beserta nilainya,
    // hanya untuk field yang disediakan dalam request.
    // ========================================================================
    $fields = [];
    $params = [':id' => $icdId];

    if ($kode !== null) {
        $fields[] = 'kode = :kode';
        $params[':kode'] = $kode;
    }
    if ($longDes !== null) {
        $fields[] = 'long_des = :longDes';
        $params[':longDes'] = $longDes;
    }
    if ($shortDes !== null) {
        $fields[] = 'short_des = :shortDes';
        $params[':shortDes'] = $shortDes;
    }
    if ($icdVersion !== null) {
        $fields[] = 'icd = :icdVersion';
        $params[':icdVersion'] = $icdVersion;
    }

    // ========================================================================
    // EXECUTE UPDATE DATA
    // Menjalankan query UPDATE pada tabel `icd` menggunakan prepared
    // statement dengan parameter yang telah disiapkan.
    // ========================================================================
    $sql = 'UPDATE icd SET ' . implode(', ', $fields) . ' WHERE id_icd = :id';
    $stmt = $Conn->prepare($sql);
    $stmt->execute($params);

    // ========================================================================
    // OUTPUT RESPONSE SUKSES
    // Membersihkan output buffer, mengatur header JSON, dan mengirim response
    // HTTP 200 beserta informasi ICD yang telah diupdate.
    // ========================================================================
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'response' => ['message' => 'ICD updated successfully', 'code' => 200],
        'metadata' => [
            'id_icd' => $icdId,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    // ========================================================================
    // ERROR HANDLING
    // Mencatat error ke log server dan mengembalikan response JSON 500.
    // ========================================================================
    error_log('[UpdateIcd] ' . $e->getMessage());
    sendJsonError(500, 'Internal Server Error');
}
