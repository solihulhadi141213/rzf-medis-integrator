<?php
/**
 * FormGantiFoto.php
 * Menampilkan form ubah foto profil akun.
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
    error_log('[Profile/FormGantiFoto] ' . $exception->getMessage());
    profileFormError('Tidak dapat memuat foto profil.', 500);
}

// ---------- Siapkan URL Foto ----------
$photoName = basename(trim((string) ($account['photo'] ?? '')));
$photoPath = __DIR__ . '/../../Storage/Img/Account/' . $photoName;
$photoUrl = $photoName !== '' && is_file($photoPath)
    ? 'Storage/Img/Account/' . rawurlencode($photoName)
    : 'Storage/Img/Account/No-Image.png';
?>

<!-- Token CSRF -->
<input type="hidden" name="csrf_token" value="<?= profileHtml(profileCsrfToken()) ?>">

<!-- Pratinjau Foto Saat Ini -->
<div class="text-center mb-3" id="preview_foto">
    <img
        src="<?= profileHtml($photoUrl) ?>"
        alt="Foto profil saat ini"
        class="rounded-circle border object-fit-cover"
        style="width: 120px; height: 120px;"
    >
</div>

<!-- Field: Unggah Foto (Dropzone) -->
<input type="file" name="file_foto" id="file_foto" class="d-none" accept="image/png,image/jpeg,image/gif,image/webp" required>
<div class="dropzone-alergen" id="dropzoneFoto" onclick="document.getElementById('file_foto').click()">
    <i class="bi bi-cloud-upload"></i>
    <div class="dropzone-text" id="dropzoneTextFoto">Seret foto ke sini atau klik untuk memilih</div>
</div>
<div class="form-text">Format JPG, PNG, GIF, atau WebP. Maksimal 5 MB.</div>
