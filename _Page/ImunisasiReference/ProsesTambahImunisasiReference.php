<?php
/**
 * ProsesTambahImunisasiReference.php
 * Validasi dan simpan referensi imunisasi baru (status Active).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiReferenceHasAccess('Tambah Imunisasi Reference')) {
    imunisasiReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
imunisasiReferenceRequireCsrf();

// ---------- Validasi ----------
try {
    $data = imunisasiReferenceValidate($_POST);
} catch (InvalidArgumentException $exception) {
    imunisasiReferenceJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Proses ----------
try {
    $duplicate = imunisasiReferenceFindDuplicate($data);
    if ($duplicate !== null) {
        imunisasiReferenceJson(['status' => 'error', 'message' => $duplicate], 409);
    }
    $id = imunisasiReferenceInsert($data, imunisasiReferenceAccountId());
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Imunisasi Reference');
    imunisasiReferenceJson(['status' => 'success', 'message' => 'Referensi imunisasi berhasil ditambahkan.', 'id' => $id]);
} catch (Throwable $exception) {
    if (imunisasiReferenceIsDuplicateError($exception)) {
        imunisasiReferenceJson(['status' => 'error', 'message' => 'The vaccine name is already registered.'], 409);
    }
    error_log('[ImunisasiReference create] ' . $exception->getMessage());
    imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference could not be saved.'], 500);
}
