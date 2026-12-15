<?php
/**
 * FormHapus.php
 * Menampilkan konfirmasi hapus beserta detail data body site yang akan dihapus.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!bodySiteHasAccess('Delete Body Site')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id = filter_var($_POST['id_body_site'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? bodySiteGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data body site tidak ditemukan.</div>';
    exit;
}
?>

<input type="hidden" name="id_body_site" value="<?= (int)$data['id_body_site'] ?>">

<!-- Detail Data yang Akan Dihapus -->
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Nama Body Site</div>
    <div class="col-sm-9"><?= nl2br(bodySiteEscape($data['body_site_name'] ?? '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Nama Tampilan</div>
    <div class="col-sm-9"><?= nl2br(bodySiteEscape($data['body_site_display'] ?? '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Kode Body Site</div>
    <div class="col-sm-9"><?= nl2br(bodySiteEscape($data['body_site_code'] ?? '-')) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-3 text-muted">Sistem Sumber</div>
    <div class="col-sm-9"><?= nl2br(bodySiteEscape($data['body_site_system'] ?? '-')) ?></div>
</div>

<!-- Konfirmasi Hapus -->
<div class="alert alert-warning mb-0">
    Data Yang Sudah Dihapus Tidak Akan Bisa Dikembalikan.<br>
    Apakah anda yakin akan menghapus data tersebut?
</div>
