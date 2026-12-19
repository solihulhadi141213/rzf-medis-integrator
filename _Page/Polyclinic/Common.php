<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk halaman Poliklinik (tabel polyclinic).
 */

// ---------- Bootstrap ----------
if (ob_get_level() === 0) {
    ob_start();
}
require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ---------- Helper Keamanan dan Output ----------
function polyclinicEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function polyclinicHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int)$SessionIdAkses, $feature);
}

function polyclinicJson(array $payload): void
{
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function polyclinicInput(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

// ---------- Helper Data ----------
// Mengambil satu data poliklinik beserta nama pembuat dan pembaru (JOIN ke account)
function polyclinicGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT pc.polyclinicId, pc.satuSehatCode, pc.polyclinicCode, pc.polyclinicName,
                pc.polyclinicStatus, pc.createdDate, pc.updatedDate,
                ca.name AS createdByName, ua.name AS updatedByName
         FROM polyclinic AS pc
         LEFT JOIN account AS ca ON ca.accountId = pc.createdBy
         LEFT JOIN account AS ua ON ua.accountId = pc.updatedBy
         WHERE pc.polyclinicId = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// Mengecek apakah nilai kolom sudah dipakai data lain.
// Nilai kosong tidak diperiksa (dibiarkan boleh kosong / tidak unik).
function polyclinicValueExists(string $column, string $value, int $exceptId = 0): bool
{
    global $Conn;
    if ($value === '') {
        return false;
    }
    // Hanya kolom yang diizinkan (whitelist) yang dapat dipakai dalam query
    $allowed = ['satuSehatCode', 'polyclinicCode', 'polyclinicName'];
    if (!in_array($column, $allowed, true)) {
        return false;
    }
    $stmt = $Conn->prepare("SELECT 1 FROM polyclinic WHERE $column = :value AND polyclinicId <> :id LIMIT 1");
    $stmt->execute([':value' => $value, ':id' => $exceptId]);
    return (bool)$stmt->fetchColumn();
}

// Mengembalikan pesan error validasi, atau null jika data valid.
// $data: code, name, status (sudah di-trim / di-cast).
function polyclinicValidate(array $data): ?string
{
    if ($data['code'] === '') {
        return 'Kode Poliklinik wajib diisi.';
    }
    if ($data['name'] === '') {
        return 'Nama Poliklinik wajib diisi.';
    }
    if (mb_strlen($data['code'], 'UTF-8') > 255 || mb_strlen($data['name'], 'UTF-8') > 255) {
        return 'Panjang data melebihi batas kolom.';
    }
    if (!in_array($data['status'], [0, 1], true)) {
        return 'Status hanya boleh Active atau Inactive.';
    }
    return null;
}

// ---------- Helper SATUSEHAT (Location) ----------
// Mengirim request FHIR Location ke SATUSEHAT memakai token dari generateTokenSatusehat().
// Mengembalikan ['status' => 'success', 'body' => array] atau ['status' => 'error', 'message' => string].
function polyclinicSatuSehatRequest(string $method, string $path, ?array $payload): array
{
    global $Conn;

    $credStmt = $Conn->prepare('SELECT baseUrl, organizationId FROM satusehat WHERE status = 1 LIMIT 1');
    $credStmt->execute();
    $credential = $credStmt->fetch(PDO::FETCH_ASSOC);
    if (!$credential) {
        return ['status' => 'error', 'message' => 'Tidak ada koneksi SATUSEHAT yang aktif.'];
    }

    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        return ['status' => 'error', 'message' => 'Gagal mendapatkan token SATUSEHAT: ' . ($tokenResult['message'] ?? '-')];
    }

    $baseUrl = rtrim((string)$credential['baseUrl'], '/');
    $ch = curl_init();
    $options = [
        CURLOPT_URL => $baseUrl . '/fhir-r4/v1/Location' . $path,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $tokenResult['token'],
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ];
    if ($payload !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($payload);
    }
    curl_setopt_array($ch, $options);

    $response  = curl_exec($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    unset($ch);

    if ($response === false) {
        return ['status' => 'error', 'message' => 'Gagal menghubungi API SATUSEHAT: ' . $curlError];
    }
    if ($httpCode !== 200 && $httpCode !== 201) {
        return ['status' => 'error', 'message' => 'SATUSEHAT menolak permintaan (HTTP ' . $httpCode . '): ' . substr((string)$response, 0, 300)];
    }

    $body = json_decode((string)$response, true);
    if (!is_array($body) || empty($body['id'])) {
        return ['status' => 'error', 'message' => 'Respons SATUSEHAT tidak berisi ID Location.'];
    }
    return ['status' => 'success', 'body' => $body, 'organizationId' => (string)$credential['organizationId']];
}

// Membuat Location baru di SATUSEHAT dan mengembalikan ID Location-nya.
function polyclinicCreateLocation(string $code, string $name, int $status): array
{
    $organizationId = polyclinicActiveOrganizationId();
    if ($organizationId === null) {
        return ['status' => 'error', 'message' => 'Tidak ada koneksi SATUSEHAT yang aktif.'];
    }
    $payload = [
        'resourceType' => 'Location',
        'identifier'   => [[
            'system' => 'http://sys-ids.kemkes.go.id/location/' . $organizationId,
            'value'  => $code,
        ]],
        'name'   => $name,
        'status' => $status === 1 ? 'active' : 'inactive',
    ];
    $result = polyclinicSatuSehatRequest('POST', '', $payload);
    if ($result['status'] !== 'success') {
        return $result;
    }
    return ['status' => 'success', 'id' => (string)$result['body']['id']];
}

// Memperbarui Location yang sudah ada di SATUSEHAT (nama, kode, dan status).
function polyclinicUpdateLocation(string $locationId, string $code, string $name, int $status): array
{
    $organizationId = polyclinicActiveOrganizationId();
    if ($organizationId === null) {
        return ['status' => 'error', 'message' => 'Tidak ada koneksi SATUSEHAT yang aktif.'];
    }
    $payload = [
        'resourceType' => 'Location',
        'id'           => $locationId,
        'identifier'   => [[
            'system' => 'http://sys-ids.kemkes.go.id/location/' . $organizationId,
            'value'  => $code,
        ]],
        'name'   => $name,
        'status' => $status === 1 ? 'active' : 'inactive',
    ];
    return polyclinicSatuSehatRequest('PUT', '/' . rawurlencode($locationId), $payload);
}

// Mengambil organizationId dari koneksi SATUSEHAT yang aktif.
function polyclinicActiveOrganizationId(): ?string
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1');
    $stmt->execute();
    $value = $stmt->fetchColumn();
    return $value === false ? null : (string)$value;
}
