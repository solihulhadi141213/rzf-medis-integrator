<?php
/**
 * InfoReferensi.php
 * Ringkasan referensi tindakan terpilih (ditampilkan dalam alert-success di bawah Select2 referensi).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('Create Procedure') && !procedureResumeHasAccess('Update Procedure')) {
    exit('<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>');
}

// ---------- Ambil Data ----------
$id = procedureResumePostId('procedureReferenceId');
$reference = null;
if ($id > 0) {
    try {
        $stmt = $Conn->prepare(
            'SELECT procedureCategoryName, procedureCategoryCode, procedureCategoryDipsplay, procedureName, procedureCode, procedureDisplay,
                    bodySiteName, bodySiteCode, bodySiteDisplay, icd9Code, icd9Description, status
             FROM procedure_reference WHERE procedureReferenceId = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $reference = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $exception) {
        error_log('[Procedure Resume reference info] ' . $exception->getMessage());
    }
}
if (!$reference) {
    exit('<div class="alert alert-danger mb-0"><small>Referensi tindakan tidak ditemukan.</small></div>');
}
?>
<div class="alert alert-success mb-0 small">
    <?php if ((int) $reference['status'] !== 1): ?>
        <div class="text-danger mb-1"><b>Referensi ini sudah tidak aktif.</b></div>
    <?php endif; ?>
    <div><b>Kategori:</b> <?= procedureResumeEscape(($reference['procedureCategoryName'] ?: '-')) ?> (<?= procedureResumeCodeText($reference['procedureCategoryCode'], $reference['procedureCategoryDipsplay']) ?>)</div>
    <div><b>Tindakan:</b> <?= procedureResumeEscape(($reference['procedureName'] ?: '-')) ?> (<?= procedureResumeCodeText($reference['procedureCode'], $reference['procedureDisplay']) ?>)</div>
    <div><b>Lokasi Tubuh:</b> <?= procedureResumeEscape(($reference['bodySiteName'] ?: '-')) ?> (<?= procedureResumeCodeText($reference['bodySiteCode'], $reference['bodySiteDisplay']) ?>)</div>
    <div><b>ICD-9 CM:</b> <?= procedureResumeCodeText($reference['icd9Code'], $reference['icd9Description']) ?></div>
</div>
<?php exit; ?>
