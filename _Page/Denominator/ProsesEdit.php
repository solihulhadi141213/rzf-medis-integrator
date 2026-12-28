<?php
/**
 * ProsesEdit.php
 * Memproses pembaruan data referensi denominator.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!denominatorHasAccess('Update Medication Denominator')) {
    denominatorJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id      = filter_var($_POST['medicationDenominatorId'] ?? '', FILTER_VALIDATE_INT);
$name    = denominatorInput('medicationDenominatorName');
$display = denominatorInput('medicationDenominatorDisplay');
$code    = denominatorInput('medicationDenominatorCode');
$system  = denominatorInput('medicationDenominatorSystem');

// ---------- Validasi Input ----------
if (!$id || $id < 1) {
    denominatorJson(['status' => 'error', 'message' => 'ID referensi denominator tidak valid.']);
}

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
    $Conn->beginTransaction();

    $existing = denominatorGetRecord((int) $id);
    if (!$existing) {
        $Conn->rollBack();
        denominatorJson(['status' => 'error', 'message' => 'Data referensi denominator tidak ditemukan.']);
    }

    $check = $Conn->prepare(
        'SELECT 1 FROM medication_denominator
         WHERE medicationDenominatorCode = :code AND medicationDenominatorId <> :id
         LIMIT 1'
    );
    $check->execute([':code' => $code, ':id' => (int) $id]);
    if ($check->fetchColumn()) {
        $Conn->rollBack();
        denominatorJson(['status' => 'error', 'message' => 'Kode denominator (Code) sudah digunakan oleh data lain.']);
    }

    $now       = gmdate('Y-m-d H:i:s');
    $accountId = !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;

    $stmt = $Conn->prepare(
        'UPDATE medication_denominator SET
            medicationDenominatorName = :name,
            medicationDenominatorDisplay = :display,
            medicationDenominatorCode = :code,
            medicationDenominatorSystem = :system,
            UpdateAt = :updateAt,
            UpdateBy = :updateBy
         WHERE medicationDenominatorId = :id'
    );
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':display', $display, PDO::PARAM_STR);
    $stmt->bindValue(':code', $code, PDO::PARAM_STR);
    $stmt->bindValue(':system', $system, PDO::PARAM_STR);
    $stmt->bindValue(':updateAt', $now, PDO::PARAM_STR);
    $stmt->bindValue(':updateBy', $accountId, $accountId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
    $stmt->execute();

    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication Denominator');
    denominatorJson(['status' => 'success', 'message' => 'Referensi denominator berhasil diperbarui.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Denominator update] ' . $exception->getMessage());
    denominatorJson(['status' => 'error', 'message' => 'Gagal memperbarui data referensi denominator.']);
}
