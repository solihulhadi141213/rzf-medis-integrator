<?php
// Menyiapkan koneksi, sesi, izin, dan helper bersama Google API.
if (ob_get_level() === 0) {
    ob_start();
}
require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// Melindungi teks HTML dari injeksi markup.
function googleApiEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Memastikan akun memiliki akses ke halaman pengaturan Google API.
function googleApiHasAccess(): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses) && GetStatusAccess($Conn, (int) $SessionIdAkses, 'Google API');
}

// Mengirim JSON bersih tanpa output lain dari buffer.
function googleApiJson(array $payload): void
{
    if (ob_get_level() > 0) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Menolak request tanpa izin atau token CSRF yang valid.
function googleApiRequireAccess(): void
{
    if (!googleApiHasAccess()) googleApiJson(['status' => 'error', 'message' => 'Access denied.']);
}

function googleApiRequireCsrf(): void
{
    $value = $_POST['csrf_token'] ?? '';
    $submitted = is_string($value) ? $value : '';
    $expected = (string) ($_SESSION['csrf_google_api'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        googleApiJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.']);
    }
}

// Membuat token CSRF untuk form pengelolaan kredensial.
function googleApiCsrfToken(): string
{
    if (empty($_SESSION['csrf_google_api'])) $_SESSION['csrf_google_api'] = bin2hex(random_bytes(32));
    return (string) $_SESSION['csrf_google_api'];
}

// Mengambil input teks POST dengan panjang maksimum.
function googleApiPost(string $key, int $maxLength = 4096): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) return '';
    $value = trim($value);
    return mb_strlen($value, 'UTF-8') <= $maxLength ? $value : '';
}

// Mengambil satu konfigurasi tanpa diperlukan akses ke Client Secret di UI.
function googleApiGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT id_setting_google, credential_env, client_id, client_secret, status FROM setting_google WHERE id_setting_google = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// Memilih tepat satu kredensial Google aktif untuk alur login.
function googleApiGetActiveCredential(): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT id_setting_google, credential_env, client_id, client_secret FROM setting_google WHERE status = :status ORDER BY id_setting_google DESC LIMIT 2');
    $stmt->execute([':status' => 1]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return count($rows) === 1 ? $rows[0] : null;
}

// Memvalidasi field bersama tambah dan edit.
function googleApiValidate(array $data, bool $isEdit): ?string
{
    if ($data['credential_env'] === '' || mb_strlen($data['credential_env'], 'UTF-8') > 255) return 'The environment name is required and must not exceed 255 characters.';
    if (!preg_match('/^[A-Za-z0-9._-]+\.apps\.googleusercontent\.com$/i', $data['client_id'])) {
        return 'The Google OAuth Client ID is invalid.';
    }
    if ((!$isEdit || $data['client_secret'] !== '') && $data['client_secret'] === '') return 'The Google OAuth Client Secret is required.';
    if (mb_strlen($data['client_secret'], 'UTF-8') > 4096) return 'The Google OAuth Client Secret exceeds the maximum length.';
    if (!in_array($data['status'], ['0', '1'], true)) return 'The status is invalid.';
    return null;
}
?>
