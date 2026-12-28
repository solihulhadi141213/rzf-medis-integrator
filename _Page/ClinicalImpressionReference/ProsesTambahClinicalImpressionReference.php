<?php
/**
 * ProsesTambahClinicalImpressionReference.php
 * Validasi (mandatory, format, duplikat Code dan nama), sanitasi, lalu simpan referensi evaluasi klinis baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionReferenceHasAccess('Tambah Clinical Impression Reference')) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
clinicalImpressionReferenceRequireCsrf();

// ---------- Validasi ----------
try {
    $data = clinicalImpressionReferenceValidate($_POST);
} catch (InvalidArgumentException $exception) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Proses ----------
try {
    $duplicate = clinicalImpressionReferenceFindDuplicate($data);
    if ($duplicate !== null) {
        clinicalImpressionReferenceJson(['status' => 'error', 'message' => $duplicate], 409);
    }
    $id = clinicalImpressionReferenceInsert($data, clinicalImpressionReferenceAccountId());
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Clinical Impression Reference');
    clinicalImpressionReferenceJson(['status' => 'success', 'message' => 'Referensi evaluasi klinis berhasil ditambahkan.', 'id' => $id]);
} catch (Throwable $exception) {
    error_log('[ClinicalImpressionReference create] ' . $exception->getMessage());
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The clinical impression reference could not be saved.'], 500);
}
