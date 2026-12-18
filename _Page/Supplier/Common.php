<?php
/**
 * Common.php
 * Bootstrap, helper bersama, dan validasi untuk fitur Supplier.
 */

// Buffer output agar header JSON dan unduhan aman.
if (ob_get_level() === 0) {
    ob_start();
}
require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ---------- Metadata Kolom ----------
// Batas panjang karakter sesuai struktur tabel supplier.
function supplierColumnLimits(): array
{
    return [
        'company_name'    => 255,
        'company_contact' => 20,
        'company_email'   => 255,
        'company_address' => 255,
        'pic_name'        => 255,
        'pic_contact'     => 20,
        'bank_name'       => 255,
        'account_number'  => 34,
    ];
}

// Daftar field wajib pada master supplier.
function supplierRequiredFields(): array
{
    return [
        'company_name',
        'company_contact',
        'pic_name',
        'pic_contact',
    ];
}

// Label tampilan tiap field supplier.
function supplierFieldLabels(): array
{
    return [
        'company_name'    => 'Nama Perusahaan',
        'company_contact' => 'No Kontak Perusahaan',
        'company_email'   => 'Email Perusahaan',
        'company_address' => 'Alamat Operasional',
        'pic_name'        => 'Nama Lengkap PIC',
        'pic_contact'     => 'No Kontak PIC',
        'bank_name'       => 'Nama Bank',
        'account_number'  => 'No. Rekening',
    ];
}

// ---------- Helper Umum ----------
function supplierEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function supplierHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int)$SessionIdAkses, $feature);
}

function supplierJson(array $payload): void
{
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function supplierInput(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

function supplierOptionalInput(string $key): ?string
{
    $value = supplierInput($key);
    return $value === '' ? null : $value;
}

// Ambil satu baris supplier beserta nama pembuat dan pengubah.
function supplierGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT s.*, c.name AS created_by_name, u.name AS updated_by_name
         FROM supplier s
         LEFT JOIN account c ON c.accountId = s.create_by
         LEFT JOIN account u ON u.accountId = s.update_by
         WHERE s.id_supplier = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// Mengubah nilai waktu UTC menjadi waktu pengguna dengan format d/m/Y H:i T.
function supplierFormatDateTime($value, DateTimeZone $timezone): string
{
    if (empty($value)) {
        return '-';
    }
    try {
        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string)$value, new DateTimeZone('UTC'));
        if (!$date) {
            return '-';
        }
        return $date->setTimezone($timezone)->format('d/m/Y H:i T');
    } catch (Throwable) {
        return '-';
    }
}

// ---------- Validasi Data ----------
// Validasi mandatory, format, dan panjang karakter. Mengembalikan pesan error pertama atau null bila valid.
function supplierValidateRecord(array $data): ?string
{
    $values = [];
    foreach (array_keys(supplierColumnLimits()) as $field) {
        $values[$field] = trim((string)($data[$field] ?? ''));
    }

    foreach (supplierRequiredFields() as $field) {
        if ($values[$field] === '') {
            return 'Semua field wajib diisi.';
        }
    }

    if ($values['company_email'] !== '' && !filter_var($values['company_email'], FILTER_VALIDATE_EMAIL)) {
        return 'Format email perusahaan tidak valid.';
    }
    if (!preg_match('/^[\d\+\-\s()]+$/', $values['company_contact'])) {
        return 'Format nomor kontak perusahaan tidak valid.';
    }
    if (!preg_match('/^[\d\+\-\s()]+$/', $values['pic_contact'])) {
        return 'Format nomor kontak PIC tidak valid.';
    }
    if ($values['account_number'] !== '' && !preg_match('/^[\d\-\s]+$/', $values['account_number'])) {
        return 'Format nomor rekening tidak valid.';
    }

    $labels = supplierFieldLabels();
    foreach (supplierColumnLimits() as $field => $limit) {
        if (mb_strlen($values[$field], 'UTF-8') > $limit) {
            return 'Panjang ' . $labels[$field] . ' melebihi ' . $limit . ' karakter.';
        }
    }

    return null;
}

// Cek duplikat satu field dengan opsi mengecualikan ID yang sedang diedit.
function supplierFindDuplicate(string $field, string $value, int $excludeId = 0): ?string
{
    global $Conn;

    if (trim($value) === '') {
        return null;
    }

    $messages = [
        'company_name'    => 'Nama perusahaan sudah digunakan.',
        'company_contact' => 'No kontak perusahaan sudah digunakan.',
        'company_email'   => 'Email perusahaan sudah digunakan.',
        'pic_contact'     => 'No kontak PIC sudah digunakan.',
    ];
    if (!isset($messages[$field])) {
        return null;
    }

    $sql = 'SELECT 1 FROM supplier WHERE ' . $field . ' = :value';
    $params = [':value' => $value];
    if ($excludeId > 0) {
        $sql .= ' AND id_supplier <> :id';
        $params[':id'] = $excludeId;
    }
    $sql .= ' LIMIT 1';

    $stmt = $Conn->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn() ? $messages[$field] : null;
}

// Cek duplikat untuk semua kolom yang memiliki aturan unik logis.
function supplierCheckDuplicates(array $data, int $excludeId = 0): ?string
{
    foreach (['company_name', 'company_contact', 'company_email', 'pic_contact'] as $field) {
        $message = supplierFindDuplicate($field, trim((string)($data[$field] ?? '')), $excludeId);
        if ($message !== null) {
            return $message;
        }
    }
    return null;
}
