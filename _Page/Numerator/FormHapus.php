<?php
/**
 * FormHapus.php
 * Menampilkan detail informasi dan konfirmasi hapus referensi numerator.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!numeratorHasAccess('Delete Medication Numerator')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['medicationNumeratorId'] ?? '', FILTER_VALIDATE_INT);
$data = ($id && $id > 0) ? numeratorGetRecord((int) $id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data referensi numerator tidak ditemukan.</div>';
    exit;
}
?>
<input type="hidden" name="medicationNumeratorId" value="<?= (int) $data['medicationNumeratorId'] ?>">

<!-- Detail Data yang Akan Dihapus -->
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Nama Numerator</div>
    <div class="col-sm-8"><?= nl2br(numeratorEscape($data['medicationNumeratorName'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Unit</div>
    <div class="col-sm-8"><?= nl2br(numeratorEscape($data['medicationNumeratorUnit'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Code</div>
    <div class="col-sm-8"><?= nl2br(numeratorEscape($data['medicationNumeratorCode'] ?: '-')) ?></div>
</div>
<div class="row mb-3">
    <div class="col-sm-4 text-muted">System</div>
    <div class="col-sm-8"><?= nl2br(numeratorEscape($data['medicationNumeratorSystem'] ?: '-')) ?></div>
</div>

<!-- Konfirmasi Hapus -->
<div class="alert alert-warning mb-0">
    Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?
</div>
<?php exit; ?>
