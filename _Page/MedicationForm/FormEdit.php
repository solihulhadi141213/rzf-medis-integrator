<?php
/**
 * FormEdit.php
 * Menampilkan form edit data referensi medication form secara vertikal.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Validasi ----------
if (!medicationFormHasAccess('Update Medication Form')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['medicationFormId'] ?? '', FILTER_VALIDATE_INT);
$data = ($id && $id > 0) ? medicationFormGetRecord((int) $id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data referensi medication form tidak ditemukan.</div>';
    exit;
}

$currentCategory = (string) ($data['medicationFormCategory'] ?? '');
$currentGroup    = (string) ($data['medicationFormGroup'] ?? '');
?>
<input type="hidden" name="medicationFormId" value="<?= (int) $data['medicationFormId'] ?>">

<div class="mb-3">
    <label for="medicationFormCategory_edit" class="form-label">
        Kategori Sediaan <span class="text-danger">*</span>
    </label>
    <select name="medicationFormCategory" id="medicationFormCategory_edit" class="form-select" required>
        <?php if ($currentCategory !== ''): ?>
            <option value="<?= medicationFormEscape($currentCategory) ?>" selected><?= medicationFormEscape($currentCategory) ?></option>
        <?php endif; ?>
    </select>
    <small class="form-text text-muted">Menampilkan hingga 10 kategori yang tersedia atau ketik kategori baru.</small>
</div>
<div class="mb-3">
    <label for="medicationFormGroup_edit" class="form-label">
        Group Sediaan <span class="text-danger">*</span>
    </label>
    <select name="medicationFormGroup" id="medicationFormGroup_edit" class="form-select" required>
        <option value="">Pilih Group</option>
        <?php foreach (medicationFormAllowedGroups() as $groupOption): ?>
            <option value="<?= medicationFormEscape($groupOption) ?>" <?= $currentGroup === $groupOption ? 'selected' : '' ?>>
                <?= medicationFormEscape($groupOption) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label for="medicationFormName_edit" class="form-label">
        Nama Sediaan <span class="text-danger">*</span>
    </label>
    <input type="text" name="medicationFormName" id="medicationFormName_edit" class="form-control" maxlength="255" value="<?= medicationFormEscape($data['medicationFormName'] ?? '') ?>" required>
</div>
<div class="mb-3">
    <label for="medicationFormDisplay_edit" class="form-label">
        <i>Display</i> Sediaan <span class="text-danger">*</span>
    </label>
    <input type="text" name="medicationFormDisplay" id="medicationFormDisplay_edit" class="form-control" maxlength="255" value="<?= medicationFormEscape($data['medicationFormDisplay'] ?? '') ?>" required>
</div>
<div class="mb-3">
    <label for="medicationFormCode_edit" class="form-label">
        <i>Code</i> Sediaan <span class="text-danger">*</span>
    </label>
    <input type="text" name="medicationFormCode" id="medicationFormCode_edit" class="form-control" maxlength="50" value="<?= medicationFormEscape($data['medicationFormCode'] ?? '') ?>" required>
</div>
<div class="mb-2">
    <label for="medicationFormSystem_edit" class="form-label">
        Sistem Referensi (<i>System</i>) <span class="text-danger">*</span>
    </label>
    <input type="url" name="medicationFormSystem" id="medicationFormSystem_edit" class="form-control" value="<?= medicationFormEscape($data['medicationFormSystem'] ?? '') ?>" required>
    <small class="form-text text-muted">Harus berupa URL yang valid.</small>
</div>
<?php exit; ?>
