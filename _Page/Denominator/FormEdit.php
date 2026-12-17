<?php
/**
 * FormEdit.php
 * Menampilkan form edit data referensi denominator secara vertikal.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!denominatorHasAccess('Update Medication Denominator')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['medicationDenominatorId'] ?? '', FILTER_VALIDATE_INT);
$data = ($id && $id > 0) ? denominatorGetRecord((int) $id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data referensi denominator tidak ditemukan.</div>';
    exit;
}
?>
<input type="hidden" name="medicationDenominatorId" value="<?= (int) $data['medicationDenominatorId'] ?>">

<div class="mb-3">
    <label for="medicationDenominatorName_edit" class="form-label">
        Nama Denominator <span class="text-danger">*</span>
    </label>
    <input type="text" name="medicationDenominatorName" id="medicationDenominatorName_edit" class="form-control" maxlength="255" value="<?= denominatorEscape($data['medicationDenominatorName'] ?? '') ?>" required>
</div>
<div class="mb-3">
    <label for="medicationDenominatorDisplay_edit" class="form-label">
        <i>Display</i> <span class="text-danger">*</span>
    </label>
    <input type="text" name="medicationDenominatorDisplay" id="medicationDenominatorDisplay_edit" class="form-control" maxlength="255" value="<?= denominatorEscape($data['medicationDenominatorDisplay'] ?? '') ?>" required>
</div>
<div class="mb-3">
    <label for="medicationDenominatorCode_edit" class="form-label">
        <i>Code</i> <span class="text-danger">*</span>
    </label>
    <input type="text" name="medicationDenominatorCode" id="medicationDenominatorCode_edit" class="form-control" maxlength="50" value="<?= denominatorEscape($data['medicationDenominatorCode'] ?? '') ?>" required>
</div>
<div class="mb-2">
    <label for="medicationDenominatorSystem_edit" class="form-label">
        <i>System</i> <span class="text-danger">*</span>
    </label>
    <input type="url" name="medicationDenominatorSystem" id="medicationDenominatorSystem_edit" class="form-control" maxlength="255" value="<?= denominatorEscape($data['medicationDenominatorSystem'] ?? '') ?>" required>
    <small class="form-text text-muted">Harus berupa URL yang valid (maksimal 255 karakter).</small>
</div>
<?php exit; ?>
