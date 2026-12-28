<?php
/**
 * ProsesEditIcd.php
 * Memperbarui satu data referensi ICD.
 */

require_once __DIR__ . '/Common.php';

if (!icdHasAccess('Update ICD')) {
    icdJson(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
}
icdRequireCsrf();

$id = filter_var($_POST['id_icd'] ?? '', FILTER_VALIDATE_INT);
$kode = icdPost('kode', 50);
$longDescription = icdPost('long_des', 255);
$shortDescription = icdPost('short_des', 255);
$version = icdPost('icd', 10);
if ($id === false || $id < 1) {
    icdJson(['status' => 'error', 'message' => 'ID ICD tidak valid.'], 422);
}
if ($kode === '' || $longDescription === '' || $shortDescription === '' || !in_array($version, ['ICD9', 'ICD10', 'ICD11'], true)) {
    icdJson(['status' => 'error', 'message' => 'Kode, deskripsi panjang, deskripsi singkat, dan versi ICD wajib diisi dengan benar.'], 422);
}

try {
    if (!icdGetRecord((int) $id)) {
        icdJson(['status' => 'error', 'message' => 'Data ICD tidak ditemukan.'], 404);
    }

    $check = $Conn->prepare('SELECT 1 FROM icd WHERE kode = :kode AND id_icd <> :id LIMIT 1');
    $check->execute([':kode' => $kode, ':id' => (int) $id]);
    if ($check->fetchColumn()) {
        icdJson(['status' => 'error', 'message' => 'Kode ICD sudah digunakan.'], 409);
    }

    $stmt = $Conn->prepare('UPDATE icd SET kode = :kode, long_des = :long_des, short_des = :short_des, icd = :icd WHERE id_icd = :id');
    $stmt->execute([
        ':kode' => $kode,
        ':long_des' => $longDescription,
        ':short_des' => $shortDescription,
        ':icd' => $version,
        ':id' => (int) $id,
    ]);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update ICD');
    icdJson(['status' => 'success', 'message' => 'Referensi ICD berhasil diperbarui.']);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        icdJson(['status' => 'error', 'message' => 'Kode ICD sudah digunakan.'], 409);
    }
    error_log('[ICD update] ' . $exception->getMessage());
    icdJson(['status' => 'error', 'message' => 'Gagal memperbarui referensi ICD.'], 500);
} catch (Throwable $exception) {
    error_log('[ICD update] ' . $exception->getMessage());
    icdJson(['status' => 'error', 'message' => 'Gagal memperbarui referensi ICD.'], 500);
}
