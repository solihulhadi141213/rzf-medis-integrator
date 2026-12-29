<?php
/**
 * ProsesEditQuestionnaireReference.php
 * Memperbarui kuesioner dan mencatat waktu (UTC) serta akun pengubah.
 * Kuesioner yang sudah dijawab: sumber, kode, dan URL tetap memakai nilai tersimpan (K3).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireReferenceHasAccess('Edit Questionnaire Reference')) {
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
    $existing = questionnaireReferenceGetRecord($id, true);
    if (!$existing) {
        $Conn->rollBack();
        questionnaireReferenceJson(['status' => 'error', 'message' => 'The questionnaire was not found.'], 404);
    }
    try {
        $data = questionnaireReferenceValidate($_POST, $existing, questionnaireReferenceResponseCount($id) > 0);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        questionnaireReferenceJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }
    // Sumber berubah dari Kemenkes ke Internal tanpa kode: buat kode internal baru
    if ($data['questionnaireCode'] === '') {
        $data['questionnaireCode'] = questionnaireReferenceGenerateCode();
    }
    $duplicate = questionnaireReferenceFindDuplicate($data, $id);
    if ($duplicate !== null) {
        $Conn->rollBack();
        questionnaireReferenceJson(['status' => 'error', 'message' => $duplicate], 409);
    }

    $stmt = $Conn->prepare(
        'UPDATE questionnaire SET
            questionnaireSource = :source, questionnaireCode = :code, questionnaireUrl = :url, questionnaireTitle = :title,
            questionnaireVersion = :version, description = :description, status = :status, UpdateAt = :updateAt, UpdateBy = :updateBy
         WHERE id_questionnaire = :id'
    );
    $stmt->execute([
        ':source'      => $data['questionnaireSource'],
        ':code'        => $data['questionnaireCode'],
        ':url'         => $data['questionnaireUrl'],
        ':title'       => $data['questionnaireTitle'],
        ':version'     => $data['questionnaireVersion'],
        ':description' => $data['description'],
        ':status'      => $data['status'],
        ':updateAt'    => gmdate('Y-m-d H:i:s'),
        ':updateBy'    => questionnaireReferenceAccountId(),
        ':id'          => $id,
    ]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Questionnaire Reference');
    questionnaireReferenceJson(['status' => 'success', 'message' => 'Kuesioner berhasil diperbarui.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[QuestionnaireReference update] ' . $exception->getMessage());
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The questionnaire could not be updated.'], 500);
}
