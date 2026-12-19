<?php
/**
 * FormHapus.php
 * Menampilkan detail Poliklinik yang akan dihapus beserta peringatan.
 */

require_once __DIR__ . '/Common.php';

if (!polyclinicHasAccess('Delete Polyclinic')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['id_polyclinic'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? polyclinicGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data poliklinik tidak ditemukan.</div>';
    exit;
}
?>

<input type="hidden" name="id_polyclinic" value="<?= (int)$data['polyclinicId'] ?>">

<div class="row mb-2">
    <div class="col-sm-4 text-muted">Kode Poliklinik</div>
    <div class="col-sm-8"><?= nl2br(polyclinicEscape($data['polyclinicCode'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Nama Poliklinik</div>
    <div class="col-sm-8"><?= nl2br(polyclinicEscape($data['polyclinicName'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">ID Location</div>
    <div class="col-sm-8"><?= nl2br(polyclinicEscape($data['satuSehatCode'] ?: '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Status</div>
    <div class="col-sm-8"><?= (int)$data['polyclinicStatus'] === 1 ? 'Active' : 'Inactive' ?></div>
</div>

<div class="alert alert-warning mb-0 mt-3">
    Data yang sudah dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus data ini?
</div>
