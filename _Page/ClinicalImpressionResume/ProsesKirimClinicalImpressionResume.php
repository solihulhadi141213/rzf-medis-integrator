<?php
/**
 * ProsesKirimClinicalImpressionResume.php
 * Mengirim clinical impression yang belum memiliki ID ke SATUSEHAT (POST resource ClinicalImpression).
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

// ---------- Kunci pengiriman agar tidak terkirim ganda oleh dua pengguna bersamaan ----------
$lockName = 'clinical_impression_resume_send_' . $recordId;
if (!clinicalImpressionResumeAcquireLock($lockName, 0)) {
    clinicalImpressionResumeJson(['status' => 'error', 'message' => 'This clinical impression is being sent by another request. Try again shortly.'], 409);
}

// ---------- Validasi dan Kirim ----------
try {
    $record = clinicalImpressionResumeGetRecord($recordId);
    if (!$record) {
        $result = ['ok' => false, 'code' => 404, 'message' => 'The clinical impression was not found.'];
    } elseif (trim((string) ($record['SatuSehatCode'] ?? '')) !== '') {
        $result = ['ok' => false, 'code' => 409, 'message' => 'This clinical impression already has a Clinical Impression ID.'];
    } else {
        $result = clinicalImpressionResumeSend($recordId);
    }
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume send] ' . $exception->getMessage());
    $result = ['ok' => false, 'code' => 500, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
} finally {
    clinicalImpressionResumeReleaseLock($lockName);
}

if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Clinical Impression Resume');
    clinicalImpressionResumeJson(['status' => 'success', 'message' => 'Clinical impression sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
clinicalImpressionResumeJson([
    'status'    => 'error',
    'message'   => $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
], $result['code'] ?? (!empty($result['missing']) ? 422 : 502));
