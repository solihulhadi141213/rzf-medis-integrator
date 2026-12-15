<?php
/**
 * FormAddAccount.php
 * Menampilkan formulir untuk menambahkan akun pengguna.
 */

require_once __DIR__ . '/Common.php';

// ---------- Izin, token, dan data level ----------
if (!accountHasAccess('Create Account')) {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied.</div>';
    exit;
}
accountRequireCsrf();
$levels = accountHasAccess('Update Account Level') ? accountGetLevels() : [];
?>
<form id="FormAddAccount" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= accountEscape(accountCsrfToken()) ?>">
    <div class="mb-3"><label class="form-label" for="add_account_name">Nama lengkap <span class="text-danger">*</span></label><input type="text" class="form-control" id="add_account_name" name="name" maxlength="255" required></div>
    <div class="mb-3"><label class="form-label" for="add_account_email">Alamat email <span class="text-danger">*</span></label><input type="email" class="form-control" id="add_account_email" name="email" maxlength="255" autocomplete="off" required></div>
    <div class="mb-3"><label class="form-label" for="add_account_phone">Nomor kontak</label><input type="tel" class="form-control" id="add_account_phone" name="phone" maxlength="15" inputmode="numeric" placeholder="Angka, maksimal 15 digit"></div>
    <div class="mb-3"><label class="form-label" for="add_account_level">Level akses</label><select class="form-select" id="add_account_level" name="id_account_level"><option value="">Tanpa level</option><?php foreach ($levels as $level): ?><option value="<?= (int) $level['id_account_level'] ?>"><?= accountEscape($level['level_name']) ?></option><?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label" for="add_account_status">Status</label><select class="form-select" id="add_account_status" name="status"><option value="1" selected>Aktif</option><option value="0">Nonaktif</option></select></div>
    <div class="mb-3"><label class="form-label" for="add_account_password">Password <span class="text-danger">*</span></label><input type="password" class="form-control" id="add_account_password" name="password" minlength="5" maxlength="20" pattern="[A-Za-z0-9]{5,20}" autocomplete="new-password" required><div class="form-text">5–20 karakter berupa huruf dan angka.</div></div>
    <div class="mb-3"><label class="form-label" for="add_account_password_confirm">Ulangi password <span class="text-danger">*</span></label><input type="password" class="form-control" id="add_account_password_confirm" name="password_confirm" minlength="5" maxlength="20" autocomplete="new-password" required></div>
    <div class="form-check mb-3"><input class="form-check-input account-show-password" type="checkbox" id="add_account_show_password"><label class="form-check-label" for="add_account_show_password">Tampilkan password</label></div>
    <div class="alert alert-danger d-none mb-0" id="add_account_error" role="alert"></div>
</form>
