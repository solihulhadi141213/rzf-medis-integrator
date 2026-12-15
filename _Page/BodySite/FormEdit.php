<?php
/**
 * FormEdit.php
 * Menampilkan form edit referensi body site berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!bodySiteHasAccess('Update Body Site')) {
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

<!-- Field: Nama Body Site -->
<div class="mb-3">
    <label class="form-label" for="nama_body_site_edit">Nama Body Site <span class="text-danger">*</span></label>
    <input
        name="nama_body_site"
        id="nama_body_site_edit"
        class="form-control"
        maxlength="255"
        required
        value="<?= bodySiteEscape($data['body_site_name']) ?>">
</div>

<!-- Field: Nama Tampilan -->
<div class="mb-3">
    <label class="form-label" for="display_body_site_edit">Nama Tampilan (<i>Display</i>)</label>
    <input
        name="display_body_site"
        id="display_body_site_edit"
        class="form-control"
        maxlength="255"
        value="<?= bodySiteEscape($data['body_site_display']) ?>">
</div>

<!-- Field: Kode Body Site -->
<div class="mb-3">
    <label class="form-label" for="kode_body_site_edit">Kode Body Site (<i>Code</i>)</label>
    <input
        name="kode_body_site"
        id="kode_body_site_edit"
        class="form-control"
        maxlength="255"
        value="<?= bodySiteEscape($data['body_site_code']) ?>">
</div>

<!-- Field: Sistem Sumber -->
<div class="mb-3">
    <label class="form-label" for="sistem_body_site_edit">Sistem Sumber (<i>System</i>)</label>
    <input
        name="sistem_body_site"
        id="sistem_body_site_edit"
        class="form-control"
        value="<?= bodySiteEscape($data['body_site_system']) ?>">
</div>
