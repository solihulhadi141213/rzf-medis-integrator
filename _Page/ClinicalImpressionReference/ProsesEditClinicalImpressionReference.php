<?php
/**
 * ProsesEditClinicalImpressionReference.php
 * Memperbarui referensi evaluasi klinis dan mencatat waktu (UTC) serta akun pengubah.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionReferenceHasAccess('Edit Clinical Impression Reference')) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
clinicalImpressionReferenceRequireCsrf();

// ---------- Ambil dan Validasi Input ----------
$id = clinicalImpressionReferencePostId('id_clinical_impression_reference');
if ($id < 1) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The clinical impression reference ID is invalid.'], 422);
}
try {
    $data = clinicalImpressionReferenceValidate($_POST);
} catch (InvalidArgumentException $exception) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    if (!clinicalImpressionReferenceGetRecord($id, true)) {
        $Conn->rollBack();
        clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The clinical impression reference was not found.'], 404);
    }
    $duplicate = clinicalImpressionReferenceFindDuplicate($data, $id);
    if ($duplicate !== null) {
        $Conn->rollBack();
        clinicalImpressionReferenceJson(['status' => 'error', 'message' => $duplicate], 409);
    }

    $stmt = $Conn->prepare(
        'UPDATE clinical_impression_reference SET
            clinical_impression_name = :name, clinical_impression_code = :code, clinical_impression_display = :display,
            clinical_impression_system = :system, UpdateAt = :updateAt, UpdateBy = :updateBy
         WHERE id_clinical_impression_reference = :id'
    );
    $stmt->execute([
        ':name'     => $data['clinical_impression_name'],
        ':code'     => $data['clinical_impression_code'],
        ':display'  => $data['clinical_impression_display'],
        ':system'   => $data['clinical_impression_system'],
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':updateBy' => clinicalImpressionReferenceAccountId(),
        ':id'       => $id,
    ]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Clinical Impression Reference');
    clinicalImpressionReferenceJson(['status' => 'success', 'message' => 'Referensi evaluasi klinis berhasil diperbarui.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[ClinicalImpressionReference update] ' . $exception->getMessage());
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The clinical impression reference could not be updated.'], 500);
}
