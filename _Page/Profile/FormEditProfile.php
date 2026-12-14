<?php
/**
 * FormEditProfile.php
 * Menampilkan form ubah profil akun.
 */

require_once __DIR__ . '/ProfileCommon.php';

// ---------- Validasi Metode Request ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    profileFormError('Metode request tidak diizinkan.', 405);
}

// ---------- Ambil Data Akun ----------
try {
    $account = profileCurrentAccount($Conn);
} catch (ProfileAuthException $exception) {
    profileFormError($exception->getMessage());
} catch (Throwable $exception) {
    error_log('[Profile/FormEditProfile] ' . $exception->getMessage());
    profileFormError('Tidak dapat memuat data profil.', 500);
}
?>

<!-- Token CSRF -->
<input type="hidden" name="csrf_token" value="<?= profileHtml(profileCsrfToken()) ?>">

<!-- Field: Nama lengkap -->
<div class="mb-3">
    <label for="profileNameInput" class="form-label">Nama lengkap</label>
    <input
        type="text"
        class="form-control"
        id="profileNameInput"
        name="name"
        maxlength="255"
        value="<?= profileHtml((string) $account['name']) ?>"
        required
    >
</div>

<!-- Field: Email -->
<div class="mb-3">
    <label for="profileEmailInput" class="form-label">Email</label>
    <input
        type="email"
        class="form-control"
        id="profileEmailInput"
        name="email"
        maxlength="255"
        value="<?= profileHtml((string) $account['email']) ?>"
        required
    >
</div>

<!-- Field: Nomor telepon -->
<div class="mb-0">
    <label for="profilePhoneInput" class="form-label">Nomor telepon</label>
    <input
        type="tel"
        class="form-control"
        id="profilePhoneInput"
        name="phone"
        maxlength="15"
        inputmode="numeric"
        value="<?= profileHtml((string) ($account['phone'] ?? '')) ?>"
        placeholder="Contoh: 08123456789"
    >
</div>
