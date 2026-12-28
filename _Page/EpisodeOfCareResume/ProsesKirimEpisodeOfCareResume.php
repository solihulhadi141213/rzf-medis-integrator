<?php
/**
 * ProsesKirimEpisodeOfCareResume.php
 * Mengirim episode of care yang belum memiliki ID ke SATUSEHAT (POST resource EpisodeOfCare).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!eocResumeHasAccess('Update Episode Of Care')) {
    eocResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
eocResumeRequireCsrf();

// ---------- Ambil Input ----------
$recordId = eocResumePostId('episodeOfCareId');
if ($recordId < 1) {
    eocResumeJson(['status' => 'error', 'message' => 'The episode of care ID is invalid.'], 422);
}

// ---------- Kunci pengiriman agar tidak terkirim ganda oleh dua pengguna bersamaan ----------
$lockName = 'eoc_resume_send_' . $recordId;
if (!eocResumeAcquireLock($lockName, 0)) {
    eocResumeJson(['status' => 'error', 'message' => 'This episode of care is being sent by another request. Try again shortly.'], 409);
}

// ---------- Validasi dan Kirim ----------
try {
    $record = eocResumeGetRecord($recordId);
    if (!$record) {
        $result = ['ok' => false, 'code' => 404, 'message' => 'The episode of care was not found.'];
    } elseif (trim((string) ($record['satuSehatCode'] ?? '')) !== '') {
        $result = ['ok' => false, 'code' => 409, 'message' => 'This episode of care already has an Episode Of Care ID.'];
    } else {
        $result = eocResumeSend($recordId);
    }
} catch (Throwable $exception) {
    error_log('[EOC Resume send] ' . $exception->getMessage());
    $result = ['ok' => false, 'code' => 500, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
} finally {
    eocResumeReleaseLock($lockName);
}

if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Episode Of Care');
    eocResumeJson(['status' => 'success', 'message' => 'Episode of care sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
eocResumeJson([
    'status'    => 'error',
    'message'   => $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
], $result['code'] ?? (!empty($result['missing']) ? 422 : 502));
