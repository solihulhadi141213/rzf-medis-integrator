<?php
/**
 * Common.php
 * Menyediakan bootstrap, pemeriksaan izin, validasi, dan query Level Akses.
 */

// ---------- Bootstrap koneksi, sesi, dan helper ----------
if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ---------- Helper keamanan dan response ----------
function accountLevelEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function accountLevelHasAccess(string $permission = 'List Account Level'): bool
{
    global $Conn, $SessionIdAkses;

    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $permission);
}

function accountLevelJson(array $payload, int $httpCode = 200): void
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

function accountLevelRequireAccess(string $permission = 'List Account Level'): void
{
    if (!accountLevelHasAccess($permission)) {
        accountLevelJson(['status' => 'error', 'message' => 'Access denied.'], 403);
    }
}

function accountLevelCsrfToken(): string
{
    if (empty($_SESSION['csrf_account_level'])) {
        $_SESSION['csrf_account_level'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_account_level'];
}

function accountLevelRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected = (string) ($_SESSION['csrf_account_level'] ?? '');

    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        accountLevelJson([
            'status' => 'error',
            'message' => 'The request token is invalid. Reload the page and try again.',
        ], 403);
    }
}

// ---------- Helper input dan validasi ----------
function accountLevelPost(string $name, int $maxLength = 65535): string
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value)) {
        return '';
    }

    $value = trim($value);
    return mb_strlen($value, 'UTF-8') <= $maxLength ? $value : '';
}

function accountLevelValidate(string $name, string $description): array
{
    $errors = [];
    $validName = mb_check_encoding($name, 'UTF-8')
        && $name !== ''
        && mb_strlen($name, 'UTF-8') <= 255
        && $name === strip_tags($name)
        && preg_match('/[\x00-\x1F\x7F]/u', $name) === 0;

    if (!$validName) {
        $errors['level_name'] = 'Level name is required, must not exceed 255 characters, and cannot contain control characters.';
    }

    $validDescription = mb_check_encoding($description, 'UTF-8')
        && strlen($description) <= 65535
        && $description === strip_tags($description)
        && strpos($description, "\0") === false;
    if (!$validDescription) {
        $errors['level_description'] = 'Level description must be valid text and cannot exceed the database field limit.';
    }

    return $errors;
}

// ---------- Query data level dan dampak penghapusan ----------
function accountLevelGetRecord(int $id): ?array
{
    global $Conn;

    $stmt = $Conn->prepare(
        'SELECT al.id_account_level, al.level_name, al.level_description, '
        . '(SELECT COUNT(*) FROM account WHERE account.id_account_level = al.id_account_level) AS account_count '
        . 'FROM account_level AS al WHERE al.id_account_level = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    return $record ?: null;
}

function accountLevelGetReferences(int $id): array
{
    global $Conn;

    $stmt = $Conn->prepare(
        'SELECT sf.id_service_feature, sf.feature_name, sf.feature_category, sf.feature_description '
        . 'FROM account_level_reference AS alr '
        . 'INNER JOIN service_feature AS sf ON sf.id_service_feature = alr.id_service_feature '
        . 'WHERE alr.id_account_level = :id ORDER BY sf.feature_category ASC, sf.feature_name ASC'
    );
    $stmt->execute([':id' => $id]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function accountLevelGetFeatures(?int $accountLevelId = null): array
{
    global $Conn;

    if ($accountLevelId === null) {
        $stmt = $Conn->query(
            'SELECT id_service_feature, feature_name, feature_category, feature_description '
            . 'FROM service_feature ORDER BY feature_category ASC, feature_name ASC'
        );
    } else {
        $stmt = $Conn->prepare(
            'SELECT sf.id_service_feature, sf.feature_name, sf.feature_category, sf.feature_description, '
            . 'CASE WHEN EXISTS (SELECT 1 FROM account_level_reference AS alr '
            . 'WHERE alr.id_service_feature = sf.id_service_feature AND alr.id_account_level = :id) '
            . 'THEN 1 ELSE 0 END AS is_selected FROM service_feature AS sf '
            . 'ORDER BY sf.feature_category ASC, sf.feature_name ASC'
        );
        $stmt->execute([':id' => $accountLevelId]);
    }

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function accountLevelGetFeatureIds(int $id): array
{
    global $Conn;

    $stmt = $Conn->prepare(
        'SELECT id_service_feature FROM account_level_reference WHERE id_account_level = :id'
    );
    $stmt->execute([':id' => $id]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function accountLevelValidateFeatureSelection(): array
{
    global $Conn;

    $submitted = $_POST['id_service_feature'] ?? null;
    if (!is_array($submitted) || count($submitted) === 0) {
        return [[], 'At least one service feature must be selected.'];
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
    if (!$ids) {
        return [[], 'At least one service feature must be selected.'];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $Conn->prepare('SELECT COUNT(*) FROM service_feature WHERE id_service_feature IN (' . $placeholders . ')');
    $stmt->execute($ids);
    if ((int) $stmt->fetchColumn() !== count($ids)) {
        return [[], 'One or more selected service features are unavailable.'];
    }

    return [$ids, null];
}

function accountLevelRenderFeatureGroups(array $features, array $selectedIds = [], bool $showCheckboxes = true): void
{
    $groups = [];
    $selectedLookup = array_fill_keys(array_map('intval', $selectedIds), true);
    foreach ($features as $feature) {
        $groups[(string) $feature['feature_category']][] = $feature;
    }

    if (!$groups) {
        echo '<div class="alert alert-warning mb-0">No service features are available.</div>';
        return;
    }

    if ($showCheckboxes) {
        echo '<div class="account-level-feature-toolbar mb-2">'
            . '<label class="form-check mb-0"><input type="checkbox" class="form-check-input account-level-check-all"> '
            . '<span class="form-check-label">Pilih semua fitur</span></label></div>';
    }
    echo '<div class="account-level-feature-groups">';
    foreach ($groups as $category => $items) {
        $categoryId = 'feature_category_' . substr(hash('sha256', $category), 0, 12);
        echo '<section class="list-group account-level-feature-group mb-3">';
        echo '<div class="list-group-item list-group-item-light d-flex justify-content-between align-items-center gap-2">';
        echo '<strong>' . accountLevelEscape($category) . '</strong>';
        if ($showCheckboxes) {
            echo '<label class="form-check mb-0"><input type="checkbox" class="form-check-input account-level-category-all" '
                . 'data-category="' . accountLevelEscape($categoryId) . '"> '
                . '<span class="form-check-label">Pilih semua kategori</span></label>';
        }
        echo '</div>';
        foreach ($items as $feature) {
            $featureId = (int) $feature['id_service_feature'];
            $checked = isset($selectedLookup[$featureId]) || !empty($feature['is_selected']) ? ' checked' : '';
            $description = trim((string) ($feature['feature_description'] ?? ''));
            echo '<div class="list-group-item d-flex align-items-start gap-2">';
            if ($showCheckboxes) {
                echo '<input type="checkbox" class="form-check-input mt-1 account-level-feature-checkbox" '
                    . 'name="id_service_feature[]" value="' . $featureId . '" '
                    . 'data-category="' . accountLevelEscape($categoryId) . '"' . $checked . '>';
            } else {
                echo '<i class="bi ' . ($checked ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted')
                    . ' mt-1" aria-hidden="true"></i>';
            }
            echo '<span><strong>' . accountLevelEscape($feature['feature_name']) . '</strong>';
            if ($description !== '') {
                echo '<small class="d-block text-muted">' . accountLevelEscape($description) . '</small>';
            }
            echo '</span></div>';
        }
        echo '</section>';
    }
    echo '</div>';
}
