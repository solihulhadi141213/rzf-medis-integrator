<?php
// Menyiapkan koneksi, sesi, dan helper bersama halaman pengelolaan API Key.
if (ob_get_level() === 0) {
    ob_start();
}
require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// Mengamankan nilai yang ditampilkan pada HTML.
function apiKeyEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Memeriksa izin berdasarkan fitur API Key.
function apiKeyHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses) && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

// Mengirim respons JSON tanpa keluaran lain dari buffer.
function apiKeyJson(array $payload): void
{
    if (ob_get_level() > 0) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Memastikan izin fitur dan token CSRF sebelum perubahan data.
function apiKeyRequireAccess(string $feature): void
{
    if (!apiKeyHasAccess($feature)) apiKeyJson(['status' => 'error', 'message' => 'Access denied.']);
}

function apiKeyRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected = (string) ($_SESSION['csrf_api_key'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        apiKeyJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.']);
    }
}

// Mengambil input teks POST dengan tipe dan panjang yang dibatasi.
function apiKeyPost(string $name, int $maxLength = 10000): string
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value)) return '';
    $value = trim($value);
    return mb_strlen($value) <= $maxLength ? $value : '';
}

// Mengambil satu kredensial menggunakan prepared statement.
function apiKeyGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT id_api_key, api_name, api_description, client_id, expired_duration, datetime_create, datetime_update, status FROM api_key WHERE id_api_key = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    return $record ?: null;
}

// Menyesuaikan waktu UTC database dengan zona waktu pengguna.
function apiKeyFormatDate($value): string
{
    if (empty($value)) return '-';
    try {
        $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
        try { $timezone = new DateTimeZone($timezoneName); } catch (Throwable $exception) { $timezone = new DateTimeZone('UTC'); }
        return (new DateTimeImmutable((string) $value, new DateTimeZone('UTC')))->setTimezone($timezone)->format('d/m/Y H:i T');
    } catch (Throwable $exception) {
        return '-';
    }
}
?>
