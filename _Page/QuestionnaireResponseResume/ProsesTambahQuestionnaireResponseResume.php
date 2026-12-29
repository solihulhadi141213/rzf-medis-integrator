<?php
/**
 * ProsesTambahQuestionnaireResponseResume.php
 * Memproses penambahan questionnaire response beserta jawabannya (validasi wajib, format, tipe jawaban, duplikat),
 * membuat QuestionnaireResponseCode (UUID) otomatis, lalu (opsional, hanya kuesioner Kemenkes) mengirimnya ke
 * resource QuestionnaireResponse SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireResponseResumeHasAccess('Tambah Questionnaire Response')) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
questionnaireResponseResumeRequireCsrf();

$sendSatusehat = questionnaireResponseResumeInput('send_satusehat') === '1';
$encounterId = questionnaireResponseResumePostId('encounterId');
if ($encounterId < 1) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'Visit is required.'], 422);
}

// ---------- Kunci per kunjungan selama validasi duplikat dan penyimpanan ----------
$lockName = 'questionnaire_response_resume_encounter_' . $encounterId;
if (!questionnaireResponseResumeAcquireLock($lockName)) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'Another questionnaire response for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database (pengisian + jawaban dalam satu transaksi) ----------
$recordId = 0;
try {
    $Conn->beginTransaction();
    try {
        [$data, $answers, $questionnaire] = questionnaireResponseResumeValidate(null, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        questionnaireResponseResumeReleaseLock($lockName);
        questionnaireResponseResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }
    // Kuesioner Internal hanya disimpan lokal
    $sendSatusehat = $sendSatusehat && (string) $questionnaire['questionnaireSource'] === 'Kemenkes';

    $columns = questionnaireResponseResumeWritableColumns();
    $now = gmdate('Y-m-d H:i:s');
    $Conn->prepare(
        'INSERT INTO questionnaire_response (QuestionnaireResponseCode, ' . implode(', ', $columns) . ', CreateAt, UpdateAt, CreateBy, UpdateBy)
         VALUES (:QuestionnaireResponseCode, :' . implode(', :', $columns) . ', :createAt, :updateAt, :createBy, :updateBy)'
    )->execute(questionnaireResponseResumeWritableParameters($data) + [
        ':QuestionnaireResponseCode' => questionnaireResponseResumeGenerateCode(),
        ':createAt'                  => $now,
        ':updateAt'                  => $now,
        ':createBy'                  => questionnaireResponseResumeAccountId(),
        ':updateBy'                  => questionnaireResponseResumeAccountId(),
    ]);
    $recordId = (int) $Conn->lastInsertId();
    questionnaireResponseResumeSaveAnswers($recordId, $answers);
    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    questionnaireResponseResumeReleaseLock($lockName);
    error_log('[Questionnaire Response Resume create] ' . $exception->getMessage());
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The questionnaire response could not be saved.'], 500);
}
questionnaireResponseResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Data lokal tetap tersimpan bila data belum lengkap atau pengiriman gagal; pengguna dapat mengirim ulang
// melalui badge Kirim atau form edit.
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Questionnaire Response');
if (!$sendSatusehat) {
    questionnaireResponseResumeJson(['status' => 'success', 'message' => 'Questionnaire response saved successfully.']);
}
try {
    $result = questionnaireResponseResumeSend($recordId);
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume create SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    questionnaireResponseResumeJson(['status' => 'success', 'message' => 'Questionnaire response saved and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
questionnaireResponseResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Questionnaire response saved, but it was not sent to SATUSEHAT: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
