<?php
/**
 * FormEditQuestionnaireResponseResume.php
 * Menampilkan form edit questionnaire response beserta jawaban tersimpan (pasien, kunjungan, dan kuesioner readonly).
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses dan Data ----------
$data = questionnaireResponseResumeLoadForFragment('Edit Questionnaire Response');
try {
    $answersByItem = questionnaireResponseResumeAnswers((int) $data['id_questionnaire_response']);
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume edit form] ' . $exception->getMessage());
    echo '<div class="alert alert-danger mb-0"><small>Jawaban tersimpan gagal dimuat.</small></div>';
    exit;
}
?>
<input type="hidden" name="id_questionnaire_response" value="<?= (int) $data['id_questionnaire_response'] ?>">
<?php questionnaireResponseResumeRenderFormFields('edit', $data, $answersByItem); ?>
<?php exit; ?>
