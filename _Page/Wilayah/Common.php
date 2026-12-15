<?php
/**
 * Common.php
 * Menyediakan helper akses, validasi, dan metadata referensi wilayah.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

function wilayahEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function wilayahLevels(): array
{
    return [
        'province' => ['table' => 'region_province', 'id' => 'provinceId', 'parent' => null, 'name_limit' => 50, 'bps_limit' => 11, 'label' => 'Provinsi', 'permission' => 'Province'],
        'city' => ['table' => 'region_city', 'id' => 'cityId', 'parent' => 'provinceId', 'name_limit' => 35, 'bps_limit' => 8, 'label' => 'Kabupaten/Kota', 'permission' => 'City'],
        'district' => ['table' => 'region_district', 'id' => 'districtId', 'parent' => 'cityId', 'name_limit' => 31, 'bps_limit' => 7, 'label' => 'Kecamatan', 'permission' => 'District'],
        'village' => ['table' => 'region_village', 'id' => 'villageId', 'parent' => 'districtId', 'name_limit' => 225, 'bps_limit' => 20, 'label' => 'Desa/Kelurahan', 'permission' => 'Village'],
    ];
}

function wilayahHasAccess(string $permission): bool
{
    global $Conn, $SessionIdAkses;

    return (int) $SessionIdAkses > 0 && GetStatusAccess($Conn, (int) $SessionIdAkses, $permission);
}

function wilayahJson(array $payload, int $httpCode = 200): void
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

function wilayahRequireAccess(string $permission): void
{
    if (!wilayahHasAccess($permission)) {
        wilayahJson(['status' => 'error', 'message' => 'Access denied.'], 403);
    }
}

function wilayahCsrfToken(): string
{
    if (empty($_SESSION['csrf_wilayah'])) {
        $_SESSION['csrf_wilayah'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_wilayah'];
}

function wilayahRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected = (string) ($_SESSION['csrf_wilayah'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        wilayahJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

function wilayahPost(string $key, int $maxLength = 500): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    return mb_check_encoding($value, 'UTF-8') && mb_strlen($value, 'UTF-8') <= $maxLength ? $value : '';
}

function wilayahGetRecord(string $level, int $id): ?array
{
    global $Conn;

    $levels = wilayahLevels();
    if (!isset($levels[$level])) {
        return null;
    }
    $table = $levels[$level]['table'];
    $idColumn = $levels[$level]['id'];
    $sql = match ($level) {
        'province' => 'SELECT rp.provinceId, rp.name, rp.bps FROM region_province AS rp WHERE rp.provinceId = :id LIMIT 1',
        'city' => 'SELECT rc.cityId, rc.name, rc.bps, rc.provinceId, rp.name AS province_name, rp.bps AS province_bps FROM region_city AS rc INNER JOIN region_province AS rp ON rp.provinceId = rc.provinceId WHERE rc.cityId = :id LIMIT 1',
        'district' => 'SELECT rd.districtId, rd.name, rd.bps, rd.cityId, rc.name AS city_name, rc.bps AS city_bps, rc.provinceId, rp.name AS province_name, rp.bps AS province_bps FROM region_district AS rd INNER JOIN region_city AS rc ON rc.cityId = rd.cityId INNER JOIN region_province AS rp ON rp.provinceId = rc.provinceId WHERE rd.districtId = :id LIMIT 1',
        'village' => 'SELECT rv.villageId, rv.name, rv.bps, rv.districtId, rd.name AS district_name, rd.bps AS district_bps, rd.cityId, rc.name AS city_name, rc.bps AS city_bps, rc.provinceId, rp.name AS province_name, rp.bps AS province_bps FROM region_village AS rv INNER JOIN region_district AS rd ON rd.districtId = rv.districtId INNER JOIN region_city AS rc ON rc.cityId = rd.cityId INNER JOIN region_province AS rp ON rp.provinceId = rc.provinceId WHERE rv.villageId = :id LIMIT 1',
    };
    $stmt = $Conn->prepare($sql);
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$record) {
        return null;
    }
    $record['level'] = $level;
    $record['id'] = (int) $record[$idColumn];
    return $record;
}

function wilayahParentOptions(string $level, ?int $parentId = null): array
{
    global $Conn;

    if ($level === 'city') {
        $stmt = $Conn->prepare('SELECT provinceId AS id, name, bps FROM region_province ORDER BY name ASC');
        $stmt->execute();
    } elseif ($level === 'district') {
        $stmt = $Conn->prepare('SELECT cityId AS id, name, bps FROM region_city WHERE provinceId = :parent_id ORDER BY name ASC');
        $stmt->execute([':parent_id' => (int) $parentId]);
    } elseif ($level === 'village') {
        $stmt = $Conn->prepare('SELECT districtId AS id, name, bps FROM region_district WHERE cityId = :parent_id ORDER BY name ASC');
        $stmt->execute([':parent_id' => (int) $parentId]);
    } else {
        return [];
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function wilayahGetAncestors(string $level, array $record): array
{
    $ancestors = [];
    if ($level === 'city') {
        $ancestors[] = ['label' => 'Provinsi', 'name' => $record['province_name'], 'bps' => $record['province_bps']];
    } elseif ($level === 'district') {
        $ancestors[] = ['label' => 'Provinsi', 'name' => $record['province_name'], 'bps' => $record['province_bps']];
        $ancestors[] = ['label' => 'Kabupaten/Kota', 'name' => $record['city_name'], 'bps' => $record['city_bps']];
    } elseif ($level === 'village') {
        $ancestors[] = ['label' => 'Provinsi', 'name' => $record['province_name'], 'bps' => $record['province_bps']];
        $ancestors[] = ['label' => 'Kabupaten/Kota', 'name' => $record['city_name'], 'bps' => $record['city_bps']];
        $ancestors[] = ['label' => 'Kecamatan', 'name' => $record['district_name'], 'bps' => $record['district_bps']];
    }
    return $ancestors;
}
