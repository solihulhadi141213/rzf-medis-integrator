<?php
/**
 * FormHapusProcedureResume.php
 * Menampilkan preview tindakan dan konfirmasi hapus permanen (performer ikut terhapus).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = procedureResumeLoadForFragment('Delete Procedure');
try {
    $performerCount = count(procedureResumePerformers((int) $data['procedureId']));
} catch (Throwable $exception) {
    error_log('[Procedure Resume delete form] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Gagal memuat data performer tindakan ini.</div>');
}
$hasSatusehat = trim((string) ($data['satusehatCode'] ?? '')) !== '';
?>
<input type="hidden" name="procedureId" value="<?= (int) $data['procedureId'] ?>">
<?php procedureResumeRenderSummary($data); ?>
<?php if ($performerCount > 0): ?>
<div class="alert alert-warning mb-0 mt-3"><small><?= (int) $performerCount ?> data performer pada tindakan ini ikut terhapus.</small></div>
<?php endif; ?>
<?php if ($hasSatusehat): ?>
<div class="alert alert-warning mb-0 mt-3">
    <small>
        Tindakan ini sudah terkirim ke SATUSEHAT. Status resource Procedure
        <b><?= procedureResumeEscape($data['satusehatCode']) ?></b> akan diubah menjadi <code>entered-in-error</code> sebelum data lokal dihapus.
        Bila SATUSEHAT gagal diperbarui, penghapusan dibatalkan.
    </small>
</div>
<?php endif; ?>
<div class="alert alert-danger mb-0 mt-3">Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
<?php exit; ?>
