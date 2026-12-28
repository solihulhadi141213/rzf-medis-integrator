<?php
/**
 * ProsesUpdateGeneralConsentResume.php
 * Menyimpan tanda tangan petugas dan/atau pemberi pernyataan.
 * Tanda tangan yang sudah tersimpan tidak dapat ditimpa, dan dokumen yang sudah ditandatangani
 * pemberi pernyataan tidak dapat diubah lagi (menjaga keabsahan dokumen).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Update General Consent Resume')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
consentRequireCsrf();

// ---------- Ambil dan Validasi Input ----------
$id = consentPostId('id_general_consent');
if ($id < 1) {
    patientJson(['status' => 'error', 'message' => 'The General Consent ID is invalid.'], 422);
}
try {
    $officerSignature = consentValidateSignature(consentInput('petugas_edukasi_ttd'), 'Officer');
    $signerSignature  = consentValidateSignature(consentInput('penandatangan_ttd'), 'Signer');
} catch (InvalidArgumentException $exception) {
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}
if ($officerSignature === null && $signerSignature === null) {
    patientJson(['status' => 'error', 'message' => 'Draw at least one signature before saving.'], 422);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();
    $stmt = $Conn->prepare('SELECT petugas_edukasi_ttd, penandatangan_ttd FROM general_consent WHERE id_general_consent = :id FOR UPDATE');
    $stmt->execute([':id' => $id]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$current) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'The General Consent document was not found.'], 404);
    }
    if (trim((string) ($current['penandatangan_ttd'] ?? '')) !== '') {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'This document has already been signed by the signer and can no longer be changed.'], 409);
    }

    // Hanya kolom tanda tangan yang masih kosong yang diisi
    $assignments = [];
    $parameters = [':id' => $id];
    if ($officerSignature !== null && trim((string) ($current['petugas_edukasi_ttd'] ?? '')) === '') {
        $assignments[] = 'petugas_edukasi_ttd = :officer';
        $parameters[':officer'] = $officerSignature;
    }
    if ($signerSignature !== null) {
        $assignments[] = 'penandatangan_ttd = :signer';
        $parameters[':signer'] = $signerSignature;
    }
    if (!$assignments) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'There is no new signature to save.'], 422);
    }
    $Conn->prepare('UPDATE general_consent SET ' . implode(', ', $assignments) . ' WHERE id_general_consent = :id')->execute($parameters);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update General Consent Resume');
    patientJson(['status' => 'success', 'message' => 'Signature saved successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[General Consent signature] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'The signature could not be saved.'], 500);
}
