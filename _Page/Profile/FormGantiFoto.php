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
    error_log('[Profile/FormGantiFoto] ' . $exception->getMessage());
    profileFormError('Tidak dapat memuat foto profil.', 500);
}

$photoName = basename(trim((string) ($account['photo'] ?? '')));
$photoPath = __DIR__ . '/../../Storage/Img/Account/' . $photoName;
$photoUrl = $photoName !== '' && is_file($photoPath)
    ? 'Storage/Img/Account/' . rawurlencode($photoName)
    : 'Storage/Img/Account/No-Image.png';
?>
<input type="hidden" name="csrf_token" value="<?php echo profileHtml(profileCsrfToken()); ?>">
<div class="text-center mb-3" id="preview_foto">
  <img src="<?php echo profileHtml($photoUrl); ?>" alt="Foto profil saat ini" class="rounded-circle border object-fit-cover" style="width: 120px; height: 120px;">
</div>
<div class="mb-2">
  <label for="file_foto" class="form-label">Pilih foto profil</label>
  <input type="file" class="form-control" id="file_foto" name="file_foto" accept="image/png,image/jpeg,image/gif,image/webp" required>
  <div class="form-text">Format JPG, PNG, GIF, atau WebP. Maksimal 5 MB.</div>
</div>
