<?php
/**
 * FormKeputusan.php
 * Menampilkan form penerimaan atau penolakan permintaan akses pengguna.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!accountRequestHasAccess('Create Account') && !accountRequestHasAccess('Update Account')) {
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
    echo '<div class="alert alert-warning mb-0">Permintaan akses ini sudah berstatus Diterima dan tidak dapat diproses ulang.</div>';
    exit;
}

$accountLevels = [];
try {
    $levelStmt     = $Conn->query('SELECT id_account_level, level_name FROM account_level ORDER BY level_name ASC');
    $accountLevels = $levelStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[AccountRequest level list] ' . $exception->getMessage());
    $accountLevels = [];
}
?>
<input type="hidden" name="id_account_request" value="<?= (int) $data['id_account_request'] ?>">

<!-- Informasi Permintaan Akses -->
<div class="mb-3 p-3 rounded bg-light border">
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
        <div class="col-sm-4 text-muted">Deskripsi</div>
        <div class="col-sm-8"><?= nl2br(accountRequestEscape($data['deskripsi'] ?: '-')) ?></div>
    </div>
    <div class="row mb-0">
        <div class="col-sm-4 text-muted">Status Saat Ini</div>
        <div class="col-sm-8"><?= accountRequestEscape($data['status'] ?: 'Pending') ?></div>
    </div>
</div>

<!-- Keputusan -->
<div class="mb-3">
    <label for="status_keputusan" class="form-label">
        Keputusan Permintaan <span class="text-danger">*</span>
    </label>
    <select name="status" id="status_keputusan" class="form-select" required>
        <option value="">Pilih Keputusan</option>
        <option value="Diterima">Diterima</option>
        <option value="Ditolak">Ditolak</option>
    </select>
</div>

<div class="mb-2 d-none" id="wrap_level_keputusan">
    <label for="id_account_level_keputusan" class="form-label">
        Level Akses <span class="text-danger">*</span>
    </label>
    <select name="id_account_level" id="id_account_level_keputusan" class="form-select">
        <option value="">Pilih Level Akses</option>
        <?php foreach ($accountLevels as $level): ?>
            <option value="<?= (int) $level['id_account_level'] ?>">
                <?= accountRequestEscape($level['level_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <small class="form-text text-muted">Hak akses fitur dari level yang dipilih akan otomatis disalin ke <i>account_permission</i>.</small>
</div>

<div class="mb-2 d-none" id="wrap_keterangan_keputusan">
    <label for="keterangan_keputusan" class="form-label">
        Alasan Penolakan <span class="text-danger">*</span>
    </label>
    <textarea name="keterangan" id="keterangan_keputusan" class="form-control" rows="3" placeholder="Tuliskan alasan penolakan permintaan akses..."></textarea>
</div>
<?php exit; ?>
