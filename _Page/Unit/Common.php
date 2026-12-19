<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk halaman Unit/Satuan (tabel unit_reference).
 */

// ---------- Bootstrap ----------
if (ob_get_level() === 0) {
    ob_start();
}
require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ---------- Konstanta ----------
const UNIT_MAX_UPLOAD_BYTES = 2097152; // 2 MB

// ---------- Helper Keamanan dan Output ----------
function unitEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function unitHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int)$SessionIdAkses, $feature);
}

function unitJson(array $payload): void
{
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function unitInput(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

// ---------- Helper Data ----------
function unitGetRecord(int $id): ?array
{
    global $Conn;
    // Nama pembuat dan pembaru diambil dari tabel account melalui JOIN
    $stmt = $Conn->prepare(
        'SELECT u.unitReferenceId, u.unitName, u.unitDisplay, u.unitCode, u.unitSystem,
                u.CreateAt, u.UpdateAt,
                ca.name AS createByName, ua.name AS updateByName
         FROM unit_reference AS u
         LEFT JOIN account AS ca ON ca.accountId = u.CreateBy
         LEFT JOIN account AS ua ON ua.accountId = u.UpdateBy
         WHERE u.unitReferenceId = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// Validasi URL untuk kolom unitSystem (hanya http / https).
function unitIsValidUrl(string $url): bool
{
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

// Mengembalikan pesan error validasi, atau null jika data valid.
// $data: name, display, code, system (sudah di-trim).
function unitValidate(array $data): ?string
{
    $labels = [
        'name'    => 'Unit/Satuan',
        'display' => 'Display',
        'code'    => 'Kode',
        'system'  => 'System',
    ];
    foreach ($labels as $key => $label) {
        if ($data[$key] === '') {
            return $label . ' wajib diisi.';
        }
    }
    if (mb_strlen($data['name'], 'UTF-8') > 255
        || mb_strlen($data['display'], 'UTF-8') > 255
        || mb_strlen($data['code'], 'UTF-8') > 255) {
        return 'Panjang data melebihi batas kolom.';
    }
    if (!unitIsValidUrl($data['system'])) {
        return 'System harus berupa URL yang valid (http:// atau https://).';
    }
    return null;
}

// Mengecek apakah unitDisplay sudah dipakai data lain (ID $exceptId dikecualikan).
function unitDisplayExists(string $display, int $exceptId = 0): bool
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT 1 FROM unit_reference WHERE unitDisplay = :display AND unitReferenceId <> :id LIMIT 1');
    $stmt->execute([':display' => $display, ':id' => $exceptId]);
    return (bool)$stmt->fetchColumn();
}
