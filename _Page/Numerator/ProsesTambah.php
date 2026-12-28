<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data referensi numerator baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!numeratorHasAccess('Create Medication Numerator')) {
    numeratorJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$name   = numeratorInput('medicationNumeratorName');
$unit   = numeratorInput('medicationNumeratorUnit');
$code   = numeratorInput('medicationNumeratorCode');
$system = numeratorInput('medicationNumeratorSystem');

// ---------- Validasi Input ----------
if ($name === '' || $unit === '' || $code === '' || $system === '') {
    numeratorJson(['status' => 'error', 'message' => 'Semua kolom wajib diisi.']);
}

if (
    mb_strlen($name, 'UTF-8') > 255
    || mb_strlen($unit, 'UTF-8') > 255
    || mb_strlen($code, 'UTF-8') > 50
    || mb_strlen($system, 'UTF-8') > 255
) {
    numeratorJson(['status' => 'error', 'message' => 'Panjang karakter melebihi batas maksimal kolom database.']);
}

if (!filter_var($system, FILTER_VALIDATE_URL)) {
    numeratorJson(['status' => 'error', 'message' => 'System harus berupa URL yang valid.']);
}

// ---------- Proses Database ----------
try {
    $check = $Conn->prepare('SELECT 1 FROM medication_numerator WHERE medicationNumeratorCode = :code LIMIT 1');
    $check->execute([':code' => $code]);
    if ($check->fetchColumn()) {
        numeratorJson(['status' => 'error', 'message' => 'Kode numerator (Code) sudah terdaftar. Gunakan kode lain.']);
    }

    $now       = gmdate('Y-m-d H:i:s');
    $accountId = !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;

    $stmt = $Conn->prepare(
        'INSERT INTO medication_numerator
        (medicationNumeratorName, medicationNumeratorUnit, medicationNumeratorCode, medicationNumeratorSystem, CreateAt, CreateBy, UpdateAt, UpdateBy)
        VALUES (:name, :unit, :code, :system, :createAt, :createBy, :updateAt, :updateBy)'
    );
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':unit', $unit, PDO::PARAM_STR);
    $stmt->bindValue(':code', $code, PDO::PARAM_STR);
    $stmt->bindValue(':system', $system, PDO::PARAM_STR);
    $stmt->bindValue(':createAt', $now, PDO::PARAM_STR);
    $stmt->bindValue(':createBy', $accountId, $accountId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->bindValue(':updateAt', $now, PDO::PARAM_STR);
    $stmt->bindValue(':updateBy', $accountId, $accountId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->execute();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Medication Numerator');
    numeratorJson(['status' => 'success', 'message' => 'Referensi numerator berhasil ditambahkan.']);
} catch (Throwable $exception) {
    error_log('[Numerator create] ' . $exception->getMessage());
    numeratorJson(['status' => 'error', 'message' => 'Gagal menyimpan data referensi numerator.']);
}
