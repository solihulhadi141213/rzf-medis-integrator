<?php
/**
 * ProsesTambahClinicalImpressionResume.php
 * Memproses penambahan clinical impression (validasi wajib, format, duplikat), membuat ClinicalImpressionCode (UUID) otomatis, menyimpan investigasi,
 * lalu (opsional) mengirimnya ke resource ClinicalImpression SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionResumeHasAccess('Tambah Clinical Impression Resume')) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
clinicalImpressionResumeRequireCsrf();

$sendSatusehat = clinicalImpressionResumeInput('send_satusehat') === '1';
$encounterId = clinicalImpressionResumePostId('encounterId');
if ($encounterId < 1) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'Visit is required.'], 422);
}

// ---------- Kunci per kunjungan selama validasi duplikat dan penyimpanan ----------
$lockName = 'clinical_impression_resume_encounter_' . $encounterId;
if (!clinicalImpressionResumeAcquireLock($lockName)) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'Another clinical impression for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
$recordId = 0;
try {
    $Conn->beginTransaction();
    try {
        $data = clinicalImpressionResumeValidate(null, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        clinicalImpressionResumeReleaseLock($lockName);
        clinicalImpressionResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    $columns = clinicalImpressionResumeWritableColumns();
    $now = gmdate('Y-m-d H:i:s');
    $Conn->prepare(
        'INSERT INTO clinical_impression (ClinicalImpressionCode, ' . implode(', ', $columns) . ', CreateAt, UpdateAt, CreateBy, UpdateBy)
         VALUES (:ClinicalImpressionCode, :' . implode(', :', $columns) . ', :createAt, :updateAt, :createBy, :updateBy)'
    )->execute(clinicalImpressionResumeWritableParameters($data) + [
        ':ClinicalImpressionCode' => clinicalImpressionResumeGenerateCode(),
        ':createAt'               => $now,
        ':updateAt'               => $now,
        ':createBy'               => clinicalImpressionResumeAccountId(),
        ':updateBy'               => clinicalImpressionResumeAccountId(),
    ]);
    $recordId = (int) $Conn->lastInsertId();
    clinicalImpressionResumeSaveInvestigations($recordId, $data['investigations']);
    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    clinicalImpressionResumeReleaseLock($lockName);
    error_log('[Clinical Impression Resume create] ' . $exception->getMessage());
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The clinical impression could not be saved.'], 500);
}
clinicalImpressionResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Data lokal tetap tersimpan bila data belum lengkap atau pengiriman gagal; pengguna dapat mengirim ulang
// melalui badge Kirim atau form edit (bagian F rencana).
if (!$sendSatusehat) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Clinical Impression Resume');
    clinicalImpressionResumeJson(['status' => 'success', 'message' => 'Clinical impression saved successfully.']);
}
try {
    $result = clinicalImpressionResumeSend($recordId);
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume create SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Clinical Impression Resume');
    clinicalImpressionResumeJson(['status' => 'success', 'message' => 'Clinical impression saved and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Clinical Impression Resume');
clinicalImpressionResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Clinical impression saved, but it was not sent to SATUSEHAT: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
