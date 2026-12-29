<?php
/**
 * ProsesEditQuestionnaireResponseResume.php
 * Memproses perubahan questionnaire response beserta jawabannya (pasien, kunjungan, dan kuesioner tetap),
 * mencatat waktu dan pengguna yang mengubah, dan (opsional, hanya kuesioner Kemenkes) mengirim ke SATUSEHAT:
 * PUT bila ID sudah ada, POST bila belum.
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
$sendSatusehat = questionnaireResponseResumeInput('send_satusehat') === '1';

// ---------- Kunci per kunjungan (kunjungan diambil dari data tersimpan) ----------
try {
    $encounterStmt = $Conn->prepare('SELECT encounterId FROM questionnaire_response WHERE id_questionnaire_response = :id LIMIT 1');
    $encounterStmt->execute([':id' => $recordId]);
    $encounterId = (int) $encounterStmt->fetchColumn();
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume update lookup] ' . $exception->getMessage());
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The questionnaire response could not be updated.'], 500);
}
if ($encounterId < 1) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The questionnaire response was not found.'], 404);
}
$lockName = 'questionnaire_response_resume_encounter_' . $encounterId;
if (!questionnaireResponseResumeAcquireLock($lockName)) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'Another questionnaire response for this visit is being saved. Try again shortly.'], 409);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    // Kunci baris agar validasi dan update berjalan konsisten
    $lock = $Conn->prepare('SELECT * FROM questionnaire_response WHERE id_questionnaire_response = :id FOR UPDATE');
    $lock->execute([':id' => $recordId]);
    $existing = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $Conn->rollBack();
        questionnaireResponseResumeReleaseLock($lockName);
        questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The questionnaire response was not found.'], 404);
    }

    try {
        [$data, $answers, $questionnaire] = questionnaireResponseResumeValidate($existing, $sendSatusehat);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        questionnaireResponseResumeReleaseLock($lockName);
        questionnaireResponseResumeJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }
    $sendSatusehat = $sendSatusehat && (string) $questionnaire['questionnaireSource'] === 'Kemenkes';

    // Saat dikirim ke SATUSEHAT, ID lama dipertahankan agar resource diperbarui (PUT); bila belum ada, POST
    if ($sendSatusehat) {
        $data['SatuSehatCode'] = trim((string) ($existing['SatuSehatCode'] ?? '')) !== '' ? $existing['SatuSehatCode'] : '';
    }

    $assignments = [];
    foreach (questionnaireResponseResumeWritableColumns() as $column) {
        $assignments[] = $column . ' = :' . $column;
    }
    $Conn->prepare(
        'UPDATE questionnaire_response SET ' . implode(', ', $assignments) . ', UpdateAt = :updateAt, UpdateBy = :updateBy
         WHERE id_questionnaire_response = :recordId'
    )->execute(questionnaireResponseResumeWritableParameters($data) + [
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':updateBy' => questionnaireResponseResumeAccountId(),
        ':recordId' => $recordId,
    ]);
    questionnaireResponseResumeSaveAnswers($recordId, $answers);
    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    questionnaireResponseResumeReleaseLock($lockName);
    error_log('[Questionnaire Response Resume update] ' . $exception->getMessage());
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The questionnaire response could not be updated.'], 500);
}
questionnaireResponseResumeReleaseLock($lockName);

// ---------- Kirim ke SATUSEHAT (opsional) ----------
// Perubahan lokal tetap tersimpan bila data belum lengkap atau pengiriman gagal.
LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Questionnaire Response');
if (!$sendSatusehat) {
    questionnaireResponseResumeJson(['status' => 'success', 'message' => 'Questionnaire response updated successfully.']);
}
try {
    $result = questionnaireResponseResumeSend($recordId);
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume update SATUSEHAT] ' . $exception->getMessage());
    $result = ['ok' => false, 'message' => 'Unable to send the data to SATUSEHAT right now.'];
}
if ($result['ok']) {
    questionnaireResponseResumeJson(['status' => 'success', 'message' => 'Questionnaire response updated and sent to SATUSEHAT (ID ' . $result['id'] . ').']);
}
questionnaireResponseResumeJson([
    'status'    => 'success',
    'warning'   => true,
    'message'   => 'Questionnaire response updated, but it was not sent to SATUSEHAT: ' . $result['message'],
    'missing'   => $result['missing'] ?? [],
    'http_code' => $result['http_code'] ?? null,
    'response'  => $result['response'] ?? '',
]);
