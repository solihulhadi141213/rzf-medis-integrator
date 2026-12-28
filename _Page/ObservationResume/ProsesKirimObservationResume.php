<?php
/**
 * ProsesKirimObservationResume.php
 * Mengirim hasil pemeriksaan yang belum memiliki ID Observation ke SATUSEHAT (POST resource Observation).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('Edit Observation Resume')) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
observationResumeRequireCsrf();

// ---------- Ambil Input ----------
$observationResumeId = observationPostId('observationResumeId');
if ($observationResumeId < 1) {
    observationJson(['status' => 'error', 'message' => 'The observation result ID is invalid.'], 422);
}

// ---------- Kunci pengiriman agar tidak terkirim ganda oleh dua pengguna bersamaan ----------
$lockName = 'observation_resume_send_' . $observationResumeId;
try {
    $locked = (int) $Conn->query('SELECT GET_LOCK(' . $Conn->quote($lockName) . ', 0)')->fetchColumn() === 1;
} catch (Throwable $exception) {
    error_log('[Observation Resume send lock] ' . $exception->getMessage());
    $locked = false;
}
if (!$locked) {
    observationJson(['status' => 'error', 'message' => 'This observation result is being sent by another request. Try again shortly.'], 409);
}

// ---------- Validasi dan Kirim ----------
try {
    $record = observationResumeGetRecord($observationResumeId);
    if (!$record) {
        $result = ['ok' => false, 'code' => 404, 'message' => 'The observation result was not found.'];
    } elseif (trim((string) ($record['satuSehatCode'] ?? '')) !== '') {
        $result = ['ok' => false, 'code' => 409, 'message' => 'This observation result already has an Observation ID.'];
    } else {
        $result = observationResumeSend($observationResumeId);
    }
} catch (Throwable $exception) {
    error_log('[Observation Resume send] ' . $exception->getMessage());
    $result = ['ok' => false, 'code' => 500, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
} finally {
    $Conn->query('SELECT RELEASE_LOCK(' . $Conn->quote($lockName) . ')');
}

if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Observation Resume');
    observationJson(['status' => 'success', 'message' => 'Observation result sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
observationJson([
    'status'    => 'error',
    'message'   => $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
], $result['code'] ?? (!empty($result['missing']) ? 422 : 502));
