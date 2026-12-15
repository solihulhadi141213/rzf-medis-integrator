<?php
/**
 * Common.php
 * Menyediakan helper akses, validasi, dan respons untuk referensi ICD.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

function icdEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icdHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;

    return (int) ($SessionIdAkses ?? 0) > 0
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function icdJson(array $payload, int $httpCode = 200): void
{
    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function icdPost(string $key, int $maxLength = 500): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    return mb_check_encoding($value, 'UTF-8') && mb_strlen($value, 'UTF-8') <= $maxLength ? $value : '';
}

function icdCsrfToken(): string
{
    if (empty($_SESSION['csrf_icd'])) {
        $_SESSION['csrf_icd'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_icd'];
}

function icdRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected = (string) ($_SESSION['csrf_icd'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        icdJson(['status' => 'error', 'message' => 'Token permintaan tidak valid. Muat ulang halaman lalu coba kembali.'], 403);
    }
}

function icdGetRecord(int $id): ?array
{
    global $Conn;

    $stmt = $Conn->prepare('SELECT id_icd, kode, long_des, short_des, icd FROM icd WHERE id_icd = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    return $record ?: null;
}
