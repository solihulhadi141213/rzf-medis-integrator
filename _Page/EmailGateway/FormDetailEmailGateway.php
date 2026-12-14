<?php
// FormDetailEmailGateway.php
// Menampilkan detail satu data email gateway untuk modal.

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

<div class="row mb-2">
    <div class="col-sm-4 text-muted">Email Gateway</div>
    <div class="col-sm-8">
        <div class="text-truncate" title="<?= emailGatewayEscape($data['email_gateway']) ?>"><?= emailGatewayEscape($data['email_gateway']) ?></div>
    </div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Nama Pengirim</div>
    <div class="col-sm-8">
        <div class="text-truncate" title="<?= emailGatewayEscape($data['nama_pengirim']) ?>"><?= emailGatewayEscape($data['nama_pengirim']) ?></div>
    </div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">URL Provider</div>
    <div class="col-sm-8">
        <div class="text-truncate" title="<?= emailGatewayEscape($data['url_provider']) ?>"><?= emailGatewayEscape($data['url_provider']) ?></div>
    </div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Port</div>
    <div class="col-sm-8"><?= emailGatewayEscape($data['port_gateway']) ?></div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">URL Service</div>
    <div class="col-sm-8">
        <div class="text-truncate" title="<?= emailGatewayEscape($data['url_service']) ?>"><?= emailGatewayEscape($data['url_service']) ?></div>
    </div>
</div>
<div class="row mb-2">
    <div class="col-sm-4 text-muted">Password</div>
    <div class="col-sm-8">Terisi (tidak ditampilkan)</div>
</div>
<div class="row mb-0">
    <div class="col-sm-4 text-muted">Status</div>
    <div class="col-sm-8"><?= (int) $data['status'] === 1 ? 'Aktif' : 'Tidak aktif' ?></div>
</div>
