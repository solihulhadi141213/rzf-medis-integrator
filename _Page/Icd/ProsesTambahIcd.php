<?php
/**
 * ProsesTambahIcd.php
 * Menambahkan satu data referensi ICD.
 */

require_once __DIR__ . '/Common.php';

if (!icdHasAccess('Create ICD')) {
    icdJson(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
}
icdRequireCsrf();

$kode = icdPost('kode', 50);
$longDescription = icdPost('long_des', 255);
$shortDescription = icdPost('short_des', 255);
$version = icdPost('icd', 10);
if ($kode === '' || $longDescription === '' || $shortDescription === '' || !in_array($version, ['ICD9', 'ICD10', 'ICD11'], true)) {
    icdJson(['status' => 'error', 'message' => 'Kode, deskripsi panjang, deskripsi singkat, dan versi ICD wajib diisi dengan benar.'], 422);
}

try {
    $check = $Conn->prepare('SELECT 1 FROM icd WHERE kode = :kode LIMIT 1');
    $check->execute([':kode' => $kode]);
    if ($check->fetchColumn()) {
        icdJson(['status' => 'error', 'message' => 'Kode ICD sudah digunakan.'], 409);
    }

    $stmt = $Conn->prepare('INSERT INTO icd (kode, long_des, short_des, icd) VALUES (:kode, :long_des, :short_des, :icd)');
    $stmt->execute([
        ':kode' => $kode,
        ':long_des' => $longDescription,
        ':short_des' => $shortDescription,
        ':icd' => $version,
    ]);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create ICD');
    icdJson(['status' => 'success', 'message' => 'Referensi ICD berhasil ditambahkan.']);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        icdJson(['status' => 'error', 'message' => 'Kode ICD sudah digunakan.'], 409);
    }
    error_log('[ICD create] ' . $exception->getMessage());
    icdJson(['status' => 'error', 'message' => 'Gagal menyimpan referensi ICD.'], 500);
} catch (Throwable $exception) {
    error_log('[ICD create] ' . $exception->getMessage());
    icdJson(['status' => 'error', 'message' => 'Gagal menyimpan referensi ICD.'], 500);
}
