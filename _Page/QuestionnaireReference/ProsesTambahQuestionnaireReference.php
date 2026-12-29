<?php
/**
 * ProsesTambahQuestionnaireReference.php
 * Validasi (mandatory, format, duplikat kode dan URL), lalu simpan kuesioner baru.
 * Kuesioner Internal mendapat kode otomatis QI-XXXXXXXX (K4). Pertanyaan ditambahkan melalui Kelola Pertanyaan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireReferenceHasAccess('Tambah Questionnaire Reference')) {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
questionnaireReferenceRequireCsrf();

// ---------- Validasi ----------
try {
    $data = questionnaireReferenceValidate($_POST);
} catch (InvalidArgumentException $exception) {
    questionnaireReferenceJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Proses ----------
try {
    $duplicate = questionnaireReferenceFindDuplicate($data);
    if ($duplicate !== null) {
        questionnaireReferenceJson(['status' => 'error', 'message' => $duplicate], 409);
    }
    [$id, $code] = questionnaireReferenceInsert($data, questionnaireReferenceAccountId());
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Tambah Questionnaire Reference');
    questionnaireReferenceJson([
        'status'  => 'success',
        'message' => 'Kuesioner ' . $code . ' berhasil ditambahkan. Lanjutkan dengan menambahkan pertanyaan.',
        'id'      => $id,
    ]);
} catch (Throwable $exception) {
    error_log('[QuestionnaireReference create] ' . $exception->getMessage());
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The questionnaire could not be saved.'], 500);
}
