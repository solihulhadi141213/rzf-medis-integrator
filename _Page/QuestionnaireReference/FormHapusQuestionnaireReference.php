<?php
/**
 * FormHapusQuestionnaireReference.php
 * Fragmen konfirmasi hapus kuesioner. Kuesioner yang sudah dijawab tidak dapat dihapus (FK RESTRICT);
 * pengguna disarankan mengubah statusnya menjadi retired.
 */

require_once __DIR__ . '/Common.php';

$data = questionnaireReferenceLoadForFragment('Hapus Questionnaire Reference');
$id = (int) $data['id_questionnaire'];

try {
    $usage = questionnaireReferenceResponseCount($id);
} catch (Throwable $exception) {
    error_log('[QuestionnaireReference delete form] ' . $exception->getMessage());
    http_response_code(500);
    echo '<div class="alert alert-danger mb-0"><small>Pemakaian kuesioner tidak dapat diperiksa.</small></div>';
    exit;
}
?>
<div class="qn-ref-delete-state" data-ready="<?= $usage > 0 ? '0' : '1' ?>">
    <input type="hidden" name="id_questionnaire" value="<?= $id ?>">
    <?php questionnaireReferenceRenderSummary($data); ?>
    <?php questionnaireReferenceRenderRows(['Jumlah Pertanyaan' => questionnaireReferenceEscape((string) (int) $data['itemCount'])]); ?>
    <?php questionnaireReferenceRenderMetadata($data); ?>
    <?php if ($usage > 0): ?>
        <div class="alert alert-danger mt-3 mb-0">
            <small>
                Kuesioner ini sudah dipakai pada <b><?= $usage ?></b> pengisian (questionnaire response), sehingga tidak dapat dihapus.
                Ubah statusnya menjadi <b>Tidak Dipakai (retired)</b> melalui form edit agar tidak dapat dipilih lagi.
            </small>
        </div>
    <?php else: ?>
        <div class="alert alert-warning mt-3 mb-0">
            <small>
                Seluruh pertanyaan (<?= (int) $data['itemCount'] ?>) dan pilihan jawabannya ikut terhapus.
                Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?
            </small>
        </div>
    <?php endif; ?>
</div>
