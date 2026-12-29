<?php
/**
 * ProsesHapusQuestionnaireReference.php
 * Hapus permanen kuesioner beserta pertanyaan dan pilihan jawabannya (FK ON DELETE CASCADE).
 * Ditolak bila kuesioner sudah dipakai questionnaire_response (FK ON DELETE RESTRICT).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireReferenceHasAccess('Hapus Questionnaire Reference')) {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
questionnaireReferenceRequireCsrf();

// ---------- Ambil Input ----------
$id = questionnaireReferencePostId('id_questionnaire');
if ($id < 1) {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The questionnaire ID is invalid.'], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    if (!questionnaireReferenceGetRecord($id, true)) {
        $Conn->rollBack();
        questionnaireReferenceJson(['status' => 'error', 'message' => 'The questionnaire was not found.'], 404);
    }
    $usage = questionnaireReferenceResponseCount($id);
    if ($usage > 0) {
        $Conn->rollBack();
        questionnaireReferenceJson(['status' => 'error', 'message' => 'The questionnaire is used by ' . $usage . ' questionnaire response(s) and cannot be deleted. Set its status to retired instead.'], 409);
    }
    $Conn->prepare('DELETE FROM questionnaire WHERE id_questionnaire = :id')->execute([':id' => $id]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Hapus Questionnaire Reference');
    questionnaireReferenceJson(['status' => 'success', 'message' => 'Kuesioner berhasil dihapus.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[QuestionnaireReference delete] ' . $exception->getMessage());
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The questionnaire could not be deleted.'], 500);
}
