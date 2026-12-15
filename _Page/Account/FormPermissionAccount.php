<?php
/**
 * FormPermissionAccount.php
 * Menampilkan semua service feature untuk pengaturan izin langsung akun.
 */

require_once __DIR__ . '/Common.php';

// ---------- Izin, token, dan pilihan fitur ----------
if (!accountHasAccess('Update Account Permission')) {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied.</div>';
    exit;
}
accountRequireCsrf();
$id = filter_var($_POST['accountId'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1 || !accountGetRecord((int) $id)) {
    http_response_code(404);
    echo '<div class="alert alert-danger">The account was not found.</div>';
    exit;
}
$features = accountGetFeatures((int) $id);
$groups = [];
foreach ($features as $feature) {
    $groups[(string) $feature['feature_category']][] = $feature;
}
?>
<form id="FormPermissionAccount" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= accountEscape(accountCsrfToken()) ?>"><input type="hidden" name="accountId" value="<?= (int) $id ?>">
    <div class="form-text mb-2">Pilih minimal satu izin untuk akun ini.</div>
    <div class="account-permission-picker">
        <label class="form-check account-permission-all mb-2"><input type="checkbox" class="form-check-input account-permission-check-all"><span class="form-check-label fw-semibold">Pilih semua fitur</span></label>
        <?php if (!$groups): ?><div class="alert alert-warning">Belum ada service feature.</div><?php endif; ?>
        <?php foreach ($groups as $category => $items): ?>
            <?php $categoryId = 'account_category_' . substr(hash('sha256', $category), 0, 12); ?>
            <section class="list-group account-permission-group mb-3">
                <div class="list-group-item list-group-item-light d-flex justify-content-between align-items-center gap-2"><strong><?= accountEscape($category) ?></strong><label class="form-check mb-0"><input type="checkbox" class="form-check-input account-permission-category-all" data-category="<?= accountEscape($categoryId) ?>"><span class="form-check-label">Pilih semua kategori</span></label></div>
                <?php foreach ($items as $feature): ?>
                    <label class="list-group-item d-flex align-items-start gap-2"><input type="checkbox" class="form-check-input mt-1 account-permission-checkbox" name="id_service_feature[]" value="<?= (int) $feature['id_service_feature'] ?>" data-category="<?= accountEscape($categoryId) ?>" <?= !empty($feature['is_selected']) ? 'checked' : '' ?>><span><strong><?= accountEscape($feature['feature_name']) ?></strong><?php if (!empty($feature['feature_description'])): ?><small class="d-block text-muted"><?= accountEscape($feature['feature_description']) ?></small><?php endif; ?></span></label>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
    <div class="alert alert-danger d-none mb-0" id="account_permission_error" role="alert"></div>
</form>
