<?php
// FormKirimEmailGateway.php
// Menampilkan formulir pengiriman email uji untuk satu data email gateway.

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

<div class="alert alert-light border mb-3">
    <div class="fw-semibold"><?= emailGatewayEscape($data['email_gateway']) ?></div>
    <div class="small text-muted">Nama pengirim: <?= emailGatewayEscape($data['nama_pengirim']) ?></div>
</div>

<div class="row mb-3">
    <div class="col-12">
        <label class="form-label" for="email_tujuan">Email Tujuan <span class="text-danger">*</span></label>
        <input type="email" class="form-control" id="email_tujuan" name="email_tujuan" maxlength="255" placeholder="nama@contoh.id" required>
    </div>
</div>

<div class="row mb-3">
    <div class="col-12">
        <label class="form-label" for="nama_penerima">Nama Penerima <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="nama_penerima" name="nama_penerima" maxlength="255" placeholder="Nama penerima" required>
    </div>
</div>

<div class="row mb-3">
    <div class="col-12">
        <label class="form-label" for="subject">Subjek <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="subject" name="subject" maxlength="255" required>
    </div>
</div>

<div class="row mb-0">
    <div class="col-12">
        <label class="form-label" for="pesan">Isi Pesan <span class="text-danger">*</span></label>
        <textarea class="form-control" id="pesan" name="pesan" rows="6" required></textarea>
    </div>
</div>
