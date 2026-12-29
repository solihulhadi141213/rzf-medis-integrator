<?php
/**
 * DetailQuestionnaireReference.php
 * Fragmen detail kuesioner: informasi kuesioner, pemakaian, pohon pertanyaan (read-only), dan metadata.
 */

require_once __DIR__ . '/Common.php';

$data = questionnaireReferenceLoadForFragment('Detail Questionnaire Reference');
$id = (int) $data['id_questionnaire'];

try {
    $usage = questionnaireReferenceResponseCount($id);
    $items = questionnaireReferenceItems($id);
    $optionsByItem = questionnaireReferenceOptionsByItem($id);
} catch (Throwable $exception) {
    error_log('[QuestionnaireReference detail] ' . $exception->getMessage());
    http_response_code(500);
    echo '<div class="alert alert-danger mb-0"><small>Detail kuesioner tidak dapat dimuat.</small></div>';
    exit;
}

questionnaireReferenceRenderSummary($data);
questionnaireReferenceRenderRows([
    'Jumlah Pertanyaan' => questionnaireReferenceEscape((string) count($items)),
    'Pemakaian'         => questionnaireReferenceEscape($usage . ' pengisian (questionnaire response)'),
]);
questionnaireReferenceRenderSection('Daftar Pertanyaan');
if ($items) {
    questionnaireReferenceRenderTree(questionnaireReferenceItemTree($items), $optionsByItem, false);
} else {
    echo '<div class="alert alert-secondary mb-0"><small>Kuesioner ini belum memiliki pertanyaan.</small></div>';
}
questionnaireReferenceRenderMetadata($data);
