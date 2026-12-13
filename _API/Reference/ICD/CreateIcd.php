<?php

declare(strict_types=1);

// ============================================================================
// KONFIGURASI AWAL & ZONA WAKTU
// Menetapkan zona waktu UTC sesuai standar penyimpanan database,
// serta batas waktu eksekusi dan memori untuk proses create ICD.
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
// VALIDASI METODE REQUEST
// Endpoint ini hanya menerima metode POST. Method lain akan ditolak dengan
// HTTP 405 Method Not Allowed.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonError(405, 'Request method is not allowed');
}

// ============================================================================
// RATE LIMITER
// Membatasi jumlah request per interval waktu untuk mencegah penyalahgunaan
// pada endpoint create ICD.
// ============================================================================
$limiter = new RateLimiter($Conn);
$limiter->check('create_icd');

// ============================================================================
// VALIDASI TOKEN APLIKASI & SESSION AKUN
// Menangkap token dari header request. Kedua token (api token dan account
// token) wajib disertakan, jika kosong akan menghasilkan HTTP 401.
// ============================================================================
$apiToken = trim((string) getRequestHeader('token'));
$accountToken = trim((string) getRequestHeader('account_token'));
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
// Field `kode`, `long_des`, `short_des`, dan `icd` wajib diisi
// dan harus berupa string non-kosong.
// ============================================================================
foreach (['kode', 'long_des', 'short_des', 'icd'] as $field) {
    if (!isset($requestBody[$field]) || !is_string($requestBody[$field]) || trim($requestBody[$field]) === '') {
        sendJsonError(422, "The {$field} field is required");
    }
}

// ============================================================================
// SANITASI & PERSIAPKAN NILAI FIELD
// Membersihkan spasi berlebih pada setiap field dan menormalisasi versi ICD.
// ============================================================================
$kode = trim($requestBody['kode']);
$longDes = trim($requestBody['long_des']);
$shortDes = trim($requestBody['short_des']);
$icdVersion = strtoupper(trim($requestBody['icd']));

// ============================================================================
// VALIDASI PANJANG FIELD
// Memastikan panjang string tidak melebihi batas kolom pada tabel `icd`.
// ============================================================================
if (mb_strlen($kode) > 50) {
    sendJsonError(422, 'The kode field must not exceed 50 characters');
}
if (mb_strlen($longDes) > 255) {
    sendJsonError(422, 'The long_des field must not exceed 255 characters');
}
if (mb_strlen($shortDes) > 255) {
    sendJsonError(422, 'The short_des field must not exceed 255 characters');
}

// ============================================================================
// VALIDASI NILAI ENUM ICD
// Memastikan nilai `icd` salah satu dari ICD9, ICD10, atau ICD11.
// ============================================================================
$allowedIcdVersions = ['ICD9', 'ICD10', 'ICD11'];
if (!in_array($icdVersion, $allowedIcdVersions, true)) {
    sendJsonError(422, 'The icd field must be one of: ICD9, ICD10, ICD11');
}

// ============================================================================
// VALIDASI TOKEN APLIKASI, SESSION AKUN, & INSERT DATA ICD
// Memverifikasi token aplikasi dan session akun, memastikan tidak ada duplikasi
// kode ICD, lalu menyimpan data ke tabel `icd`.
// ============================================================================
try {
    $nowUtc = gmdate('Y-m-d H:i:s');

    $stmt = $Conn->prepare(
        "SELECT t.datetime_expired, k.status
         FROM api_token t
         INNER JOIN api_key k ON k.id_api_key = t.id_api_key
         WHERE t.token = :token
         LIMIT 1"
    );
    $stmt->execute([':token' => $apiToken]);
    $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tokenData || (int) $tokenData['status'] !== 1 || $tokenData['datetime_expired'] < $nowUtc) {
        sendJsonError(401, 'Application token is invalid or expired');
    }

    $stmt = $Conn->prepare(
        "SELECT accountId
         FROM account_token
         WHERE account_token = :account_token
         AND datetime_expired >= :nowUtc
         LIMIT 1"
    );
    $stmt->execute([
        ':account_token' => $accountToken,
        ':nowUtc'        => $nowUtc,
    ]);
    $sessionData = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$sessionData) {
        sendJsonError(401, 'Account session token is invalid or expired');
    }

    $accountId = (int) $sessionData['accountId'];

    // Cek apakah `kode` ICD sudah digunakan
    $stmt = $Conn->prepare('SELECT id_icd FROM icd WHERE kode = :kode LIMIT 1');
    $stmt->execute([':kode' => $kode]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        sendJsonError(409, 'An ICD with this code already exists');
    }

    // Simpan data ICD baru ke tabel `icd`
    $stmt = $Conn->prepare(
        'INSERT INTO icd (kode, long_des, short_des, icd)
         VALUES (:kode, :longDes, :shortDes, :icdVersion)'
    );
    $stmt->execute([
        ':kode'       => $kode,
        ':longDes'    => $longDes,
        ':shortDes'   => $shortDes,
        ':icdVersion' => $icdVersion,
    ]);

    $icdId = (int) $Conn->lastInsertId();
    $createdAt = gmdate('Y-m-d H:i:s');

    // ========================================================================
    // OUTPUT RESPONSE SUKSES
    // Membersihkan output buffer, mengatur header JSON, dan mengirim response
    // HTTP 201 beserta data ICD yang baru dibuat.
    // ========================================================================
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(201);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'response' => ['message' => 'ICD created successfully', 'code' => 201],
        'metadata' => [
            'id_icd'     => $icdId,
            'kode'       => $kode,
            'long_des'   => $longDes,
            'short_des'  => $shortDes,
            'icd'        => $icdVersion,
            'created_by' => $accountId,
            'created_at' => $createdAt,
        ],
    ], JSON_UNESCAPED_UNICODE);
    exit;
} catch (PDOException $e) {
    // Tangani pelanggaran unique key (SQLSTATE 23000 / MySQL error 1062) sebagai 409 Conflict
    $errorInfo = $e->errorInfo ?? [];
    if (($e->getCode() === '23000') && (($errorInfo[1] ?? null) === 1062)) {
        sendJsonError(409, 'An ICD with this code already exists');
    }
    error_log('[CreateIcd] PDO error: ' . $e->getMessage());
    sendJsonError(500, 'Internal Server Error');
} catch (Throwable $e) {
    // ========================================================================
    // ERROR HANDLING
    // Mencatat error ke log server dan mengembalikan response JSON 500.
    // ========================================================================
    error_log('[CreateIcd] ' . $e->getMessage());
    sendJsonError(500, 'Internal Server Error');
}