<?php
/**
 * ProsesEdit.php
 * Memproses pembaruan data referensi Unit/Satuan berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!unitHasAccess('Update Unit Reference')) {
    unitJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil dan Validasi Input ----------
$id = filter_var($_POST['id_unit'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    unitJson(['status' => 'error', 'message' => 'ID unit/satuan tidak valid.']);
}

$data = [
    'name'    => unitInput('nama_unit'),
    'display' => unitInput('display_unit'),
    'code'    => unitInput('kode_unit'),
    'system'  => unitInput('sistem_unit'),
];

$error = unitValidate($data);
if ($error !== null) {
    unitJson(['status' => 'error', 'message' => $error]);
}

// ---------- Proses Database ----------
try {
    if (!unitGetRecord((int)$id)) {
        unitJson(['status' => 'error', 'message' => 'Data unit/satuan tidak ditemukan.']);
    }

    // Validasi duplikasi display (kecuali data yang sedang diedit)
    if (unitDisplayExists($data['display'], (int)$id)) {
        unitJson(['status' => 'error', 'message' => 'Display unit/satuan sudah digunakan.']);
    }

    // Metadata pembaruan: waktu UTC dan ID akun pengguna yang login
    $stmt = $Conn->prepare('UPDATE unit_reference SET unitName = :name, unitDisplay = :display, unitCode = :code, unitSystem = :system, UpdateAt = :updateAt, UpdateBy = :updateBy WHERE unitReferenceId = :id');
    $stmt->execute([
        ':name'     => $data['name'],
        ':display'  => $data['display'],
        ':code'     => $data['code'],
        ':system'   => $data['system'],
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':updateBy' => (int)$SessionIdAkses,
        ':id'       => (int)$id,
    ]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Unit Reference');
    unitJson(['status' => 'success', 'message' => 'Referensi unit/satuan berhasil diperbarui.']);
} catch (Throwable $exception) {
    error_log('[Unit update] ' . $exception->getMessage());
    unitJson(['status' => 'error', 'message' => 'Gagal memperbarui data unit/satuan.']);
}
