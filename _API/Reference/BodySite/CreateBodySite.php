<?php

declare(strict_types=1);

// ============================================================================
// KONFIGURASI AWAL & ZONA WAKTU
// Menetapkan zona waktu UTC sesuai standar penyimpanan database,
// serta batas waktu eksekusi dan memori untuk proses create body site.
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
// pada endpoint create body site.
// ============================================================================
$Limiter = new RateLimiter($Conn);
$Limiter->check('create_bodysite');

// ============================================================================
// VALIDASI METODE REQUEST
// Endpoint ini hanya menerima metode POST. Method lain akan ditolak dengan
// HTTP 405 Method Not Allowed.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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
// VALIDASI FIELD WAJIB
// Field `body_site_name` wajib diisi dan harus berupa string non-kosong.
// ============================================================================
foreach (['body_site_name'] as $field) {
    if (!isset($requestBody[$field]) || !is_string($requestBody[$field]) || trim($requestBody[$field]) === '') {
        sendJsonError(422, "The {$field} field is required");
    }
}

// ============================================================================
// SANITASI & PERSIAPKAN NILAI FIELD
// Membersihkan spasi berlebih pada setiap field. Field opsional diatur null
// jika tidak disediakan atau bukan string.
// ============================================================================
$bodySiteName = trim($requestBody['body_site_name']);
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
// Memastikan panjang string tidak melebihi batas kolom database (255 karakter
// untuk nama, display, dan code).
// ============================================================================
if (mb_strlen($bodySiteName) > 255) {
    sendJsonError(422, 'The body_site_name field must not exceed 255 characters');
}
if ($bodySiteDisplay !== null && mb_strlen($bodySiteDisplay) > 255) {
    sendJsonError(422, 'The body_site_display field must not exceed 255 characters');
}
if ($bodySiteCode !== null && mb_strlen($bodySiteCode) > 255) {
    sendJsonError(422, 'The body_site_code field must not exceed 255 characters');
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
    // CEK DUPLIKASI NAMA BODY SITE
    // Menolak jika nama body site sudah terdaftar dalam database (409 Conflict).
    // ========================================================================
    $stmt = $Conn->prepare('SELECT id_body_site FROM body_site WHERE body_site_name = :name LIMIT 1');
    $stmt->execute([':name' => $bodySiteName]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        sendJsonError(409, 'A body site with this name already exists');
    }

    // ========================================================================
    // SIAPKAN DATETIME & INSERT DATA
    // Menetapkan waktu pembuatan dan update dalam UTC, lalu menyimpan data
    // body site baru ke tabel `body_site` menggunakan prepared statement.
    // ========================================================================
    $datetimeCreate = gmdate('Y-m-d H:i:s');
    $datetimeUpdate = gmdate('Y-m-d H:i:s');

    $stmt = $Conn->prepare(
        'INSERT INTO body_site (body_site_name, body_site_display, body_site_code, body_site_system, datetime_create, datetime_update, author_id, author_name)
         VALUES (:name, :display, :code, :system, :datetimeCreate, :datetimeUpdate, :authorId, :authorName)'
    );
    $stmt->execute([
        ':name' => $bodySiteName,
        ':display' => $bodySiteDisplay,
        ':code' => $bodySiteCode,
        ':system' => $bodySiteSystem,
        ':datetimeCreate' => $datetimeCreate,
        ':datetimeUpdate' => $datetimeUpdate,
        ':authorId' => $accountId,
        ':authorName' => null,
    ]);

    $bodySiteId = (int) $Conn->lastInsertId();

    // ========================================================================
    // OUTPUT RESPONSE SUKSES
    // Membersihkan output buffer, mengatur header JSON, dan mengirim response
    // HTTP 201 beserta data body site yang baru dibuat.
    // ========================================================================
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(201);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'response' => ['message' => 'Body site created successfully', 'code' => 201],
        'metadata' => [
            'id_body_site' => $bodySiteId,
            'body_site_name' => $bodySiteName,
            'body_site_display' => $bodySiteDisplay,
            'body_site_code' => $bodySiteCode,
            'body_site_system' => $bodySiteSystem,
            'created_at' => $datetimeCreate,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    // ========================================================================
    // ERROR HANDLING
    // Mencatat error ke log server dan mengembalikan response JSON 500.
    // ========================================================================
    error_log('[CreateBodySite] ' . $e->getMessage());
    sendJsonError(500, 'Internal Server Error');
}
