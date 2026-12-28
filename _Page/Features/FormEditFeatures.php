<?php
/**
 * FormEditFeatures.php
 * Menampilkan form edit metadata dengan nama fitur yang tidak dapat diubah.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses, token, dan data ----------
if (!featureHasAccess('Update Kode Fitur')) {
    echo '<div class="alert alert-danger">Access denied.</div>';
    exit;
}
featureRequireCsrf();

$id = filter_var($_POST['id_service_feature'] ?? '', FILTER_VALIDATE_INT);
$record = $id && $id > 0 ? featureGetRecord((int) $id) : null;
if (!$record) {
    echo '<div class="alert alert-danger">The feature code was not found.</div>';
    exit;
}
?>
<form id="FormEditFeatures" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= featureEscape(featureCsrfToken()) ?>">
    <input type="hidden" name="id_service_feature" value="<?= (int) $record['id_service_feature'] ?>">

    <div class="mb-3">
        <label class="form-label" for="edit_feature_name">Nama/Kode Fitur</label>
        <input type="text" class="form-control" id="edit_feature_name" value="<?= featureEscape($record['feature_name']) ?>" readonly>
        <div class="form-text">Nama merupakan kunci izin dan tidak dapat diubah.</div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="edit_feature_category">Kategori <span class="text-danger">*</span></label>
        <div class="features-select2">
            <select class="form-select features-category-select" id="edit_feature_category" name="feature_category" required>
                <option value="<?= featureEscape($record['feature_category']) ?>" selected><?= featureEscape($record['feature_category']) ?></option>
            </select>
        </div>
        <div class="form-text">Pilih kategori yang ada atau ketik kategori baru, maksimal 255 karakter.</div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="edit_feature_description">Deskripsi</label>
        <textarea class="form-control" id="edit_feature_description" name="feature_description" rows="3" maxlength="5000"><?= featureEscape($record['feature_description']) ?></textarea>
        <div class="form-text">Plain text, maksimal 5.000 karakter.</div>
    </div>
    <div class="alert alert-danger d-none mb-0" id="edit_feature_error" role="alert"></div>
</form>
