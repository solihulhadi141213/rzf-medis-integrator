<?php
/**
 * FormEditCarePlanReference.php
 * Fragmen form edit referensi rencana perawatan (field sama dengan form tambah, berisi nilai tersimpan).
 * Bila referensi sudah dipakai data care plan, tampil informasi bahwa data care plan menyimpan salinan
 * kategorinya sendiri sehingga tidak ikut berubah.
 */

require_once __DIR__ . '/FormFields.php';

$data = carePlanReferenceLoadForFragment('Update Care Plan Reference');
$id = (int) $data['CarePlanReferenceId'];

try {
    $usage = carePlanReferenceUsageCount($id);
} catch (Throwable $exception) {
    error_log('[CarePlanReference edit form] ' . $exception->getMessage());
    $usage = 0;
}
?>
<input type="hidden" name="CarePlanReferenceId" value="<?= $id ?>">
<?php if ($usage > 0): ?>
    <div class="alert alert-info mb-3">
        <small>
            Referensi ini sudah dipakai pada <b><?= $usage ?></b> data care plan.
            Data care plan menyimpan salinan kategori sendiri, sehingga perubahan di sini tidak mengubah data care plan yang sudah ada.
        </small>
    </div>
<?php endif; ?>
<?php carePlanReferenceRenderFormFields('edit', $data); ?>
