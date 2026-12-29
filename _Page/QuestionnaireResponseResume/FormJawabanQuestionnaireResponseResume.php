<?php
/**
 * FormJawabanQuestionnaireResponseResume.php
 * Menampilkan isian jawaban sesuai pohon pertanyaan kuesioner yang dipilih pada form tambah.
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!questionnaireResponseResumeHasAccess('Tambah Questionnaire Response')) {
    http_response_code(403);
    echo '<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>';
    exit;
}

// ---------- Ambil Kuesioner ----------
$questionnaireId = questionnaireResponseResumePostId('id_questionnaire');
try {
    $questionnaire = $questionnaireId > 0 ? questionnaireResponseResumeQuestionnaire($questionnaireId) : null;
    if (!$questionnaire || $questionnaire['status'] !== 'active') {
        echo '<div class="alert alert-danger mb-0"><small>Kuesioner tidak ditemukan atau tidak aktif.</small></div>';
        exit;
    }
    questionnaireResponseResumeRenderAnswerSection($questionnaire);
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume answer form] ' . $exception->getMessage());
    echo '<div class="alert alert-danger mb-0"><small>Pertanyaan kuesioner gagal dimuat.</small></div>';
}
exit;
