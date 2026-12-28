<?php
/**
 * ProsesKirimCarePlanResume.php
 * Mengirim rencana perawatan yang belum memiliki ID ke SATUSEHAT (POST resource CarePlan).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanResumeHasAccess('Update Care Plan')) {
    carePlanResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
carePlanResumeRequireCsrf();

// ---------- Ambil Input ----------
$recordId = carePlanResumePostId('CarePlanId');
if ($recordId < 1) {
    carePlanResumeJson(['status' => 'error', 'message' => 'The care plan ID is invalid.'], 422);
}

// ---------- Kunci pengiriman agar tidak terkirim ganda oleh dua pengguna bersamaan ----------
$lockName = 'care_plan_resume_send_' . $recordId;
if (!carePlanResumeAcquireLock($lockName, 0)) {
    carePlanResumeJson(['status' => 'error', 'message' => 'This care plan is being sent by another request. Try again shortly.'], 409);
}

// ---------- Validasi dan Kirim ----------
try {
    $record = carePlanResumeGetRecord($recordId);
    if (!$record) {
        $result = ['ok' => false, 'code' => 404, 'message' => 'The care plan was not found.'];
    } elseif (trim((string) ($record['SatuSehatCode'] ?? '')) !== '') {
        $result = ['ok' => false, 'code' => 409, 'message' => 'This care plan already has a Care Plan ID.'];
    } else {
        $result = carePlanResumeSend($recordId);
    }
} catch (Throwable $exception) {
    error_log('[Care Plan Resume send] ' . $exception->getMessage());
    $result = ['ok' => false, 'code' => 500, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
} finally {
    carePlanResumeReleaseLock($lockName);
}

if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Care Plan');
    carePlanResumeJson(['status' => 'success', 'message' => 'Care plan sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
carePlanResumeJson([
    'status'    => 'error',
    'message'   => $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
], $result['code'] ?? (!empty($result['missing']) ? 422 : 502));
