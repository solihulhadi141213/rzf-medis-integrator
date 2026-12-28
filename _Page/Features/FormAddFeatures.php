<?php
/**
 * FormAddFeatures.php
 * Menampilkan form penambahan metadata kode fitur.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
if (!featureHasAccess('Create Kode Fitur')) {
    echo '<div class="alert alert-danger">Access denied.</div>';
    exit;
}
featureRequireCsrf();
?>
<form id="FormAddFeatures" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= featureEscape(featureCsrfToken()) ?>">

    <div class="mb-3">
        <label class="form-label" for="add_feature_name">Nama/Kode Fitur <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="add_feature_name" name="feature_name" maxlength="255" required>
        <div class="form-text">Huruf, angka, spasi tunggal, tanda hubung, dan garis bawah.</div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="add_feature_category">Kategori <span class="text-danger">*</span></label>
        <div class="features-select2">
            <select class="form-select features-category-select" id="add_feature_category" name="feature_category" required></select>
        </div>
        <div class="form-text">Pilih kategori yang ada atau ketik kategori baru, maksimal 255 karakter.</div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="add_feature_description">Deskripsi</label>
        <textarea class="form-control" id="add_feature_description" name="feature_description" rows="3" maxlength="5000"></textarea>
        <div class="form-text">Plain text, maksimal 5.000 karakter.</div>
    </div>
    <div class="alert alert-danger d-none mb-0" id="add_feature_error" role="alert"></div>
</form>
