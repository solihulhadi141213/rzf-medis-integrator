<?php
require_once __DIR__ . '/ProfileCommon.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    profileFormError('Metode request tidak diizinkan.', 405);
}

try {
    $account = profileCurrentAccount($Conn);
} catch (ProfileAuthException $exception) {
    profileFormError($exception->getMessage());
} catch (Throwable $exception) {
    error_log('[Profile/FormEditProfile] ' . $exception->getMessage());
    profileFormError('Tidak dapat memuat data profil.', 500);
}
?>
<input type="hidden" name="csrf_token" value="<?php echo profileHtml(profileCsrfToken()); ?>">
<div class="mb-3">
  <label for="profileNameInput" class="form-label">Nama lengkap</label>
  <input type="text" class="form-control" id="profileNameInput" name="name" maxlength="255" value="<?php echo profileHtml((string) $account['name']); ?>" required>
</div>
<div class="mb-3">
  <label for="profileEmailInput" class="form-label">Email</label>
  <input type="email" class="form-control" id="profileEmailInput" name="email" maxlength="255" value="<?php echo profileHtml((string) $account['email']); ?>" required>
</div>
<div class="mb-0">
  <label for="profilePhoneInput" class="form-label">Nomor telepon</label>
  <input type="tel" class="form-control" id="profilePhoneInput" name="phone" maxlength="15" inputmode="numeric" value="<?php echo profileHtml((string) ($account['phone'] ?? '')); ?>" placeholder="Contoh: 08123456789">
</div>
