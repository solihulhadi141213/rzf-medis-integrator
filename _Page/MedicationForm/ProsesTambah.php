<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data referensi medication form baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationFormHasAccess('Create Medication Form')) {
    medicationFormJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$category = medicationFormInput('medicationFormCategory');
$group    = medicationFormInput('medicationFormGroup');
$name     = medicationFormInput('medicationFormName');
$display  = medicationFormInput('medicationFormDisplay');
$code     = medicationFormInput('medicationFormCode');
$system   = medicationFormInput('medicationFormSystem');

// ---------- Validasi Input ----------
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
    $check = $Conn->prepare('SELECT 1 FROM medication_form_reference WHERE medicationFormCode = :code LIMIT 1');
    $check->execute([':code' => $code]);
    if ($check->fetchColumn()) {
        medicationFormJson(['status' => 'error', 'message' => 'Kode sediaan (Code) sudah terdaftar. Gunakan kode lain.']);
    }

    $now       = gmdate('Y-m-d H:i:s');
    $accountId = !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;

    $stmt = $Conn->prepare(
        'INSERT INTO medication_form_reference
        (medicationFormCategory, medicationFormGroup, medicationFormName, medicationFormDisplay, medicationFormCode, medicationFormSystem, CreateAt, CreateBy, UpdateAt, UpdateBy)
        VALUES (:category, :group, :name, :display, :code, :system, :createAt, :createBy, :updateAt, :updateBy)'
    );
    $stmt->bindValue(':category', $category, PDO::PARAM_STR);
    $stmt->bindValue(':group', $group, PDO::PARAM_STR);
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':display', $display, PDO::PARAM_STR);
    $stmt->bindValue(':code', $code, PDO::PARAM_STR);
    $stmt->bindValue(':system', $system, PDO::PARAM_STR);
    $stmt->bindValue(':createAt', $now, PDO::PARAM_STR);
    $stmt->bindValue(':createBy', $accountId, $accountId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->bindValue(':updateAt', $now, PDO::PARAM_STR);
    $stmt->bindValue(':updateBy', $accountId, $accountId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->execute();

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Medication Form');
    medicationFormJson(['status' => 'success', 'message' => 'Referensi medication form berhasil ditambahkan.']);
} catch (Throwable $exception) {
    error_log('[MedicationForm create] ' . $exception->getMessage());
    medicationFormJson(['status' => 'error', 'message' => 'Gagal menyimpan data referensi medication form.']);
}
