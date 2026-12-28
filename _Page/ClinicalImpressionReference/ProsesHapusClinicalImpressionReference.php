<?php
/**
 * ProsesHapusClinicalImpressionReference.php
 * Hapus permanen referensi evaluasi klinis dari database lokal (tanpa proses SATUSEHAT).
 * Data clinical_impression yang memakainya tetap ada: FK clinical_impression_to_reference bernilai ON DELETE SET NULL (K5).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionReferenceHasAccess('Hapus Clinical Impression Reference')) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
clinicalImpressionReferenceRequireCsrf();

// ---------- Ambil Input ----------
$id = clinicalImpressionReferencePostId('id_clinical_impression_reference');
if ($id < 1) {
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The clinical impression reference ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    if (!clinicalImpressionReferenceGetRecord($id, true)) {
        $Conn->rollBack();
        clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The clinical impression reference was not found.'], 404);
    }
    $stmt = $Conn->prepare('DELETE FROM clinical_impression_reference WHERE id_clinical_impression_reference = :id');
    $stmt->execute([':id' => $id]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Hapus Clinical Impression Reference');
    clinicalImpressionReferenceJson(['status' => 'success', 'message' => 'Referensi evaluasi klinis berhasil dihapus.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[ClinicalImpressionReference delete] ' . $exception->getMessage());
    clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The clinical impression reference could not be deleted.'], 500);
}
