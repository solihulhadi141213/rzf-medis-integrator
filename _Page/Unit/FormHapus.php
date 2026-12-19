<?php
/**
 * FormHapus.php
 * Menampilkan konfirmasi hapus beserta detail data Unit/Satuan yang akan dihapus.
 */

require_once __DIR__ . '/Common.php';

if (!unitHasAccess('Delete Unit Reference')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['id_unit'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? unitGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data unit/satuan tidak ditemukan.</div>';
    exit;
}
?>

<input type="hidden" name="id_unit" value="<?= (int)$data['unitReferenceId'] ?>">

<div class="row mb-2">
    <div class="col-sm-3 text-muted">Unit/Satuan</div>
    <div class="col-sm-9"><?= nl2br(unitEscape($data['unitName'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Display</div>
    <div class="col-sm-9"><?= nl2br(unitEscape($data['unitDisplay'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Kode</div>
    <div class="col-sm-9"><?= nl2br(unitEscape($data['unitCode'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">System</div>
    <div class="col-sm-9"><?= nl2br(unitEscape($data['unitSystem'] ?: '-')) ?></div>
</div>

<div class="alert alert-warning mb-0 mt-3">
    Data Yang Sudah Dihapus Tidak Akan Bisa Dikembalikan.<br>
    Apakah anda yakin akan menghapus data tersebut?
</div>
