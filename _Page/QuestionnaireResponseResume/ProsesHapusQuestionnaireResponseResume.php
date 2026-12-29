<?php
/**
 * ProsesHapusQuestionnaireResponseResume.php
 * Menghapus permanen questionnaire response. Bila sudah terkirim ke SATUSEHAT, status resource QuestionnaireResponse lebih dulu
 * diubah menjadi entered-in-error; bila gagal, penghapusan dibatalkan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireResponseResumeHasAccess('Hapus Questionnaire Response')) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
questionnaireResponseResumeRequireCsrf();

// ---------- Ambil Input ----------
$recordId = questionnaireResponseResumePostId('id_questionnaire_response');
if ($recordId < 1) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The questionnaire response ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    $lock = $Conn->prepare('SELECT SatuSehatCode FROM questionnaire_response WHERE id_questionnaire_response = :id FOR UPDATE');
    $lock->execute([':id' => $recordId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The questionnaire response was not found.'], 404);
    }

    // ---------- Ubah status resource SATUSEHAT menjadi entered-in-error (bila sudah terkirim) ----------
    $satusehatId = trim((string) ($existing['SatuSehatCode'] ?? ''));
    if ($satusehatId !== '') {
        $fail = static function (string $message, ?int $httpCode = null, string $response = '') use ($Conn): void {
            if ($Conn->inTransaction()) {
                $Conn->rollBack();
            }
            questionnaireResponseResumeJson([
                'status'    => 'error',
                'message'   => 'The deletion was cancelled. ' . $message,
                'http_code' => $httpCode,
                'response'  => $response,
            ], 502);
        };
        try {
            $context = questionnaireResponseResumeSatusehatContext();
            $path = '/' . rawurlencode($satusehatId);
            [$httpCode, $resource, $raw] = questionnaireResponseResumeSatusehatRequest($context, 'GET', $path);
            if ($httpCode !== 200 || ($resource['resourceType'] ?? '') !== 'QuestionnaireResponse') {
                $fail('The QuestionnaireResponse resource could not be read: ' . questionnaireResponseResumeErrorMessage($httpCode, $resource), $httpCode, questionnaireResponseResumeRawResponse($resource, $raw));
            }
            $resource['status'] = 'entered-in-error';
            [$httpCode, $body, $raw] = questionnaireResponseResumeSatusehatRequest($context, 'PUT', $path, $resource);
            if (($httpCode !== 200 && $httpCode !== 201) || ($body['status'] ?? '') !== 'entered-in-error') {
                $fail('The QuestionnaireResponse status could not be updated: ' . questionnaireResponseResumeErrorMessage($httpCode, $body), $httpCode, questionnaireResponseResumeRawResponse($body, $raw));
            }
        } catch (UnexpectedValueException $exception) {
            $fail($exception->getMessage());
        }
    }

    // ---------- Hapus data lokal ----------
    $Conn->prepare('DELETE FROM questionnaire_response WHERE id_questionnaire_response = :id')->execute([':id' => $recordId]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Hapus Questionnaire Response');
    questionnaireResponseResumeJson([
        'status'  => 'success',
        'message' => $satusehatId !== ''
            ? 'Questionnaire response deleted permanently. The SATUSEHAT QuestionnaireResponse status is now entered-in-error.'
            : 'Questionnaire response deleted permanently.',
    ]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Questionnaire Response Resume delete] ' . $exception->getMessage());
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The questionnaire response could not be deleted.'], 500);
}
