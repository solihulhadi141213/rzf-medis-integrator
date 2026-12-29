<?php
/**
 * DetailQuestionnaireResponseResume.php
 * Isi modal detail questionnaire response: pasien, kunjungan, tenaga kesehatan, kuesioner, pengisian, jawaban, dan metadata.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = questionnaireResponseResumeLoadForFragment('Detail Questionnaire Response');

questionnaireResponseResumeRenderPatient($data);
questionnaireResponseResumeRenderEncounter($data);
questionnaireResponseResumeRenderPersonel($data);
questionnaireResponseResumeRenderResponse($data);

// ---------- Jawaban ----------
questionnaireResponseResumeRenderSection('Jawaban');
try {
    $questionnaireId = (int) $data['id_questionnaire'];
    $items = questionnaireResponseResumeItems($questionnaireId);
    if (!$items) {
        echo '<div class="small text-muted mb-3">Kuesioner tidak memiliki pertanyaan.</div>';
    } else {
        echo '<div class="mb-3">';
        questionnaireResponseResumeRenderAnswerTree(
            questionnaireResponseResumeItemTree($items),
            questionnaireResponseResumeAnswers((int) $data['id_questionnaire_response']),
            questionnaireResponseResumeOptions($questionnaireId)
        );
        echo '</div>';
    }
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume detail] ' . $exception->getMessage());
    echo '<div class="alert alert-danger"><small>Jawaban gagal dimuat.</small></div>';
}

questionnaireResponseResumeRenderMetadata($data);
exit;
