<?php
/**
 * FormEditQuestionnaireReference.php
 * Fragmen form edit kuesioner (field sama dengan form tambah, berisi nilai tersimpan).
 * Kuesioner yang sudah dijawab: sumber, kode, dan URL tidak dapat diubah (K3).
 */

require_once __DIR__ . '/FormFields.php';

$data = questionnaireReferenceLoadForFragment('Edit Questionnaire Reference');
$id = (int) $data['id_questionnaire'];

try {
    $usage = questionnaireReferenceResponseCount($id);
} catch (Throwable $exception) {
    error_log('[QuestionnaireReference edit form] ' . $exception->getMessage());
    http_response_code(500);
    echo '<div class="alert alert-danger mb-0"><small>Pemakaian kuesioner tidak dapat diperiksa.</small></div>';
    exit;
}
?>
<input type="hidden" name="id_questionnaire" value="<?= $id ?>">
<?php questionnaireReferenceRenderFormFields('edit', $data, $usage > 0); ?>
