<?php
/**
 * ProsesKirimProcedureResume.php
 * Mengirim tindakan yang belum memiliki ID Procedure ke SATUSEHAT (POST resource Procedure).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Update Procedure')) {
    procedureResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
procedureResumeRequireCsrf();

// ---------- Ambil Input ----------
$procedureId = procedureResumePostId('procedureId');
if ($procedureId < 1) {
    procedureResumeJson(['status' => 'error', 'message' => 'The procedure ID is invalid.'], 422);
}

// ---------- Kunci pengiriman agar tidak terkirim ganda oleh dua pengguna bersamaan ----------
$lockName = 'procedure_resume_send_' . $procedureId;
if (!procedureResumeAcquireLock($lockName, 0)) {
    procedureResumeJson(['status' => 'error', 'message' => 'This procedure is being sent by another request. Try again shortly.'], 409);
}

// ---------- Validasi dan Kirim ----------
try {
    $record = procedureResumeGetRecord($procedureId);
    if (!$record) {
        $result = ['ok' => false, 'code' => 404, 'message' => 'The procedure was not found.'];
    } elseif (trim((string) ($record['satusehatCode'] ?? '')) !== '') {
        $result = ['ok' => false, 'code' => 409, 'message' => 'This procedure already has a Procedure ID.'];
    } else {
        $result = procedureResumeSend($procedureId);
    }
} catch (Throwable $exception) {
    error_log('[Procedure Resume send] ' . $exception->getMessage());
    $result = ['ok' => false, 'code' => 500, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
} finally {
    procedureResumeReleaseLock($lockName);
}

if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Procedure');
    procedureResumeJson(['status' => 'success', 'message' => 'Procedure sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
procedureResumeJson([
    'status'    => 'error',
    'message'   => $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
], $result['code'] ?? (!empty($result['missing']) ? 422 : 502));
