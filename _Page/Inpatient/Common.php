<?php
/**
 * Common.php
 * Helper bersama untuk pengelolaan master data rawat inap.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

function inpatientEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function inpatientHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return (int) $SessionIdAkses > 0 && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function inpatientRequireAccess(string $feature): void
{
    if (!inpatientHasAccess($feature)) {
        inpatientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
    }
}

function inpatientJson(array $payload, int $httpCode = 200): void
{
    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function inpatientCsrfToken(): string
{
    if (empty($_SESSION['csrf_inpatient'])) {
        $_SESSION['csrf_inpatient'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_inpatient'];
}

function inpatientRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected = (string) ($_SESSION['csrf_inpatient'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        inpatientJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

function inpatientPost(string $key, int $maxLength = 500): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    return mb_check_encoding($value, 'UTF-8') && mb_strlen($value, 'UTF-8') <= $maxLength ? $value : '';
}

function inpatientRecord(string $level, int $id): ?array
{
    global $Conn;

    if ($level === 'class') {
        $sql = 'SELECT ic.*, ca.name AS createdName, ua.name AS updatedName
                FROM inpatient_class AS ic
                LEFT JOIN account AS ca ON ca.accountId = ic.createBy
                LEFT JOIN account AS ua ON ua.accountId = ic.updateBy
                WHERE ic.inpatientClassId = :id LIMIT 1';
    } elseif ($level === 'room') {
        $sql = 'SELECT ir.*, ic.inpatientClassCode, ic.inpatientClassName,
                       ca.name AS createdName, ua.name AS updatedName
                FROM inpatient_room AS ir
                INNER JOIN inpatient_class AS ic ON ic.inpatientClassId = ir.inpatientClassId
                LEFT JOIN account AS ca ON ca.accountId = ir.createBy
                LEFT JOIN account AS ua ON ua.accountId = ir.updateBy
                WHERE ir.inpatientRoomId = :id LIMIT 1';
    } elseif ($level === 'bed') {
        $sql = 'SELECT ib.*, ir.inpatientRoomCode, ir.inpatientRoomName,
                       ic.inpatientClassCode, ic.inpatientClassName,
                       ca.name AS createdName, ua.name AS updatedName
                FROM inpatient_bed AS ib
                INNER JOIN inpatient_room AS ir ON ir.inpatientRoomId = ib.inpatientRoomId
                INNER JOIN inpatient_class AS ic ON ic.inpatientClassId = ib.inpatientClassId
                LEFT JOIN account AS ca ON ca.accountId = ib.createBy
                LEFT JOIN account AS ua ON ua.accountId = ib.updateBy
                WHERE ib.inpatientBedId = :id LIMIT 1';
    } else {
        return null;
    }

    $stmt = $Conn->prepare($sql);
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    return $record ?: null;
}

function inpatientFormatTime(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '-';
    }
    $timezone = 'UTC';
    if (isset($_SESSION['SessionUserTimezone']) && trim((string) $_SESSION['SessionUserTimezone']) !== '') {
        $timezone = (string) $_SESSION['SessionUserTimezone'];
    }
    try {
        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
        if (!$date) {
            return '-';
        }
        return $date->setTimezone(new DateTimeZone($timezone))->format('d/m/Y H:i T');
    } catch (Throwable $exception) {
        return '-';
    }
}
