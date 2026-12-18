<?php
/**
 * FormEdit.php
 * Menampilkan form edit data referensi numerator secara vertikal.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!numeratorHasAccess('Update Medication Numerator')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['medicationNumeratorId'] ?? '', FILTER_VALIDATE_INT);
$data = ($id && $id > 0) ? numeratorGetRecord((int) $id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data referensi numerator tidak ditemukan.</div>';
    exit;
}
?>
<input type="hidden" name="medicationNumeratorId" value="<?= (int) $data['medicationNumeratorId'] ?>">

<div class="mb-3">
    <label for="medicationNumeratorName_edit" class="form-label">
        Nama Numerator <span class="text-danger">*</span>
    </label>
    <input type="text" name="medicationNumeratorName" id="medicationNumeratorName_edit" class="form-control" maxlength="255" value="<?= numeratorEscape($data['medicationNumeratorName'] ?? '') ?>" required>
</div>
<div class="mb-3">
    <label for="medicationNumeratorUnit_edit" class="form-label">
        <i>Unit</i> <span class="text-danger">*</span>
    </label>
    <input type="text" name="medicationNumeratorUnit" id="medicationNumeratorUnit_edit" class="form-control" maxlength="255" value="<?= numeratorEscape($data['medicationNumeratorUnit'] ?? '') ?>" required>
</div>
<div class="mb-3">
    <label for="medicationNumeratorCode_edit" class="form-label">
        <i>Code</i> <span class="text-danger">*</span>
    </label>
    <input type="text" name="medicationNumeratorCode" id="medicationNumeratorCode_edit" class="form-control" maxlength="50" value="<?= numeratorEscape($data['medicationNumeratorCode'] ?? '') ?>" required>
</div>
<div class="mb-2">
    <label for="medicationNumeratorSystem_edit" class="form-label">
        <i>System</i> <span class="text-danger">*</span>
    </label>
    <input type="url" name="medicationNumeratorSystem" id="medicationNumeratorSystem_edit" class="form-control" maxlength="255" value="<?= numeratorEscape($data['medicationNumeratorSystem'] ?? '') ?>" required>
    <small class="form-text text-muted">Harus berupa URL yang valid (maksimal 255 karakter).</small>
</div>
<?php exit; ?>
