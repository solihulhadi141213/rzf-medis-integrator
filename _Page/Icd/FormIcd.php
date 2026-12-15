<?php
/**
 * FormIcd.php
 * Menampilkan detail, formulir edit, atau pratinjau hapus ICD.
 */

require_once __DIR__ . '/Common.php';

$mode = is_string($_GET['mode'] ?? null) ? trim($_GET['mode']) : '';
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$permissions = [
    'detail' => 'List ICD',
    'edit' => 'Update ICD',
    'delete' => 'Delete ICD',
];
if (!isset($permissions[$mode]) || $id === false || $id < 1) {
    http_response_code(400);
    exit;
}
if (!icdHasAccess($permissions[$mode])) {
    http_response_code(403);
    echo '<div class="alert alert-danger mb-0">Akses ditolak.</div>';
    exit;
}

$record = icdGetRecord((int) $id);
if (!$record) {
    http_response_code(404);
    echo '<div class="alert alert-danger mb-0">Data ICD tidak ditemukan.</div>';
    exit;
}
?>
<?php if ($mode === 'detail' || $mode === 'delete'): ?>
    <dl class="row mb-0">
        <dt class="col-sm-4">Kode</dt><dd class="col-sm-8"><?= icdEscape($record['kode']) ?></dd>
        <dt class="col-sm-4"><i>Long Description</i></dt><dd class="col-sm-8"><?= nl2br(icdEscape($record['long_des'])) ?></dd>
        <dt class="col-sm-4"><i>Short Description</i></dt><dd class="col-sm-8"><?= nl2br(icdEscape($record['short_des'])) ?></dd>
        <dt class="col-sm-4"><i>ICD</i></dt><dd class="col-sm-8"><?= icdEscape($record['icd']) ?></dd>
    </dl>
<?php endif; ?>

<?php if ($mode === 'edit'): ?>
    <form id="FormEditIcd" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= icdEscape(icdCsrfToken()) ?>">
        <input type="hidden" name="id_icd" value="<?= (int) $record['id_icd'] ?>">
        <div class="mb-3"><label class="form-label" for="icd_edit_kode">Kode <span class="text-danger">*</span></label><input type="text" class="form-control" id="icd_edit_kode" name="kode" maxlength="50" value="<?= icdEscape($record['kode']) ?>" required></div>
        <div class="mb-3"><label class="form-label" for="icd_edit_long_des"><i>Long Description</i> <span class="text-danger">*</span></label><textarea class="form-control" id="icd_edit_long_des" name="long_des" maxlength="255" rows="3" required><?= icdEscape($record['long_des']) ?></textarea></div>
        <div class="mb-3"><label class="form-label" for="icd_edit_short_des"><i>Short Description</i> <span class="text-danger">*</span></label><textarea class="form-control" id="icd_edit_short_des" name="short_des" maxlength="255" rows="3" required><?= icdEscape($record['short_des']) ?></textarea></div>
        <div class="mb-3"><label class="form-label" for="icd_edit_type"><i>ICD</i> <span class="text-danger">*</span></label><select class="form-select" id="icd_edit_type" name="icd" required><option value="ICD9" <?= $record['icd'] === 'ICD9' ? 'selected' : '' ?>>ICD9</option><option value="ICD10" <?= $record['icd'] === 'ICD10' ? 'selected' : '' ?>>ICD10</option><option value="ICD11" <?= $record['icd'] === 'ICD11' ? 'selected' : '' ?>>ICD11</option></select></div>
        <div class="alert d-none mb-0" id="icd_edit_error" role="alert"></div>
    </form>
<?php endif; ?>
