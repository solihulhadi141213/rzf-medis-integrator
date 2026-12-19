<?php
/**
 * FormEdit.php
 * Menampilkan form edit Unit/Satuan berdasarkan ID (tampilan vertikal).
 */

require_once __DIR__ . '/Common.php';

if (!unitHasAccess('Update Unit Reference')) {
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

<div class="mb-3">
    <label class="form-label" for="nama_unit_edit">Unit/Satuan <span class="text-danger">*</span></label>
    <input name="nama_unit" id="nama_unit_edit" class="form-control" maxlength="255" required value="<?= unitEscape($data['unitName']) ?>">
</div>

<div class="mb-3">
    <label class="form-label" for="display_unit_edit">Display <span class="text-danger">*</span></label>
    <input name="display_unit" id="display_unit_edit" class="form-control" maxlength="255" required value="<?= unitEscape($data['unitDisplay']) ?>">
</div>

<div class="mb-3">
    <label class="form-label" for="kode_unit_edit">Kode <span class="text-danger">*</span></label>
    <input name="kode_unit" id="kode_unit_edit" class="form-control" maxlength="255" required value="<?= unitEscape($data['unitCode']) ?>">
</div>

<div class="mb-3">
    <label class="form-label" for="sistem_unit_edit">System (URL) <span class="text-danger">*</span></label>
    <input type="url" name="sistem_unit" id="sistem_unit_edit" class="form-control" required value="<?= unitEscape($data['unitSystem']) ?>">
</div>
