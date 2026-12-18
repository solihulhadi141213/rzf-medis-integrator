<?php
/**
 * FormEdit.php
 * Menampilkan form edit data permintaan akses pengguna secara vertikal.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!accountRequestHasAccess('Update Account')) {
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
    echo '<div class="alert alert-warning mb-0">Permintaan akses yang sudah diterima tidak dapat diubah.</div>';
    exit;
}
?>
<input type="hidden" name="id_account_request" value="<?= (int) $data['id_account_request'] ?>">

<div class="mb-3">
    <label for="nik_edit" class="form-label">
        NIK <span class="text-danger">*</span>
    </label>
    <input type="text" name="nik" id="nik_edit" class="form-control" maxlength="255" value="<?= accountRequestEscape($data['nik'] ?? '') ?>" required>
</div>
<div class="mb-3">
    <label for="nama_edit" class="form-label">
        Nama <span class="text-danger">*</span>
    </label>
    <input type="text" name="nama" id="nama_edit" class="form-control" maxlength="255" value="<?= accountRequestEscape($data['nama'] ?? '') ?>" required>
</div>
<div class="mb-3">
    <label for="kontak_edit" class="form-label">
        Kontak <span class="text-danger">*</span>
    </label>
    <input type="text" name="kontak" id="kontak_edit" class="form-control" maxlength="15" value="<?= accountRequestEscape($data['kontak'] ?? '') ?>" placeholder="Contoh: 6289601154726" required>
    <small class="form-text text-muted">Masukkan nomor kontak yang valid (8-15 digit angka, opsional diawali +).</small>
</div>
<div class="mb-3">
    <label for="email_edit" class="form-label">
        Email <span class="text-danger">*</span>
    </label>
    <input type="email" name="email" id="email_edit" class="form-control" maxlength="255" value="<?= accountRequestEscape($data['email'] ?? '') ?>" required>
</div>
<div class="mb-2">
    <label for="deskripsi_edit" class="form-label">
        Deskripsi <span class="text-danger">*</span>
    </label>
    <textarea name="deskripsi" id="deskripsi_edit" class="form-control" rows="3" required><?= accountRequestEscape($data['deskripsi'] ?? '') ?></textarea>
</div>
<?php exit; ?>
