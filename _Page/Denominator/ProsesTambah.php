<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data referensi denominator baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!denominatorHasAccess('Create Medication Denominator')) {
    denominatorJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$name    = denominatorInput('medicationDenominatorName');
$display = denominatorInput('medicationDenominatorDisplay');
$code    = denominatorInput('medicationDenominatorCode');
$system  = denominatorInput('medicationDenominatorSystem');

// ---------- Validasi Input ----------
if ($name === '' || $display === '' || $code === '' || $system === '') {
    denominatorJson(['status' => 'error', 'message' => 'Semua kolom wajib diisi.']);
}

if (
    mb_strlen($name, 'UTF-8') > 255
    || mb_strlen($display, 'UTF-8') > 255
    || mb_strlen($code, 'UTF-8') > 50
    || mb_strlen($system, 'UTF-8') > 255
) {
    denominatorJson(['status' => 'error', 'message' => 'Panjang karakter melebihi batas maksimal kolom database.']);
}

if (!filter_var($system, FILTER_VALIDATE_URL)) {
    denominatorJson(['status' => 'error', 'message' => 'Sistem Referensi (System) harus berupa URL yang valid.']);
}

// ---------- Proses Database ----------
try {
    $check = $Conn->prepare('SELECT 1 FROM medication_denominator WHERE medicationDenominatorCode = :code LIMIT 1');
    $check->execute([':code' => $code]);
    if ($check->fetchColumn()) {
        denominatorJson(['status' => 'error', 'message' => 'Kode denominator (Code) sudah terdaftar. Gunakan kode lain.']);
    }

    $now       = gmdate('Y-m-d H:i:s');
    $accountId = !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;

    $stmt = $Conn->prepare(
        'INSERT INTO medication_denominator
        (medicationDenominatorName, medicationDenominatorDisplay, medicationDenominatorCode, medicationDenominatorSystem, CreateAt, CreateBy, UpdateAt, UpdateBy)
        VALUES (:name, :display, :code, :system, :createAt, :createBy, :updateAt, :updateBy)'
    );
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':display', $display, PDO::PARAM_STR);
    $stmt->bindValue(':code', $code, PDO::PARAM_STR);
    $stmt->bindValue(':system', $system, PDO::PARAM_STR);
    $stmt->bindValue(':createAt', $now, PDO::PARAM_STR);
    $stmt->bindValue(':createBy', $accountId, $accountId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->bindValue(':updateAt', $now, PDO::PARAM_STR);
    $stmt->bindValue(':updateBy', $accountId, $accountId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->execute();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Medication Denominator');
    denominatorJson(['status' => 'success', 'message' => 'Referensi denominator berhasil ditambahkan.']);
} catch (Throwable $exception) {
    error_log('[Denominator create] ' . $exception->getMessage());
    denominatorJson(['status' => 'error', 'message' => 'Gagal menyimpan data referensi denominator.']);
}
