<?php
/**
 * ProsesEditClinicalImpressionResume.php
 * Memproses perubahan clinical impression (pasien dan kunjungan tetap, K11) beserta investigasinya, mencatat waktu dan pengguna yang mengubah,
 * dan (opsional) mengirim ke SATUSEHAT: PUT bila ID sudah ada, POST bila belum (K10).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionResumeHasAccess('Edit Clinical Impression Resume')) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
clinicalImpressionResumeRequireCsrf();

// ---------- Ambil Input ----------
$recordId = clinicalImpressionResumePostId('id_clinical_impression');
if ($recordId < 1) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The clinical impression ID is invalid.'], 422);
}
$sendSatusehat = clinicalImpressionResumeInput('send_satusehat') === '1';

// ---------- Kunci per kunjungan (kunjungan diambil dari data tersimpan) ----------
try {
    $encounterStmt = $Conn->prepare('SELECT encounterId FROM clinical_impression WHERE id_clinical_impression = :id LIMIT 1');
    $encounterStmt->execute([':id' => $recordId]);
    $encounterId = (int) $encounterStmt->fetchColumn();
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume update lookup] ' . $exception->getMessage());
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The clinical impression could not be updated.'], 500);
}
if ($encounterId < 1) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The clinical impression was not found.'], 404);
}
$lockName = 'clinical_impression_resume_encounter_' . $encounterId;
if (!clinicalImpressionResumeAcquireLock($lockName)) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'Another clinical impression for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    // Kunci baris agar validasi dan update berjalan konsisten
    $lock = $Conn->prepare('SELECT * FROM clinical_impression WHERE id_clinical_impression = :id FOR UPDATE');
    $lock->execute([':id' => $recordId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        clinicalImpressionResumeReleaseLock($lockName);
        clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The clinical impression was not found.'], 404);
    }

    try {
        $data = clinicalImpressionResumeValidate($existing, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        clinicalImpressionResumeReleaseLock($lockName);
        clinicalImpressionResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    // Saat dikirim ke SATUSEHAT, ID lama dipertahankan agar resource diperbarui (PUT); bila belum ada, POST
    if ($sendSatusehat) {
        $data['SatuSehatCode'] = trim((string) ($existing['SatuSehatCode'] ?? '')) !== '' ? $existing['SatuSehatCode'] : '';
    }

    $assignments = [];
    foreach (clinicalImpressionResumeWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $Conn->prepare(
        'UPDATE clinical_impression SET ' . implode(', ', $assignments) . ', UpdateAt = :updateAt, UpdateBy = :updateBy
         WHERE id_clinical_impression = :recordId'
    )->execute(clinicalImpressionResumeWritableParameters($data) + [
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':updateBy' => clinicalImpressionResumeAccountId(),
        ':recordId' => $recordId,
    ]);
    clinicalImpressionResumeSaveInvestigations($recordId, $data['investigations']);
    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    clinicalImpressionResumeReleaseLock($lockName);
    error_log('[Clinical Impression Resume update] ' . $exception->getMessage());
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The clinical impression could not be updated.'], 500);
}
clinicalImpressionResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Perubahan lokal tetap tersimpan bila data belum lengkap atau pengiriman gagal.
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Clinical Impression Resume');
    clinicalImpressionResumeJson(['status' => 'success', 'message' => 'Clinical impression updated successfully.']);
}
try {
    $result = clinicalImpressionResumeSend($recordId);
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume update SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Clinical Impression Resume');
    clinicalImpressionResumeJson(['status' => 'success', 'message' => 'Clinical impression updated and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Clinical Impression Resume');
clinicalImpressionResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Clinical impression updated, but it was not sent to SATUSEHAT: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
