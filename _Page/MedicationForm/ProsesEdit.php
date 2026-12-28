<?php
/**
 * ProsesEdit.php
 * Memproses pembaruan data referensi medication form.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationFormHasAccess('Update Medication Form')) {
    medicationFormJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id       = filter_var($_POST['medicationFormId'] ?? '', FILTER_VALIDATE_INT);
$category = medicationFormInput('medicationFormCategory');
$group    = medicationFormInput('medicationFormGroup');
$name     = medicationFormInput('medicationFormName');
$display  = medicationFormInput('medicationFormDisplay');
$code     = medicationFormInput('medicationFormCode');
$system   = medicationFormInput('medicationFormSystem');

// ---------- Validasi Input ----------
if (!$id || $id < 1) {
    medicationFormJson(['status' => 'error', 'message' => 'ID referensi medication form tidak valid.']);
}

if ($category === '' || $group === '' || $name === '' || $display === '' || $code === '' || $system === '') {
    medicationFormJson(['status' => 'error', 'message' => 'Semua kolom wajib diisi.']);
}

if (!in_array($group, medicationFormAllowedGroups(), true)) {
    medicationFormJson(['status' => 'error', 'message' => 'Group sediaan harus Obat atau Alkes.']);
}

if (
    mb_strlen($category, 'UTF-8') > 255
    || mb_strlen($name, 'UTF-8') > 255
    || mb_strlen($display, 'UTF-8') > 255
    || mb_strlen($code, 'UTF-8') > 50
) {
    medicationFormJson(['status' => 'error', 'message' => 'Panjang karakter melebihi batas maksimal kolom database.']);
}

if (!filter_var($system, FILTER_VALIDATE_URL)) {
    medicationFormJson(['status' => 'error', 'message' => 'Sistem Referensi (System) harus berupa URL yang valid.']);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    $existing = medicationFormGetRecord((int) $id);
    if (!$existing) {
        $Conn->rollBack();
        medicationFormJson(['status' => 'error', 'message' => 'Data referensi medication form tidak ditemukan.']);
    }

    $check = $Conn->prepare(
        'SELECT 1 FROM medication_form_reference
         WHERE medicationFormCode = :code AND medicationFormId <> :id
         LIMIT 1'
    );
    $check->execute([':code' => $code, ':id' => (int) $id]);
    if ($check->fetchColumn()) {
        $Conn->rollBack();
        medicationFormJson(['status' => 'error', 'message' => 'Kode sediaan (Code) sudah digunakan oleh data lain.']);
    }

    $now       = gmdate('Y-m-d H:i:s');
    $accountId = !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;

    $stmt = $Conn->prepare(
        'UPDATE medication_form_reference SET
            medicationFormCategory = :category,
            medicationFormGroup = :group,
            medicationFormName = :name,
            medicationFormDisplay = :display,
            medicationFormCode = :code,
            medicationFormSystem = :system,
            UpdateAt = :updateAt,
            UpdateBy = :updateBy
         WHERE medicationFormId = :id'
    );
    $stmt->bindValue(':category', $category, PDO::PARAM_STR);
    $stmt->bindValue(':group', $group, PDO::PARAM_STR);
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':display', $display, PDO::PARAM_STR);
    $stmt->bindValue(':code', $code, PDO::PARAM_STR);
    $stmt->bindValue(':system', $system, PDO::PARAM_STR);
    $stmt->bindValue(':updateAt', $now, PDO::PARAM_STR);
    $stmt->bindValue(':updateBy', $accountId, $accountId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
    $stmt->execute();

    $Conn->commit();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication Form');
    medicationFormJson(['status' => 'success', 'message' => 'Referensi medication form berhasil diperbarui.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[MedicationForm update] ' . $exception->getMessage());
    medicationFormJson(['status' => 'error', 'message' => 'Gagal memperbarui data referensi medication form.']);
}
