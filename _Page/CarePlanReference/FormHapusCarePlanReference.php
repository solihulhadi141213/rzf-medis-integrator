<?php
/**
 * FormHapusCarePlanReference.php
 * Fragmen konfirmasi hapus: preview detail referensi, peringatan pemakaian pada care plan (K2),
 * dan redaksi konfirmasi hapus permanen.
 */

require_once __DIR__ . '/Common.php';

$data = carePlanReferenceLoadForFragment('Delete Care Plan Reference');
$id = (int) $data['CarePlanReferenceId'];

try {
    $usage = carePlanReferenceUsageCount($id);
} catch (Throwable $exception) {
    error_log('[CarePlanReference delete form] ' . $exception->getMessage());
    http_response_code(500);
    echo '<div class="alert alert-danger mb-0"><small>Pemakaian referensi tidak dapat diperiksa.</small></div>';
    exit;
}
?>
<div class="care-plan-reference-delete-state" data-ready="1">
    <input type="hidden" name="CarePlanReferenceId" value="<?= $id ?>">
    <?php carePlanReferenceRenderSummary($data); ?>
    <?php carePlanReferenceRenderMetadata($data); ?>
    <?php if ($usage > 0): ?>
        <div class="alert alert-warning mt-3 mb-0">
            <small>
                Referensi ini dipakai pada <b><?= $usage ?></b> data care plan. Data care plan tersebut tetap ada beserta salinan kategorinya,
                tetapi tautannya ke referensi ini akan dikosongkan.
            </small>
        </div>
    <?php endif; ?>
    <div class="alert alert-danger mt-3 mb-0">
        <small>Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</small>
    </div>
</div>
