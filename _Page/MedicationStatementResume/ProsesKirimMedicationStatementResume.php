<?php
/**
 * ProsesKirimMedicationStatementResume.php
 * Mengirim medication statement yang belum memiliki ID ke SATUSEHAT (POST resource MedicationStatement).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationStatementResumeHasAccess('Edit Medication Statement')) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationStatementResumeRequireCsrf();

// ---------- Ambil Input ----------
$recordId = medicationStatementResumePostId('id_medication_statement');
if ($recordId < 1) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'The medication statement ID is invalid.'], 422);
}

// ---------- Kunci pengiriman agar tidak terkirim ganda oleh dua pengguna bersamaan ----------
$lockName = 'medication_statement_resume_send_' . $recordId;
if (!medicationStatementResumeAcquireLock($lockName, 0)) {
    medicationStatementResumeJson(['status' => 'error', 'message' => 'This medication statement is being sent by another request. Try again shortly.'], 409);
}

// ---------- Validasi dan Kirim ----------
try {
    $record = medicationStatementResumeGetRecord($recordId);
    if (!$record) {
        $result = ['ok' => false, 'code' => 404, 'message' => 'The medication statement was not found.'];
    } elseif (trim((string) ($record['SatuSehatCode'] ?? '')) !== '') {
        $result = ['ok' => false, 'code' => 409, 'message' => 'This medication statement already has a Medication Statement ID.'];
    } else {
        $result = medicationStatementResumeSend($recordId);
    }
} catch (Throwable $exception) {
    error_log('[Medication Statement Resume send] ' . $exception->getMessage());
    $result = ['ok' => false, 'code' => 500, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
} finally {
    medicationStatementResumeReleaseLock($lockName);
}

if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Medication Statement');
    medicationStatementResumeJson(['status' => 'success', 'message' => 'Medication statement sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
medicationStatementResumeJson([
    'status'    => 'error',
    'message'   => $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
], $result['code'] ?? (!empty($result['missing']) ? 422 : 502));
