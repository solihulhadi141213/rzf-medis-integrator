<?php

declare(strict_types=1);

// ============================================================================
// KONFIGURASI AWAL & ZONA WAKTU
// Menetapkan zona waktu UTC sesuai standar penyimpanan database,
// serta batas waktu eksekusi dan memori untuk proses delete body site.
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
// pada endpoint delete body site.
// ============================================================================
$Limiter = new RateLimiter($Conn);
$Limiter->check('delete_bodysite');

// ============================================================================
// VALIDASI METODE REQUEST
// Endpoint ini hanya menerima metode DELETE. Method lain akan ditolak dengan
// HTTP 405 Method Not Allowed.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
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
    // EXECUTE DELETE DATA
    // Menghapus data body site dari tabel `body_site` berdasarkan ID
    // menggunakan prepared statement.
    // ========================================================================
    $stmt = $Conn->prepare('DELETE FROM body_site WHERE id_body_site = :id');
    $stmt->execute([':id' => $bodySiteId]);

    // ========================================================================
    // OUTPUT RESPONSE SUKSES
    // Membersihkan output buffer, mengatur header JSON, dan mengirim response
    // HTTP 200 beserta informasi ID body site yang telah dihapus.
    // ========================================================================
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'response' => ['message' => 'Body site deleted successfully', 'code' => 200],
        'metadata' => [
            'id_body_site' => $bodySiteId,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    // ========================================================================
    // ERROR HANDLING
    // Mencatat error ke log server dan mengembalikan response JSON 500.
    // ========================================================================
    error_log('[DeleteBodySite] ' . $e->getMessage());
    sendJsonError(500, 'Internal Server Error');
}
