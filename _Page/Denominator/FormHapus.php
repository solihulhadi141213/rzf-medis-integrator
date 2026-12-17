<?php
/**
 * FormHapus.php
 * Menampilkan detail informasi dan konfirmasi hapus referensi denominator.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!denominatorHasAccess('Delete Medication Denominator')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['medicationDenominatorId'] ?? '', FILTER_VALIDATE_INT);
$data = ($id && $id > 0) ? denominatorGetRecord((int) $id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data referensi denominator tidak ditemukan.</div>';
    exit;
}
?>
<input type="hidden" name="medicationDenominatorId" value="<?= (int) $data['medicationDenominatorId'] ?>">

<!-- Detail Data yang Akan Dihapus -->
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Nama Denominator</div>
    <div class="col-sm-8"><?= nl2br(denominatorEscape($data['medicationDenominatorName'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Display</div>
    <div class="col-sm-8"><?= nl2br(denominatorEscape($data['medicationDenominatorDisplay'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Code</div>
    <div class="col-sm-8"><?= nl2br(denominatorEscape($data['medicationDenominatorCode'] ?: '-')) ?></div>
</div>
<div class="row mb-3">
    <div class="col-sm-4 text-muted">Sistem Referensi</div>
    <div class="col-sm-8"><?= nl2br(denominatorEscape($data['medicationDenominatorSystem'] ?: '-')) ?></div>
</div>

<!-- Konfirmasi Hapus -->
<div class="alert alert-warning mb-0">
    Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?
</div>
<?php exit; ?>
