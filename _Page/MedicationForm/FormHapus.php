<?php
/**
 * FormHapus.php
 * Menampilkan detail informasi dan konfirmasi hapus referensi medication form.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!medicationFormHasAccess('Delete Medication Form')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['medicationFormId'] ?? '', FILTER_VALIDATE_INT);
$data = ($id && $id > 0) ? medicationFormGetRecord((int) $id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data referensi medication form tidak ditemukan.</div>';
    exit;
}
?>
<input type="hidden" name="medicationFormId" value="<?= (int) $data['medicationFormId'] ?>">

<!-- Detail Data yang Akan Dihapus -->
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Kategori Sediaan</div>
    <div class="col-sm-8"><?= medicationFormEscape($data['medicationFormCategory'] ?: '-') ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Group Sediaan</div>
    <div class="col-sm-8"><?= medicationFormEscape($data['medicationFormGroup'] ?: '-') ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Nama Sediaan</div>
    <div class="col-sm-8"><?= nl2br(medicationFormEscape($data['medicationFormName'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Display</div>
    <div class="col-sm-8"><?= nl2br(medicationFormEscape($data['medicationFormDisplay'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Code</div>
    <div class="col-sm-8"><?= nl2br(medicationFormEscape($data['medicationFormCode'] ?: '-')) ?></div>
</div>
<div class="row mb-3">
    <div class="col-sm-4 text-muted">Sistem Referensi</div>
    <div class="col-sm-8"><?= nl2br(medicationFormEscape($data['medicationFormSystem'] ?: '-')) ?></div>
</div>

<!-- Konfirmasi Hapus -->
<div class="alert alert-warning mb-0">
    Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?
</div>
<?php exit; ?>
