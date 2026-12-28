<?php
/**
 * FormEditClinicalImpressionReference.php
 * Fragmen form edit referensi evaluasi klinis (field sama dengan form tambah, berisi nilai tersimpan).
 * Bila referensi sudah dipakai data clinical impression, tampil informasi bahwa data clinical impression menyimpan salinan
 * kategorinya sendiri sehingga tidak ikut berubah.
 */

require_once __DIR__ . '/FormFields.php';

$data = clinicalImpressionReferenceLoadForFragment('Edit Clinical Impression Reference');
$id = (int) $data['id_clinical_impression_reference'];

try {
    $usage = clinicalImpressionReferenceUsageCount($id);
} catch (Throwable $exception) {
    error_log('[ClinicalImpressionReference edit form] ' . $exception->getMessage());
    $usage = 0;
}
?>
<input type="hidden" name="id_clinical_impression_reference" value="<?= $id ?>">
<?php if ($usage > 0): ?>
    <div class="alert alert-info mb-3">
        <small>
            Referensi ini sudah dipakai pada <b><?= $usage ?></b> data clinical impression.
            Data clinical impression menyimpan salinan kategori sendiri, sehingga perubahan di sini tidak mengubah data clinical impression yang sudah ada.
        </small>
    </div>
<?php endif; ?>
<?php clinicalImpressionReferenceRenderFormFields('edit', $data); ?>
