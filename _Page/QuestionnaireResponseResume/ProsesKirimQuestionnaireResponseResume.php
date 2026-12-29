<?php
/**
 * ProsesKirimQuestionnaireResponseResume.php
 * Mengirim questionnaire response yang belum memiliki ID ke SATUSEHAT (POST resource QuestionnaireResponse).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireResponseResumeHasAccess('Edit Questionnaire Response')) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
questionnaireResponseResumeRequireCsrf();

// ---------- Ambil Input ----------
$recordId = questionnaireResponseResumePostId('id_questionnaire_response');
if ($recordId < 1) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The questionnaire response ID is invalid.'], 422);
}

// ---------- Kunci pengiriman agar tidak terkirim ganda oleh dua pengguna bersamaan ----------
$lockName = 'questionnaire_response_resume_send_' . $recordId;
if (!questionnaireResponseResumeAcquireLock($lockName, 0)) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'This questionnaire response is being sent by another request. Try again shortly.'], 409);
}

// ---------- Validasi dan Kirim ----------
try {
    $record = questionnaireResponseResumeGetRecord($recordId);
    if (!$record) {
        $result = ['ok' => false, 'code' => 404, 'message' => 'The questionnaire response was not found.'];
    } elseif (trim((string) ($record['SatuSehatCode'] ?? '')) !== '') {
        $result = ['ok' => false, 'code' => 409, 'message' => 'This questionnaire response already has a Questionnaire Response ID.'];
    } else {
        $result = questionnaireResponseResumeSend($recordId);
    }
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume send] ' . $exception->getMessage());
    $result = ['ok' => false, 'code' => 500, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
} finally {
    questionnaireResponseResumeReleaseLock($lockName);
}

if ($result['ok']) {
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Questionnaire Response');
    questionnaireResponseResumeJson(['status' => 'success', 'message' => 'Questionnaire response sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
questionnaireResponseResumeJson([
    'status'    => 'error',
    'message'   => $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
], $result['code'] ?? (!empty($result['missing']) ? 422 : 502));
