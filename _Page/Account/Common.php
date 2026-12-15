<?php
/**
 * Common.php
 * Menyediakan helper keamanan, validasi, data akun, dan foto profil.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

function accountEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function accountHasAccess(string $permission = 'List Account'): bool
{
    global $Conn, $SessionIdAkses;

    return (int) $SessionIdAkses > 0 && GetStatusAccess($Conn, (int) $SessionIdAkses, $permission);
}

function accountJson(array $payload, int $httpCode = 200): void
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

function accountRequireAccess(string $permission = 'List Account'): void
{
    if (!accountHasAccess($permission)) {
        accountJson(['status' => 'error', 'message' => 'Access denied.'], 403);
    }
}

function accountCsrfToken(): string
{
    if (empty($_SESSION['csrf_account'])) {
        $_SESSION['csrf_account'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_account'];
}

function accountRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected = (string) ($_SESSION['csrf_account'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        accountJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

function accountPost(string $name, int $maxLength = 5000): string
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value)) {
        return '';
    }

    $value = trim($value);
    return mb_check_encoding($value, 'UTF-8') && mb_strlen($value, 'UTF-8') <= $maxLength ? $value : '';
}

function accountGetRecord(int $id): ?array
{
    global $Conn;

    $stmt = $Conn->prepare(
        'SELECT a.accountId, a.id_account_level, a.photo, a.name, a.email, a.phone, a.status, '
        . 'a.createdBy, a.createdDate, a.updatedBy, a.updatedDate, al.level_name '
        . 'FROM account AS a LEFT JOIN account_level AS al ON al.id_account_level = a.id_account_level '
        . 'WHERE a.accountId = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    return $record ?: null;
}

function accountFormatDate($value): string
{
    global $SessionUserTimezone;

    if (!is_string($value) || $value === '') {
        return '-';
    }
    try {
        $timezone = new DateTimeZone((string) ($SessionUserTimezone ?: 'UTC'));
    } catch (Throwable $exception) {
        $timezone = new DateTimeZone('UTC');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
    if (!$date) {
        return '-';
    }

    return $date->setTimezone($timezone)->format('d/m/Y H:i T');
}

function accountGetLevels(): array
{
    global $Conn;

    $stmt = $Conn->prepare(
        'SELECT id_account_level, level_name FROM account_level ORDER BY level_name ASC, id_account_level ASC'
    );
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function accountGetFeatures(?int $accountId = null): array
{
    global $Conn;

    if ($accountId === null) {
        $stmt = $Conn->prepare(
            'SELECT id_service_feature, feature_name, feature_category, feature_description '
            . 'FROM service_feature ORDER BY feature_category ASC, feature_name ASC'
        );
        $stmt->execute();
    } else {
        $stmt = $Conn->prepare(
            'SELECT sf.id_service_feature, sf.feature_name, sf.feature_category, sf.feature_description, '
            . 'CASE WHEN EXISTS (SELECT 1 FROM account_permission AS ap '
            . 'WHERE ap.id_service_feature = sf.id_service_feature AND ap.accountId = :id) '
            . 'THEN 1 ELSE 0 END AS is_selected FROM service_feature AS sf '
            . 'ORDER BY sf.feature_category ASC, sf.feature_name ASC'
        );
        $stmt->execute([':id' => $accountId]);
    }

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function accountGetPermissions(int $accountId): array
{
    global $Conn;

    $stmt = $Conn->prepare(
        'SELECT sf.id_service_feature, sf.feature_name, sf.feature_category, sf.feature_description '
        . 'FROM account_permission AS ap INNER JOIN service_feature AS sf '
        . 'ON sf.id_service_feature = ap.id_service_feature '
        . 'WHERE ap.accountId = :id ORDER BY sf.feature_category ASC, sf.feature_name ASC'
    );
    $stmt->execute([':id' => $accountId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function accountGetLevelFeatures(?int $levelId): array
{
    global $Conn;

    if (!$levelId) {
        return [];
    }

    $stmt = $Conn->prepare(
        'SELECT sf.id_service_feature, sf.feature_name, sf.feature_category, sf.feature_description '
        . 'FROM account_level_reference AS alr INNER JOIN service_feature AS sf '
        . 'ON sf.id_service_feature = alr.id_service_feature '
        . 'WHERE alr.id_account_level = :id ORDER BY sf.feature_category ASC, sf.feature_name ASC'
    );
    $stmt->execute([':id' => $levelId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function accountValidateFeatureSelection(): array
{
    global $Conn;

    $submitted = $_POST['id_service_feature'] ?? null;
    if (!is_array($submitted) || count($submitted) === 0) {
        return [[], 'Select at least one service feature.'];
    }

    $ids = [];
    foreach ($submitted as $value) {
        if (!is_string($value) && !is_int($value)) {
            return [[], 'The service feature selection is invalid.'];
        }
        $id = filter_var((string) $value, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return [[], 'The service feature selection is invalid.'];
        }
        $ids[] = (int) $id;
    }

    $ids = array_values(array_unique($ids));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $Conn->prepare('SELECT COUNT(*) FROM service_feature WHERE id_service_feature IN (' . $placeholders . ')');
    $stmt->execute($ids);
    if ((int) $stmt->fetchColumn() !== count($ids)) {
        return [[], 'One or more selected service features are unavailable.'];
    }

    return [$ids, null];
}

function accountStorePhoto(array $upload): array
{
    $error = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK || !isset($upload['tmp_name']) || !is_string($upload['tmp_name'])
        || !is_uploaded_file($upload['tmp_name'])) {
        throw new InvalidArgumentException('Choose a valid profile photo.');
    }
    if (!isset($upload['size']) || !is_numeric($upload['size'])
        || (int) $upload['size'] < 1 || (int) $upload['size'] > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('The profile photo must not exceed 5 MB.');
    }

    $image = @getimagesize($upload['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mime = is_array($image) ? (string) ($image['mime'] ?? '') : '';
    if (!isset($extensions[$mime])) {
        throw new InvalidArgumentException('The profile photo must be JPG, PNG, GIF, or WebP.');
    }

    $directory = __DIR__ . '/../../Storage/Img/Account';
    if (!is_dir($directory)) {
        throw new RuntimeException('The profile photo directory is unavailable.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $path = $directory . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($upload['tmp_name'], $path)) {
        throw new RuntimeException('The profile photo could not be stored.');
    }

    return ['name' => $name, 'path' => $path];
}

function accountDeletePhotoFile(?string $name): void
{
    if (!is_string($name) || $name === '' || basename($name) !== $name || $name === 'No-Image.png') {
        return;
    }

    $path = __DIR__ . '/../../Storage/Img/Account/' . $name;
    if (is_file($path)) {
        @unlink($path);
    }
}
