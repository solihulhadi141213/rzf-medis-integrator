<?php
/**
 * ListPertanyaanQuestionnaireReference.php
 * Isi modal Kelola Pertanyaan: ringkasan kuesioner dan pohon pertanyaan bertingkat dengan opsi
 * Tambah Sub-pertanyaan / Edit / Hapus. Memakai izin Edit Questionnaire Reference (K2).
 */

require_once __DIR__ . '/Common.php';

$data = questionnaireReferenceLoadForFragment('Edit Questionnaire Reference');
$id = (int) $data['id_questionnaire'];

try {
    $items = questionnaireReferenceItems($id);
    $optionsByItem = questionnaireReferenceOptionsByItem($id);
    $usage = questionnaireReferenceResponseCount($id);
} catch (Throwable $exception) {
    error_log('[QuestionnaireReference item list] ' . $exception->getMessage());
    http_response_code(500);
    echo '<div class="alert alert-danger mb-0"><small>Daftar pertanyaan tidak dapat dimuat.</small></div>';
    exit;
}
?>
<div class="qn-ref-item-list" data-questionnaire-id="<?= $id ?>">
    <div class="alert alert-success mb-3">
        <div class="small">
            <b><?= questionnaireReferenceEscape($data['questionnaireTitle']) ?></b>
            (<?= questionnaireReferenceEscape($data['questionnaireCode']) ?>) <?= questionnaireReferenceSourceBadge($data['questionnaireSource']) ?>
        </div>
        <div class="small mt-1">
            <?= count($items) ?> pertanyaan; dipakai pada <?= $usage ?> pengisian.
            <?php if ($usage > 0): ?>
                Pertanyaan yang sudah dijawab tidak dapat dihapus, serta linkId dan tipenya tidak dapat diubah.
            <?php endif; ?>
        </div>
    </div>
    <button type="button" class="btn btn-md btn-primary w-100 mb-3 qn-ref-item-add" data-parent-id="">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Pertanyaan
    </button>
    <?php if ($items): ?>
        <?php questionnaireReferenceRenderTree(questionnaireReferenceItemTree($items), $optionsByItem, true); ?>
    <?php else: ?>
        <div class="alert alert-secondary mb-0"><small>Belum ada pertanyaan. Mulai dengan menambahkan pertanyaan tingkat atas, misalnya sebuah Grup.</small></div>
    <?php endif; ?>
</div>
