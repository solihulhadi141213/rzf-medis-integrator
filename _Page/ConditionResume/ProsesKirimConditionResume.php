<?php
/**
 * ProsesKirimConditionResume.php
 * Mengirim diagnosis yang belum memiliki ID Condition ke SATUSEHAT (POST resource Condition).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!conditionHasAccess('Update Condition')) {
    conditionJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
conditionRequireCsrf();

// ---------- Ambil Input ----------
$diagnosisId = conditionPostId('diagnosisId');
if ($diagnosisId < 1) {
    conditionJson(['status' => 'error', 'message' => 'The diagnosis ID is invalid.'], 422);
}

// ---------- Kunci pengiriman agar tidak terkirim ganda oleh dua pengguna bersamaan ----------
$lockName = 'condition_resume_send_' . $diagnosisId;
if (!conditionAcquireLock($lockName, 0)) {
    conditionJson(['status' => 'error', 'message' => 'This diagnosis is being sent by another request. Try again shortly.'], 409);
}

// ---------- Validasi dan Kirim ----------
try {
    $record = conditionGetRecord($diagnosisId);
    if (!$record) {
        $result = ['ok' => false, 'code' => 404, 'message' => 'The diagnosis was not found.'];
    } elseif (trim((string) ($record['idCondition'] ?? '')) !== '') {
        $result = ['ok' => false, 'code' => 409, 'message' => 'This diagnosis already has a Condition ID.'];
    } else {
        $result = conditionSend($diagnosisId);
    }
} catch (Throwable $exception) {
    error_log('[Condition Resume send] ' . $exception->getMessage());
    $result = ['ok' => false, 'code' => 500, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
} finally {
    conditionReleaseLock($lockName);
}

if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Condition');
    conditionJson(['status' => 'success', 'message' => 'Diagnosis sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
conditionJson([
    'status'    => 'error',
    'message'   => $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
], $result['code'] ?? (!empty($result['missing']) ? 422 : 502));
