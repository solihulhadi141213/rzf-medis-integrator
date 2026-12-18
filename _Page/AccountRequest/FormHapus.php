<?php
/**
 * FormHapus.php
 * Menampilkan detail informasi dan konfirmasi hapus permintaan akses pengguna.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!accountRequestHasAccess('Delete Account')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['id_account_request'] ?? '', FILTER_VALIDATE_INT);
$data = ($id && $id > 0) ? accountRequestGetRecord((int) $id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data permintaan akses tidak ditemukan.</div>';
    exit;
}

if (($data['status'] ?? '') === 'Diterima') {
    echo '<div class="alert alert-warning mb-0">Permintaan akses yang sudah diterima tidak dapat dihapus.</div>';
    exit;
}
?>
<input type="hidden" name="id_account_request" value="<?= (int) $data['id_account_request'] ?>">

<!-- Detail Data yang Akan Dihapus -->
<div class="row mb-2">
    <div class="col-sm-4 text-muted">NIK</div>
    <div class="col-sm-8"><?= accountRequestEscape($data['nik'] ?: '-') ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Nama</div>
    <div class="col-sm-8"><?= accountRequestEscape($data['nama'] ?: '-') ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Kontak</div>
    <div class="col-sm-8"><?= accountRequestEscape($data['kontak'] ?: '-') ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Email</div>
    <div class="col-sm-8"><?= accountRequestEscape($data['email'] ?: '-') ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Status</div>
    <div class="col-sm-8"><?= accountRequestEscape($data['status'] ?: '-') ?></div>
</div>
<div class="row mb-3">
    <div class="col-sm-4 text-muted">Deskripsi</div>
    <div class="col-sm-8"><?= nl2br(accountRequestEscape($data['deskripsi'] ?: '-')) ?></div>
</div>

<!-- Konfirmasi Hapus -->
<div class="alert alert-danger mb-0">
    Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?
</div>
<?php exit; ?>
