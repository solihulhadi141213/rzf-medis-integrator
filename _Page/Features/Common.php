<?php
/**
 * Common.php
 * Menyediakan bootstrap, pemeriksaan izin, validasi, dan akses data Kode Fitur.
 */

// ---------- Bootstrap koneksi, sesi, dan helper ----------
if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ---------- Helper keamanan dan response ----------
function featureEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function featureHasAccess(string $permission = 'List Kode Fitur'): bool
{
    global $Conn, $SessionIdAkses;

    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $permission);
}

function featureJson(array $payload, int $httpCode = 200): void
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

function featureRequireAccess(string $permission = 'List Kode Fitur'): void
{
    if (!featureHasAccess($permission)) {
        featureJson(['status' => 'error', 'message' => 'Access denied.'], 403);
    }
}

function featureCsrfToken(): string
{
    if (empty($_SESSION['csrf_features'])) {
        $_SESSION['csrf_features'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_features'];
}

function featureRequireCsrf(): void
{
    $value = $_POST['csrf_token'] ?? '';
    $submitted = is_string($value) ? $value : '';
    $expected = (string) ($_SESSION['csrf_features'] ?? '');

    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        featureJson([
            'status' => 'error',
            'message' => 'The request token is invalid. Reload the page and try again.',
        ], 403);
    }
}

// ---------- Helper input dan validasi ----------
function featurePost(string $name, int $maxLength = 5000): string
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value)) {
        return '';
    }

    $value = trim($value);
    return mb_strlen($value, 'UTF-8') <= $maxLength ? $value : '';
}

function featureValidateInput(string $name, string $category, string $description): array
{
    $errors = [];
    $validName = mb_check_encoding($name, 'UTF-8')
        && $name !== ''
        && mb_strlen($name, 'UTF-8') <= 255
        && preg_match('/^[\p{L}\p{N}_-]+(?: [\p{L}\p{N}_-]+)*$/u', $name) === 1;

    if (!$validName) {
        $errors['feature_name'] = 'Feature name is required and may contain letters, numbers, spaces, hyphens, and underscores only.';
    }

    return array_merge($errors, featureValidateMetadata($category, $description));
}

function featureValidateMetadata(string $category, string $description): array
{
    $errors = [];
    $invalidCategoryCharacters = preg_match('/[\r\n\x00-\x1F<>]/u', $category);
    $validCategory = mb_check_encoding($category, 'UTF-8')
        && $category !== ''
        && mb_strlen($category, 'UTF-8') <= 255
        && $invalidCategoryCharacters === 0;

    if (!$validCategory) {
        $errors['feature_category'] = 'Feature category is required, must not exceed 255 characters, and cannot contain markup or line breaks.';
    }

    $validDescription = mb_check_encoding($description, 'UTF-8')
        && mb_strlen($description, 'UTF-8') <= 5000
        && $description === strip_tags($description);
    if (!$validDescription) {
        $errors['feature_description'] = 'Feature description must be plain text and must not exceed 5000 characters.';
    }

    return $errors;
}

function featurePostDescription(): array
{
    $value = $_POST['feature_description'] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return ['', ['feature_description' => 'Feature description must be plain text.']];
    }

    $value = trim($value);
    if (mb_strlen($value, 'UTF-8') > 5000) {
        return [$value, ['feature_description' => 'Feature description must not exceed 5000 characters.']];
    }

    return [$value, []];
}

// ---------- Helper query data ----------
function featureGetRecord(int $id): ?array
{
    global $Conn;

    $stmt = $Conn->prepare(
        'SELECT id_service_feature, feature_name, feature_category, feature_description '
        . 'FROM service_feature WHERE id_service_feature = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    return $record ?: null;
}

function featureGetReferenceCounts(int $id): array
{
    global $Conn;

    $stmt = $Conn->prepare(
        'SELECT '
        . '(SELECT COUNT(*) FROM account_level_reference WHERE id_service_feature = :id_level) AS level_count, '
        . '(SELECT COUNT(*) FROM account_permission WHERE id_service_feature = :id_permission) AS account_count'
    );
    $stmt->execute([':id_level' => $id, ':id_permission' => $id]);
    $counts = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    return [
        'level_count' => (int) ($counts['level_count'] ?? 0),
        'account_count' => (int) ($counts['account_count'] ?? 0),
    ];
}

function featureGetCategories(): array
{
    global $Conn;

    $stmt = $Conn->query('SELECT DISTINCT feature_category FROM service_feature ORDER BY feature_category ASC');
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
