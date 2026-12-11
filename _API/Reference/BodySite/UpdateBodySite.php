<?php

declare(strict_types=1);

// ============================================================================
// KONFIGURASI AWAL & ZONA WAKTU
// Menetapkan zona waktu UTC sesuai standar penyimpanan database,
// serta batas waktu eksekusi dan memori untuk proses update body site.
// ============================================================================
date_default_timezone_set('UTC');

@set_time_limit(60);
@ini_set('memory_limit', '256M');

// ============================================================================
// AUTOLOADER & KONFIGURASI
// Memuat autoloader Composer untuk pustaka PhpSpreadsheet,
// koneksi database (PDO), helper API, dan rate limiter.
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
// pada endpoint update body site.
// ============================================================================
$Limiter = new RateLimiter($Conn);
$Limiter->check('update_bodysite');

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
// VALIDASI ID BODY SITE
// Mengambil parameter `id_body_site` dari query string. ID harus berupa
// integer positif, jika tidak akan menghasilkan HTTP 422.
// ============================================================================
$bodySiteId = isset($_GET['id_body_site']) ? (int) $_GET['id_body_site'] : 0;
if ($bodySiteId <= 0) {
    sendJsonError(422, 'id_body_site is required and must be a positive integer');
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
$bodySiteName = isset($requestBody['body_site_name']) && is_string($requestBody['body_site_name'])
    ? trim($requestBody['body_site_name'])
    : null;
$bodySiteDisplay = isset($requestBody['body_site_display']) && is_string($requestBody['body_site_display'])
    ? trim($requestBody['body_site_display'])
    : null;
$bodySiteCode = isset($requestBody['body_site_code']) && is_string($requestBody['body_site_code'])
    ? trim($requestBody['body_site_code'])
    : null;
$bodySiteSystem = isset($requestBody['body_site_system']) && is_string($requestBody['body_site_system'])
    ? trim($requestBody['body_site_system'])
    : null;

// ============================================================================
// VALIDASI PANJANG FIELD
// Memastikan panjang string tidak melebihi batas kolom database.
// ============================================================================
if ($bodySiteName !== null && mb_strlen($bodySiteName) > 255) {
    sendJsonError(422, 'The body_site_name field must not exceed 255 characters');
}
if ($bodySiteDisplay !== null && mb_strlen($bodySiteDisplay) > 255) {
    sendJsonError(422, 'The body_site_display field must not exceed 255 characters');
}
if ($bodySiteCode !== null && mb_strlen($bodySiteCode) > 255) {
    sendJsonError(422, 'The body_site_code field must not exceed 255 characters');
}
if ($bodySiteSystem !== null && mb_strlen($bodySiteSystem) > 65535) {
    sendJsonError(422, 'The body_site_system field is too long');
}

// ============================================================================
// VALIDASI MINIMAL SATU FIELD
// Minimal satu field harus disediakan untuk dilakukan update,
// jika semua field kosong akan menghasilkan HTTP 422.
// ============================================================================
if ($bodySiteName === null && $bodySiteDisplay === null && $bodySiteCode === null && $bodySiteSystem === null) {
    sendJsonError(422, 'At least one field must be provided for update');
}

try {
    // ========================================================================
    // VALIDASI TOKEN APLIKASI & KEDALUWARSA
    // Memastikan token aplikasi terdaftar dan belum kedaluwarsa dibandingkan
    // dengan waktu UTC saat ini.
    // ========================================================================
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
    // Memastikan account token aktif dan belum kedaluwarsa, lalu mengambil
    // accountId yang akan digunakan sebagai author data body site.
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

    $accountId = (int) $sessionData['accountId'];

    // ========================================================================
    // CEK KEADAAN BODY SITE
    // Memastikan body site dengan ID yang diminta tersedia dalam database
    // (404 Not Found jika tidak ada).
    // ========================================================================
    $stmt = $Conn->prepare('SELECT id_body_site FROM body_site WHERE id_body_site = :id LIMIT 1');
    $stmt->execute([':id' => $bodySiteId]);
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        sendJsonError(404, 'Body site not found');
    }

    // ========================================================================
    // CEK DUPLIKASI NAMA BODY SITE
    // Jika nama body site diubah, cek apakah nama baru sudah digunakan oleh
    // body site lain (409 Conflict).
    // ========================================================================
    if ($bodySiteName !== null) {
        $stmt = $Conn->prepare('SELECT id_body_site FROM body_site WHERE body_site_name = :name AND id_body_site <> :id LIMIT 1');
        $stmt->execute([':name' => $bodySiteName, ':id' => $bodySiteId]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            sendJsonError(409, 'A body site with this name already exists');
        }
    }

    // ========================================================================
    // SIAPKAN FIELD DAN PARAMETER UPDATE
    // Membangun daftar field yang akan diupdate beserta nilainya,
    // hanya untuk field yang disediakan dalam request.
    // ========================================================================
    $fields = [];
    $params = [':id' => $bodySiteId];

    if ($bodySiteName !== null) {
        $fields[] = 'body_site_name = :name';
        $params[':name'] = $bodySiteName;
    }
    if ($bodySiteDisplay !== null) {
        $fields[] = 'body_site_display = :display';
        $params[':display'] = $bodySiteDisplay;
    }
    if ($bodySiteCode !== null) {
        $fields[] = 'body_site_code = :code';
        $params[':code'] = $bodySiteCode;
    }
    if ($bodySiteSystem !== null) {
        $fields[] = 'body_site_system = :system';
        $params[':system'] = $bodySiteSystem;
    }

    $fields[] = 'datetime_update = :datetimeUpdate';
    $params[':datetimeUpdate'] = gmdate('Y-m-d H:i:s');

    // ========================================================================
    // EXECUTE UPDATE DATA
    // Menjalankan query UPDATE pada tabel `body_site` menggunakan prepared
    // statement dengan parameter yang telah disiapkan.
    // ========================================================================
    $sql = 'UPDATE body_site SET ' . implode(', ', $fields) . ' WHERE id_body_site = :id';
    $stmt = $Conn->prepare($sql);
    $stmt->execute($params);

    // ========================================================================
    // OUTPUT RESPONSE SUKSES
    // Membersihkan output buffer, mengatur header JSON, dan mengirim response
    // HTTP 200 beserta informasi body site yang telah diupdate.
    // ========================================================================
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'response' => ['message' => 'Body site updated successfully', 'code' => 200],
        'metadata' => [
            'id_body_site' => $bodySiteId,
            'updated_at' => $params[':datetimeUpdate'],
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    // ========================================================================
    // ERROR HANDLING
    // Mencatat error ke log server dan mengembalikan response JSON 500.
    // ========================================================================
    error_log('[UpdateBodySite] ' . $e->getMessage());
    sendJsonError(500, 'Internal Server Error');
}
