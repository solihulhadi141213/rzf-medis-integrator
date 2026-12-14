<?php
/**
 * FormGantiPassword.php
 * Menampilkan form ubah password akun.
 */

require_once __DIR__ . '/ProfileCommon.php';

// ---------- Validasi Metode Request ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    profileFormError('Metode request tidak diizinkan.', 405);
}

// ---------- Verifikasi Sesi ----------
try {
    profileCurrentAccount($Conn);
} catch (ProfileAuthException $exception) {
    profileFormError($exception->getMessage());
} catch (Throwable $exception) {
    error_log('[Profile/FormGantiPassword] ' . $exception->getMessage());
    profileFormError('Tidak dapat memuat formulir password.', 500);
}
?>

<!-- Token CSRF -->
<input type="hidden" name="csrf_token" value="<?= profileHtml(profileCsrfToken()) ?>">

<!-- Field: Password saat ini -->
<div class="mb-3">
    <label for="currentPasswordProfile" class="form-label">Password saat ini</label>
    <input
        type="password"
        class="form-control"
        id="currentPasswordProfile"
        name="current_password"
        autocomplete="current-password"
        required
    >
</div>

<!-- Field: Password baru -->
<div class="mb-3">
    <label for="password1" class="form-label">Password baru</label>
    <input
        type="password"
        class="form-control"
        id="password1"
        name="password_1"
        minlength="5"
        maxlength="20"
        autocomplete="new-password"
        required
    >
</div>

<!-- Field: Konfirmasi password baru -->
<div class="mb-3">
    <label for="password2" class="form-label">Konfirmasi password baru</label>
    <input
        type="password"
        class="form-control"
        id="password2"
        name="password_2"
        minlength="5"
        maxlength="20"
        autocomplete="new-password"
        required
    >
</div>

<!-- Checkbox: Tampilkan password -->
<div class="form-check">
    <input
        class="form-check-input"
        type="checkbox"
        id="TampilkanPasswordProfile"
    >
    <label class="form-check-label" for="TampilkanPasswordProfile">Tampilkan password</label>
</div>

<small class="form-text text-muted">Gunakan 5–20 karakter berupa huruf dan angka.</small>
