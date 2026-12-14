<?php
// FormEditEmailGateway.php
// Menampilkan form edit satu data email gateway untuk modal.

require_once __DIR__ . '/Common.php';

if (!emailGatewayHasAccess()) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id = filter_var($_POST['id_setting_email_gateway'] ?? '', FILTER_VALIDATE_INT);
$data = $id > 0 ? emailGatewayGetRecord((int) $id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data email gateway tidak ditemukan.</div>';
    exit;
}
?>

<input type="hidden" name="id_setting_email_gateway" value="<?= (int) $data['id_setting_email_gateway'] ?>">

<div class="row g-3">
    <!-- Field: Email Gateway -->
    <div class="col-12 col-sm-6 gw-6">
        <label class="form-label" for="email_gateway">Email Gateway <span class="text-danger">*</span></label>
        <input type="email" class="form-control" id="email_gateway" name="email_gateway" maxlength="255" value="<?= emailGatewayEscape($data['email_gateway']) ?>" required>
    </div>

    <!-- Field: Password -->
    <div class="col-12 col-sm-6 gw-6">
        <label class="form-label" for="password_gateway">Password Gateway</label>
        <input type="password" class="form-control" id="password_gateway" name="password_gateway" placeholder="Kosongkan jika tidak mengubah">
        <small class="form-text text-muted">Biarkan kosong untuk mempertahankan password yang tersimpan.</small>
    </div>

    <!-- Field: URL Provider -->
    <div class="col-12 col-sm-6 gw-6">
        <label class="form-label" for="url_provider">URL Provider <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="url_provider" name="url_provider" maxlength="2048" value="<?= emailGatewayEscape($data['url_provider']) ?>" required>
    </div>

    <!-- Field: Port -->
    <div class="col-12 col-sm-6 gw-6">
        <label class="form-label" for="port_gateway"><i>Port</i> <span class="text-danger">*</span></label>
        <input type="number" class="form-control" id="port_gateway" name="port_gateway" min="1" max="65535" value="<?= emailGatewayEscape($data['port_gateway']) ?>" required>
    </div>

    <!-- Field: Nama Pengirim -->
    <div class="col-12 col-sm-6 gw-6">
        <label class="form-label" for="nama_pengirim">Nama Pengirim <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="nama_pengirim" name="nama_pengirim" maxlength="2555" value="<?= emailGatewayEscape($data['nama_pengirim']) ?>" required>
    </div>

    <!-- Field: URL Service -->
    <div class="col-12 col-sm-6 gw-6">
        <label class="form-label" for="url_service">URL Service <span class="text-danger">*</span></label>
        <input type="url" class="form-control" id="url_service" name="url_service" maxlength="2048" value="<?= emailGatewayEscape($data['url_service']) ?>" required>
        <small class="form-text text-muted">Gunakan URL dasar tanpa trailing slash dan tanpa /index.php.</small>
    </div>

    <!-- Field: Status -->
    <div class="col-12 col-sm-6 gw-6">
        <label class="form-label" for="status">Status <span class="text-danger">*</span></label>
        <select class="form-select" id="status" name="status" required>
            <option value="0" <?= (int) $data['status'] === 0 ? 'selected' : '' ?>>Tidak aktif</option>
            <option value="1" <?= (int) $data['status'] === 1 ? 'selected' : '' ?>>Aktif</option>
        </select>
        <small class="form-text text-muted">Mengaktifkan satu data akan menonaktifkan data email gateway lainnya.</small>
    </div>
</div>
