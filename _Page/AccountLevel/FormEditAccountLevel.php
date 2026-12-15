<?php
/**
 * FormEditAccountLevel.php
 * Menampilkan form edit nama dan deskripsi Level Akses.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses, token, dan data ----------
if (!accountLevelHasAccess('Update Account Level')) {
    echo '<div class="alert alert-danger">Access denied.</div>';
    exit;
}
accountLevelRequireCsrf();

$id = filter_var($_POST['id_account_level'] ?? '', FILTER_VALIDATE_INT);
$record = $id && $id > 0 ? accountLevelGetRecord((int) $id) : null;
if (!$record) {
    echo '<div class="alert alert-danger">The account level was not found.</div>';
    exit;
}
$features = accountLevelGetFeatures();
$selectedFeatures = accountLevelGetFeatureIds((int) $id);
?>
<form id="FormEditAccountLevel" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= accountLevelEscape(accountLevelCsrfToken()) ?>">
    <input type="hidden" name="id_account_level" value="<?= (int) $record['id_account_level'] ?>">

    <div class="mb-3">
        <label class="form-label" for="edit_level_name">Nama Level <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="edit_level_name" name="level_name" maxlength="255" required placeholder="Masukkan nama level" value="<?= accountLevelEscape($record['level_name']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="edit_level_description">Deskripsi <span class="text-danger">*</span></label>
        <textarea class="form-control" id="edit_level_description" name="level_description" rows="4" required placeholder="Masukkan deskripsi level"><?= accountLevelEscape($record['level_description']) ?></textarea>
        <div class="form-text">Maksimal 65.535 byte sesuai kapasitas kolom database.</div>
    </div>
    <div class="mb-3">
        <div class="form-label">Fitur yang Diizinkan <span class="text-danger">*</span></div>
        <div class="account-level-feature-picker">
            <?php accountLevelRenderFeatureGroups($features, $selectedFeatures); ?>
        </div>
        <div class="form-text">Pilih minimal satu fitur untuk level akses ini.</div>
    </div>
    <div class="alert alert-danger d-none mb-0" id="edit_account_level_error" role="alert"></div>
</form>
