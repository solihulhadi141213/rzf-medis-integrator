<?php
/**
 * FormHapusClinicalImpressionReference.php
 * Fragmen konfirmasi hapus: preview detail referensi, peringatan pemakaian pada clinical impression (K5),
 * dan redaksi konfirmasi hapus permanen.
 */

require_once __DIR__ . '/Common.php';

$data = clinicalImpressionReferenceLoadForFragment('Hapus Clinical Impression Reference');
$id = (int) $data['id_clinical_impression_reference'];

try {
    $usage = clinicalImpressionReferenceUsageCount($id);
} catch (Throwable $exception) {
    error_log('[ClinicalImpressionReference delete form] ' . $exception->getMessage());
    http_response_code(500);
    echo '<div class="alert alert-danger mb-0"><small>Pemakaian referensi tidak dapat diperiksa.</small></div>';
    exit;
}
?>
<div class="clinical-impression-reference-delete-state" data-ready="1">
    <input type="hidden" name="id_clinical_impression_reference" value="<?= $id ?>">
    <?php clinicalImpressionReferenceRenderSummary($data); ?>
    <?php clinicalImpressionReferenceRenderMetadata($data); ?>
    <?php if ($usage > 0): ?>
        <div class="alert alert-warning mt-3 mb-0">
            <small>
                Referensi ini dipakai pada <b><?= $usage ?></b> data clinical impression. Data clinical impression tersebut tetap ada beserta salinan kategorinya,
                tetapi tautannya ke referensi ini akan dikosongkan.
            </small>
        </div>
    <?php endif; ?>
    <div class="alert alert-danger mt-3 mb-0">
        <small>Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</small>
    </div>
</div>
