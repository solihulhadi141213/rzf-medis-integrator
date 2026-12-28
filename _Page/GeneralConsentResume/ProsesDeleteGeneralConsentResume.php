<?php
/**
 * ProsesDeleteGeneralConsentResume.php
 * Menghapus permanen dokumen General Consent (dokumen dibatalkan karena kesalahan).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Delete General Consent Resume')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
consentRequireCsrf();

// ---------- Ambil Input ----------
$id = consentPostId('id_general_consent');
if ($id < 1) {
    patientJson(['status' => 'error', 'message' => 'The General Consent ID is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $stmt = $Conn->prepare('DELETE FROM general_consent WHERE id_general_consent = :id');
    $stmt->execute([':id' => $id]);
    if ($stmt->rowCount() < 1) {
        patientJson(['status' => 'error', 'message' => 'The General Consent document was not found.'], 404);
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete General Consent Resume');
    patientJson(['status' => 'success', 'message' => 'General Consent document deleted permanently.']);
} catch (Throwable $exception) {
    error_log('[General Consent delete] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'The General Consent document could not be deleted.'], 500);
}
