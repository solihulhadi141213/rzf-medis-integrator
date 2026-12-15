<?php
/**
 * FormEditAccount.php
 * Menampilkan formulir untuk memperbarui akun dan foto profil.
 */

require_once __DIR__ . '/Common.php';

// ---------- Izin, token, dan data akun ----------
if (!accountHasAccess('Update Account')) {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied.</div>';
    exit;
}
accountRequireCsrf();
$id = filter_var($_POST['accountId'] ?? '', FILTER_VALIDATE_INT);
$record = $id && $id > 0 ? accountGetRecord((int) $id) : null;
if (!$record) {
    http_response_code(404);
    echo '<div class="alert alert-danger">The account was not found.</div>';
    exit;
}
$canUpdateLevel = accountHasAccess('Update Account Level');
$canUpdatePhoto = accountHasAccess('Update Foto Account');
$canDeletePhoto = accountHasAccess('Delete Foto Account');
$levels = $canUpdateLevel ? accountGetLevels() : [];
$photoFile = (string) ($record['photo'] ?? '');
$photoPath = __DIR__ . '/../../Storage/Img/Account/' . basename($photoFile);
$photoUrl = $photoFile !== '' && basename($photoFile) === $photoFile && is_file($photoPath)
    ? 'Storage/Img/Account/' . rawurlencode($photoFile)
    : 'Storage/Img/Account/No-Image.png';
?>
<form id="FormEditAccount" autocomplete="off" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= accountEscape(accountCsrfToken()) ?>">
    <input type="hidden" name="accountId" value="<?= (int) $record['accountId'] ?>">
    <?php if (!$canUpdateLevel): ?><input type="hidden" name="id_account_level" value="<?= (int) ($record['id_account_level'] ?? 0) ?>"><?php endif; ?>
    <div class="mb-3"><label class="form-label" for="edit_account_name">Nama lengkap <span class="text-danger">*</span></label><input type="text" class="form-control" id="edit_account_name" name="name" maxlength="255" value="<?= accountEscape($record['name']) ?>" required></div>
    <div class="mb-3"><label class="form-label" for="edit_account_email">Alamat email <span class="text-danger">*</span></label><input type="email" class="form-control" id="edit_account_email" name="email" maxlength="255" value="<?= accountEscape($record['email']) ?>" required></div>
    <div class="mb-3"><label class="form-label" for="edit_account_phone">Nomor kontak</label><input type="tel" class="form-control" id="edit_account_phone" name="phone" maxlength="15" inputmode="numeric" value="<?= accountEscape($record['phone']) ?>"></div>
    <?php if ($canUpdateLevel): ?>
        <div class="mb-3"><label class="form-label" for="edit_account_level">Level akses</label><select class="form-select" id="edit_account_level" name="id_account_level"><option value="">Tanpa level</option><?php foreach ($levels as $level): ?><option value="<?= (int) $level['id_account_level'] ?>" <?= (int) $record['id_account_level'] === (int) $level['id_account_level'] ? 'selected' : '' ?>><?= accountEscape($level['level_name']) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="mb-3"><label class="form-label" for="edit_account_status">Status</label><select class="form-select" id="edit_account_status" name="status"><option value="1" <?= (string) $record['status'] === '1' ? 'selected' : '' ?>>Aktif</option><option value="0" <?= (string) $record['status'] === '0' ? 'selected' : '' ?>>Nonaktif</option></select></div>
    <?php if ($canUpdatePhoto || $canDeletePhoto): ?>
        <div class="mb-3">
            <label class="form-label">Foto profil</label>
            <div class="d-flex align-items-center gap-3 mb-2"><img class="account-form-photo rounded-circle object-fit-cover" src="<?= accountEscape($photoUrl) ?>" alt="Foto profil akun"><span class="small text-muted">Foto saat ini</span></div>
            <?php if ($canUpdatePhoto): ?>
                <input type="file" class="d-none" id="edit_account_photo" name="photo" accept="image/jpeg,image/png,image/gif,image/webp">
                <div class="account-photo-dropzone" role="button" tabindex="0" data-account-photo-dropzone="edit_account_photo"><i class="bi bi-cloud-arrow-up fs-3" aria-hidden="true"></i><span class="d-block">Pilih atau jatuhkan foto di sini</span><small class="text-muted">JPG, PNG, GIF, atau WebP; maksimal 5 MB</small><span class="d-block small mt-1" data-account-photo-name>Belum ada file dipilih</span></div>
            <?php endif; ?>
            <?php if ($canDeletePhoto && $photoFile !== ''): ?><div class="form-check mt-3"><input type="checkbox" class="form-check-input" id="delete_account_photo" name="delete_photo" value="1"><label class="form-check-label" for="delete_account_photo">Hapus foto profil tanpa mengganti foto</label></div><?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="alert alert-danger d-none mb-0" id="edit_account_error" role="alert"></div>
</form>
