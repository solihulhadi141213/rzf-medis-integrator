<?php
/**
 * FormAddAccountLevel.php
 * Menampilkan form penambahan Level Akses.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
if (!accountLevelHasAccess('Create Account Level')) {
    echo '<div class="alert alert-danger">Access denied.</div>';
    exit;
}
accountLevelRequireCsrf();
$features = accountLevelGetFeatures();
?>
<form id="FormAddAccountLevel" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= accountLevelEscape(accountLevelCsrfToken()) ?>">

    <div class="mb-3">
        <label class="form-label" for="add_level_name">Nama Level <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="add_level_name" name="level_name" maxlength="255" required placeholder="Masukkan nama level">
    </div>
    <div class="mb-3">
        <label class="form-label" for="add_level_description">Deskripsi <span class="text-danger">*</span></label>
        <textarea class="form-control" id="add_level_description" name="level_description" rows="4" required placeholder="Masukkan deskripsi level"></textarea>
        <div class="form-text">Maksimal 65.535 byte sesuai kapasitas kolom database.</div>
    </div>
    <div class="mb-3">
        <div class="form-label">Fitur yang Diizinkan <span class="text-danger">*</span></div>
        <div class="account-level-feature-picker">
            <?php accountLevelRenderFeatureGroups($features); ?>
        </div>
        <div class="form-text">Pilih minimal satu fitur untuk level akses ini.</div>
    </div>
    <div class="alert alert-danger d-none mb-0" id="add_account_level_error" role="alert"></div>
</form>
