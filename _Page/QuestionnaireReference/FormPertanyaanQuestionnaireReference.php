<?php
/**
 * FormPertanyaanQuestionnaireReference.php
 * Form tambah/edit/hapus satu pertanyaan di dalam modal Kelola Pertanyaan (izin Edit, K2).
 * - action=create : parent_item_id kosong (tingkat atas) atau ID grup induk
 * - action=update : item_id pertanyaan
 * - action=delete : item_id pertanyaan (konfirmasi; sub-pertanyaan ikut terhapus)
 * Pilihan jawaban (tipe Pilihan / Pilihan + Isian Bebas) dikelola sebagai baris dinamis.
 */

require_once __DIR__ . '/Common.php';

$data = questionnaireReferenceLoadForFragment('Edit Questionnaire Reference');
$questionnaireId = (int) $data['id_questionnaire'];
$action = questionnaireReferenceInput('action');
if (!in_array($action, ['create', 'update', 'delete'], true)) {
    http_response_code(422);
    exit('<div class="alert alert-danger mb-0"><small>Aksi tidak valid.</small></div>');
}

// ---------- Ambil item, induk, dan pilihan ----------
try {
    $item = null;
    $parent = null;
    $options = [];
    $childCount = 0;
    $descendantAnswers = 0;
    if ($action === 'create') {
        $parentId = questionnaireReferencePostId('parent_item_id');
        if ($parentId > 0) {
            $parent = questionnaireReferenceGetItem($questionnaireId, $parentId);
            if (!$parent || (string) $parent['itemType'] !== 'group') {
                http_response_code(422);
                exit('<div class="alert alert-danger mb-0"><small>Sub-pertanyaan hanya dapat ditambahkan di bawah Grup.</small></div>');
            }
        }
    } else {
        $item = questionnaireReferenceGetItem($questionnaireId, questionnaireReferencePostId('item_id'));
        if (!$item) {
            http_response_code(404);
            exit('<div class="alert alert-danger mb-0"><small>Pertanyaan tidak ditemukan.</small></div>');
        }
        if (!empty($item['parent_item_id'])) {
            $parent = questionnaireReferenceGetItem($questionnaireId, (int) $item['parent_item_id']);
        }
        $options = questionnaireReferenceItemOptions((int) $item['id_questionnaire_item']);
        $tree = questionnaireReferenceItemTree(questionnaireReferenceItems($questionnaireId));
        $descendants = questionnaireReferenceDescendantIds($tree, (int) $item['id_questionnaire_item']);
        $childCount = count($descendants);
        if ($descendants) {
            $countStmt = $Conn->prepare('SELECT COUNT(*) FROM questionnaire_response_answer WHERE id_questionnaire_item IN (' . implode(',', array_map('intval', $descendants)) . ')');
            $countStmt->execute();
            $descendantAnswers = (int) $countStmt->fetchColumn();
        }
    }
} catch (Throwable $exception) {
    error_log('[QuestionnaireReference item form] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger mb-0"><small>Form pertanyaan tidak dapat dimuat.</small></div>');
}

$answered = $item && (int) $item['answerCount'] > 0;
$value = static fn(string $key): string => questionnaireReferenceEscape($item[$key] ?? '');
$type = (string) ($item['itemType'] ?? 'string');
$titles = ['create' => 'Tambah Pertanyaan', 'update' => 'Edit Pertanyaan', 'delete' => 'Hapus Pertanyaan'];
?>
<div class="qn-ref-item-form" data-action="<?= questionnaireReferenceEscape($action) ?>">
    <input type="hidden" name="id_questionnaire" value="<?= $questionnaireId ?>">
    <input type="hidden" name="action" value="<?= questionnaireReferenceEscape($action) ?>">
    <?php if ($item): ?>
        <input type="hidden" name="item_id" value="<?= (int) $item['id_questionnaire_item'] ?>">
    <?php else: ?>
        <input type="hidden" name="parent_item_id" value="<?= $parent ? (int) $parent['id_questionnaire_item'] : '' ?>">
    <?php endif; ?>

    <h6 class="fw-semibold mb-2"><?= questionnaireReferenceEscape($titles[$action]) ?></h6>
    <div class="small text-muted mb-3">
        Kuesioner: <b><?= questionnaireReferenceEscape($data['questionnaireTitle']) ?></b>.
        Induk: <?= $parent ? '<code>' . questionnaireReferenceEscape($parent['linkId']) . '</code> ' . questionnaireReferenceEscape($parent['itemText']) : 'tingkat atas' ?>.
    </div>

