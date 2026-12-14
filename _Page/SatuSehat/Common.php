<?php
// Menyiapkan koneksi, sesi, otorisasi, dan helper bersama kredensial SATUSEHAT.
if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

function satuSehatEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function satuSehatHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function satuSehatJson(array $payload): void
{
    if (ob_get_level() > 0) {
        ob_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function satuSehatRequireAccess(string $feature): void
{
    if (!satuSehatHasAccess($feature)) {
        satuSehatJson(['status' => 'error', 'message' => 'Access denied.']);
    }
}

function satuSehatRequireCsrf(): void
{
    $tokenValue = $_POST['csrf_token'] ?? '';
    $token = is_string($tokenValue) ? $tokenValue : '';
    $sessionToken = (string) ($_SESSION['csrf_satusehat'] ?? '');
    if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        satuSehatJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.']);
    }
}

function satuSehatPostString(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function satuSehatGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT * FROM satusehat WHERE credentialId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function satuSehatFormatDate($value): string
{
    if (empty($value)) {
        return '-';
    }

    try {
        $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
        try {
            $timezone = new DateTimeZone($timezoneName);
        } catch (Throwable $exception) {
            $timezone = new DateTimeZone('UTC');
        }
        $date = new DateTimeImmutable((string) $value, new DateTimeZone('UTC'));
        return $date->setTimezone($timezone)->format('d/m/Y H:i T');
    } catch (Throwable $exception) {
        return '-';
    }
}
?>
