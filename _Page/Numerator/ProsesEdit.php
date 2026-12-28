<?php
/**
 * ProsesEdit.php
 * Memproses pembaruan data referensi numerator.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!numeratorHasAccess('Update Medication Numerator')) {
    numeratorJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id     = filter_var($_POST['medicationNumeratorId'] ?? '', FILTER_VALIDATE_INT);
$name   = numeratorInput('medicationNumeratorName');
$unit   = numeratorInput('medicationNumeratorUnit');
$code   = numeratorInput('medicationNumeratorCode');
$system = numeratorInput('medicationNumeratorSystem');

// ---------- Validasi Input ----------
if (!$id || $id < 1) {
    numeratorJson(['status' => 'error', 'message' => 'ID referensi numerator tidak valid.']);
}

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
    $Conn->beginTransaction();

    $existing = numeratorGetRecord((int) $id);
    if (!$existing) {
        $Conn->rollBack();
        numeratorJson(['status' => 'error', 'message' => 'Data referensi numerator tidak ditemukan.']);
    }

    $check = $Conn->prepare(
        'SELECT 1 FROM medication_numerator
         WHERE medicationNumeratorCode = :code AND medicationNumeratorId <> :id
         LIMIT 1'
    );
    $check->execute([':code' => $code, ':id' => (int) $id]);
    if ($check->fetchColumn()) {
        $Conn->rollBack();
        numeratorJson(['status' => 'error', 'message' => 'Kode numerator (Code) sudah digunakan oleh data lain.']);
    }

    $now       = gmdate('Y-m-d H:i:s');
    $accountId = !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;

    $stmt = $Conn->prepare(
        'UPDATE medication_numerator SET
            medicationNumeratorName = :name,
            medicationNumeratorUnit = :unit,
            medicationNumeratorCode = :code,
            medicationNumeratorSystem = :system,
            UpdateAt = :updateAt,
            UpdateBy = :updateBy
         WHERE medicationNumeratorId = :id'
    );
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':unit', $unit, PDO::PARAM_STR);
    $stmt->bindValue(':code', $code, PDO::PARAM_STR);
    $stmt->bindValue(':system', $system, PDO::PARAM_STR);
    $stmt->bindValue(':updateAt', $now, PDO::PARAM_STR);
    $stmt->bindValue(':updateBy', $accountId, $accountId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
    $stmt->execute();

    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication Numerator');
    numeratorJson(['status' => 'success', 'message' => 'Referensi numerator berhasil diperbarui.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Numerator update] ' . $exception->getMessage());
    numeratorJson(['status' => 'error', 'message' => 'Gagal memperbarui data referensi numerator.']);
}