<?php if ($action === 'delete'): ?>
    <div class="qn-ref-item-state" data-ready="<?= ($answered || $descendantAnswers > 0) ? '0' : '1' ?>"></div>
    <?php
    questionnaireReferenceRenderRows([
        'LinkId'          => '<code>' . $value('linkId') . '</code>',
        'Pertanyaan'      => nl2br($value('itemText')),
        'Tipe'            => questionnaireReferenceEscape(questionnaireReferenceItemTypeLabel($type)),
        'Sub-pertanyaan'  => questionnaireReferenceEscape((string) $childCount),
    ]);
    ?>
    <?php if ($answered || $descendantAnswers > 0): ?>
        <div class="alert alert-danger mb-0">
            <small>
                Pertanyaan ini<?= $childCount > 0 ? ' atau sub-pertanyaannya' : '' ?> sudah dijawab
                (<?= (int) $item['answerCount'] + $descendantAnswers ?> jawaban), sehingga tidak dapat dihapus.
            </small>
        </div>
    <?php else: ?>
        <div class="alert alert-warning mb-0">
            <small>
                <?= $childCount > 0 ? '<b>' . $childCount . '</b> sub-pertanyaan ikut terhapus. ' : '' ?>
                Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus pertanyaan ini?
            </small>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="qn-ref-item-state" data-ready="1"></div>
    <?php if ($answered): ?>
        <div class="alert alert-info mb-3">
            <small>Pertanyaan ini sudah memiliki <b><?= (int) $item['answerCount'] ?></b> jawaban, sehingga <b>linkId</b> dan <b>tipe</b> tidak dapat diubah, dan pilihan yang sudah dipakai tidak dapat dihapus.</small>
        </div>
    <?php endif; ?>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="qn_ref_linkId">LinkId <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="qn_ref_linkId" name="linkId" maxlength="100" pattern="[A-Za-z0-9.\-_]+" required value="<?= $value('linkId') ?>"<?= $answered ? ' readonly' : '' ?> placeholder="Contoh: 1.1">
        </div>
        <div class="col-md-8">
            <label class="form-label" for="qn_ref_itemType">Tipe <span class="text-danger">*</span></label>
            <select class="form-select qn-ref-item-type" id="qn_ref_itemType" name="itemType" required<?= ($answered || $childCount > 0) ? ' disabled' : '' ?>>
                <?php foreach (questionnaireReferenceItemTypes() as $option => $label): ?>
                    <option value="<?= questionnaireReferenceEscape($option) ?>"<?= $option === $type ? ' selected' : '' ?>><?= questionnaireReferenceEscape($label . ' (' . $option . ')') ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($answered || $childCount > 0): ?>
                <input type="hidden" name="itemType" value="<?= questionnaireReferenceEscape($type) ?>">
                <small class="text-muted"><?= $childCount > 0 ? 'Pertanyaan yang memiliki sub-pertanyaan tetap bertipe Grup.' : 'Tipe tidak dapat diubah.' ?></small>
            <?php endif; ?>
        </div>
        <div class="col-12">
            <label class="form-label" for="qn_ref_itemText">Teks Pertanyaan <span class="text-danger">*</span></label>
            <textarea class="form-control" id="qn_ref_itemText" name="itemText" rows="2" maxlength="1000" required placeholder="Teks pertanyaan atau nama grup"><?= $value('itemText') ?></textarea>
            <small class="text-muted">Untuk kuesioner Kemenkes, linkId dan teks harus sama persis dengan panduan Kemenkes.</small>
        </div>
        <div class="col-md-6 qn-ref-when-answer">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" value="1" id="qn_ref_isRequired" name="isRequired"<?= (int) ($item['isRequired'] ?? 0) === 1 ? ' checked' : '' ?>>
                <label class="form-check-label" for="qn_ref_isRequired">Wajib dijawab</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" value="1" id="qn_ref_isRepeats" name="isRepeats"<?= (int) ($item['isRepeats'] ?? 0) === 1 ? ' checked' : '' ?>>
                <label class="form-check-label" for="qn_ref_isRepeats">Boleh lebih dari satu jawaban</label>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="qn_ref_sortOrder">Urutan</label>
            <input type="number" class="form-control" id="qn_ref_sortOrder" name="sortOrder" min="0" max="100000" step="1" value="<?= $value('sortOrder') ?>" placeholder="Otomatis (paling akhir)">
        </div>
        <div class="col-md-6 qn-ref-when-type" data-types="string text">
            <label class="form-label" for="qn_ref_maxLength">Panjang Maksimal</label>
            <input type="number" class="form-control" id="qn_ref_maxLength" name="maxLength" min="1" max="65535" step="1" value="<?= $value('maxLength') ?>" placeholder="Tanpa batas">
        </div>
        <div class="col-md-6 qn-ref-when-type" data-types="reference">
            <label class="form-label" for="qn_ref_referenceResource">Resource Tujuan <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="qn_ref_referenceResource" name="referenceResource" maxlength="50" pattern="[A-Z][A-Za-z]+" value="<?= $value('referenceResource') ?>" placeholder="Contoh: Observation">
            <small class="text-muted">Jawaban ditulis sebagai <code>Resource/ID</code> SATUSEHAT.</small>
        </div>
        <div class="col-md-4 qn-ref-when-type" data-types="quantity">
            <label class="form-label" for="qn_ref_quantityUnit">Satuan</label>
            <input type="text" class="form-control" id="qn_ref_quantityUnit" name="quantityUnit" maxlength="100" value="<?= $value('quantityUnit') ?>" placeholder="Contoh: cm">
        </div>
        <div class="col-md-4 qn-ref-when-type" data-types="quantity">
            <label class="form-label" for="qn_ref_quantityUnitCode">Kode Satuan</label>
            <input type="text" class="form-control" id="qn_ref_quantityUnitCode" name="quantityUnitCode" maxlength="50" value="<?= $value('quantityUnitCode') ?>" placeholder="Contoh: cm">
        </div>
        <div class="col-md-4 qn-ref-when-type" data-types="quantity">
            <label class="form-label" for="qn_ref_quantityUnitSystem">System Satuan</label>
            <input type="url" class="form-control" id="qn_ref_quantityUnitSystem" name="quantityUnitSystem" maxlength="255" value="<?= $value('quantityUnitSystem') ?>" placeholder="<?= questionnaireReferenceEscape(questionnaireReferenceUcumSystem()) ?>">
        </div>
        <div class="col-12 qn-ref-when-type" data-types="choice open-choice">
            <label class="form-label mb-1">Pilihan Jawaban <span class="text-danger">*</span></label>
            <div class="small text-muted mb-2">Kode dan display dikirim ke SATUSEHAT sebagai <code>valueCoding</code>; label (opsional) hanya ditampilkan pada form. Kolom urutan menentukan posisi pilihan.</div>
            <div class="qn-ref-options">
                <?php foreach ($options as $index => $option): ?>
                    <?php $used = (int) $option['usageCount'] > 0; ?>
                    <div class="row g-2 mb-2 qn-ref-option-row">
                        <input type="hidden" name="options[<?= $index ?>][id]" value="<?= (int) $option['id_questionnaire_item_option'] ?>">
                        <div class="col-md-3"><input type="url" class="form-control form-control-sm" name="options[<?= $index ?>][system]" maxlength="255" value="<?= questionnaireReferenceEscape($option['optionSystem']) ?>" placeholder="System (opsional)" aria-label="System"<?= $used ? ' readonly' : '' ?>></div>
                        <div class="col-md-2"><input type="text" class="form-control form-control-sm" name="options[<?= $index ?>][code]" maxlength="100" value="<?= questionnaireReferenceEscape($option['optionCode']) ?>" placeholder="Kode" aria-label="Kode"<?= $used ? ' readonly' : '' ?>></div>
                        <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="options[<?= $index ?>][display]" maxlength="255" value="<?= questionnaireReferenceEscape($option['optionDisplay']) ?>" placeholder="Display" aria-label="Display"></div>
                        <div class="col-md-2"><input type="text" class="form-control form-control-sm" name="options[<?= $index ?>][label]" maxlength="255" value="<?= questionnaireReferenceEscape($option['optionLabel']) ?>" placeholder="Label" aria-label="Label"></div>
                        <div class="col-md-1"><input type="number" class="form-control form-control-sm" name="options[<?= $index ?>][sortOrder]" min="0" max="100000" value="<?= (int) $option['sortOrder'] ?>" aria-label="Urutan"></div>
                        <div class="col-md-1 d-grid">
                            <?php if ($used): ?>
                                <span class="badge text-bg-light border align-self-center" title="Dipakai <?= (int) $option['usageCount'] ?> jawaban">Dipakai</span>
                            <?php else: ?>
                                <button type="button" class="btn btn-sm btn-outline-danger qn-ref-option-remove" aria-label="Hapus pilihan"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-md btn-outline-primary w-100 qn-ref-option-add" data-next-index="<?= count($options) ?>">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Pilihan
            </button>
        </div>
    </div>
<?php endif; ?>
    <div class="qn-ref-item-notice mt-3"></div>
    <div class="d-flex justify-content-end gap-2 mt-3">
        <button type="button" class="btn btn-md btn-batal qn-ref-item-back"><i class="bi bi-arrow-left"></i> Kembali</button>
        <?php if ($action === 'delete'): ?>
            <button type="button" class="btn btn-md btn-simpan btn-danger qn-ref-item-submit"<?= ($answered || $descendantAnswers > 0) ? ' disabled' : '' ?>><i class="bi bi-trash3"></i> Hapus</button>
        <?php else: ?>
            <button type="button" class="btn btn-md btn-simpan qn-ref-item-submit"><i class="bi bi-floppy"></i> Simpan</button>
        <?php endif; ?>
    </div>
</div>
