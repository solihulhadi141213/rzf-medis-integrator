<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur Permintaan Akses Pengguna (Account Request).
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

/**
 * Escape nilai string sebelum ditampilkan ke HTML.
 */
function accountRequestEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Memeriksa izin akses fitur berdasarkan sesi pengguna.
 */
function accountRequestHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

/**
 * Mengirimkan respons JSON dan menghentikan eksekusi script.
 */
function accountRequestJson(array $payload): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Membaca dan membersihkan input string dari $_POST.
 */
function accountRequestInput(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/**
 * Mengambil satu baris data account_request berdasarkan ID.
 */
function accountRequestGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT * FROM account_request WHERE id_account_request = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Memvalidasi format nomor kontak (angka 8-15 digit, opsional diawali '+').
 */
function accountRequestIsValidContact(string $contact): bool
{
    return (bool) preg_match('/^\+?[0-9]{8,15}$/', $contact);
}

/**
 * Mengonversi tanggal UTC dari database ke zona waktu pengguna.
 */
function accountRequestFormatDate($value): string
{
    if (empty($value)) {
        return '-';
    }

    $userTimezoneName = $_SESSION['SessionUserTimezone'] ?? 'UTC';
    try {
        $userTimezone = new DateTimeZone($userTimezoneName);
    } catch (Throwable $exception) {
        $userTimezone = new DateTimeZone('UTC');
    }

    try {
        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
        return $date ? $date->setTimezone($userTimezone)->format('d/m/Y H:i T') : '-';
    } catch (Throwable $exception) {
        return '-';
    }
}

/**
 * Membuat password acak alfanumerik sepanjang 6-20 karakter.
 */
function accountRequestGeneratePassword(int $length = 12): string
{
    $length = max(6, min(20, $length));
    $upper  = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $lower  = 'abcdefghijklmnopqrstuvwxyz';
    $digits = '0123456789';
    $all    = $upper . $lower . $digits;

    $chars = [
        $upper[random_int(0, strlen($upper) - 1)],
        $lower[random_int(0, strlen($lower) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
    ];

    for ($i = count($chars); $i < $length; $i++) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }

    for ($i = count($chars) - 1; $i > 0; $i--) {
        $j         = random_int(0, $i);
        $tmp       = $chars[$i];
        $chars[$i] = $chars[$j];
        $chars[$j] = $tmp;
    }

    return implode('', $chars);
}

/**
 * Mengirimkan email notifikasi menggunakan Email Gateway yang aktif (status = 1).
 */
function accountRequestSendEmail(string $subject, string $emailTo, string $nameTo, string $message): array
{
    global $Conn;

    try {
        $stmt = $Conn->query(
            'SELECT id_setting_email_gateway, email_gateway, password_gateway, url_provider, port_gateway, nama_pengirim, url_service
             FROM setting_email_gateway
             WHERE status = 1
             ORDER BY id_setting_email_gateway DESC
             LIMIT 1'
        );
        $gateway = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $exception) {
        error_log('[AccountRequest email gateway] ' . $exception->getMessage());
        return ['success' => false, 'message' => 'Gagal membaca konfigurasi Email Gateway.'];
    }

    if (!$gateway) {
        return ['success' => false, 'message' => 'Email Gateway aktif tidak ditemukan.'];
    }

    $url     = rtrim((string) $gateway['url_service'], '/') . '/index.php';
    $payload = [
        'subjek'              => $subject,
        'email_asal'          => $gateway['email_gateway'],
        'password_email_asal' => $gateway['password_gateway'],
        'url_provider'        => $gateway['url_provider'],
        'nama_pengirim'       => $gateway['nama_pengirim'],
        'email_tujuan'        => $emailTo,
        'nama_tujuan'         => $nameTo,
        'pesan'               => $message,
        'port'                => (string) $gateway['port_gateway'],
    ];

    $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($body === false) {
        return ['success' => false, 'message' => 'Gagal menyusun payload email.'];
    }

    $ch = curl_init($url);
    if ($ch === false) {
        return ['success' => false, 'message' => 'Gagal menginisialisasi koneksi ke Email Gateway.'];
    }

    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => 'POST',
        CURLOPT_HTTPHEADER     => [
            'Content-Type: Application/json',
            'Accept: Application/json',
        ],
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
    ]);

    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        return ['success' => false, 'message' => 'Pengiriman email gagal: ' . $error];
    }

    $status          = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $decoded         = json_decode((string) $response, true);
    $providerMessage = is_array($decoded) && isset($decoded['message']) ? (string) $decoded['message'] : '';

    if ($status >= 200 && $status < 300) {
        return [
            'success' => true,
            'message' => $providerMessage !== '' ? $providerMessage : 'Email berhasil dikirim.',
        ];
    }

    $detail = $providerMessage !== '' ? $providerMessage : substr((string) $response, 0, 200);
    return [
        'success' => false,
        'message' => 'Pengiriman email gagal (HTTP ' . $status . '): ' . $detail,
    ];
}
