<?php
/**
 * ProsesGantiFoto.php
 * Memproses pembaruan foto profil akun.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
require_once __DIR__ . '/ProfileCommon.php';

// ---------- Validasi Metode Request ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    profileJsonResponse('error', 'Metode request tidak diizinkan.', 405);
}

// ---------- Verifikasi Token CSRF ----------
if (!profileVerifyCsrfToken()) {
    profileJsonResponse('error', 'Sesi formulir tidak valid. Tutup lalu buka kembali modal.', 419);
}

// ---------- Proses Unggah Foto ----------
try {
    // Ambil data akun dari sesi
    $account = profileCurrentAccount($Conn);

    // ---------- Validasi File Unggahan ----------
    $upload = $_FILES['file_foto'] ?? null;
    if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        profileJsonResponse('error', 'Pilih foto yang akan digunakan.', 422);
    }

    if (!is_uploaded_file($upload['tmp_name']) || (int) $upload['size'] > 5 * 1024 * 1024) {
        profileJsonResponse('error', 'Ukuran foto maksimal 5 MB.', 422);
    }

    // Validasi tipe MIME gambar
    $imageInfo = @getimagesize($upload['tmp_name']);
    $mimeExtensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    $mime = is_array($imageInfo) ? (string) ($imageInfo['mime'] ?? '') : '';
    if (!isset($mimeExtensions[$mime])) {
        profileJsonResponse('error', 'Format foto harus JPG, PNG, GIF, atau WebP.', 422);
    }

    // Siapkan direktori penyimpanan
    $photoDirectory = __DIR__ . '/../../Storage/Img/Account';
    if (!is_dir($photoDirectory) && !mkdir($photoDirectory, 0755, true) && !is_dir($photoDirectory)) {
        throw new RuntimeException('Unable to create profile photo directory.');
    }

    // Simpan file foto
    $photoName = bin2hex(random_bytes(16)) . '.' . $mimeExtensions[$mime];
    $photoPath = $photoDirectory . DIRECTORY_SEPARATOR . $photoName;
    if (!move_uploaded_file($upload['tmp_name'], $photoPath)) {
        throw new RuntimeException('Unable to save profile photo.');
    }

    // ---------- Simpan ke Database ----------
    try {
        $accountId = (int) $account['accountId'];
        $stmt = $Conn->prepare(
            'UPDATE account
             SET photo = :photo, updatedBy = :updatedBy, updatedDate = :updatedDate
             WHERE accountId = :accountId'
        );
        $stmt->execute([
            ':photo' => $photoName,
            ':updatedBy' => $accountId,
            ':accountId' => $accountId,
            ':updatedDate' => gmdate('Y-m-d H:i:s'),
        ]);
    } catch (Throwable $exception) {
        if (is_file($photoPath)) {
            unlink($photoPath);
        }
        throw $exception;
    }

    profileJsonResponse('success', 'Foto profil berhasil diperbarui.');
} catch (Throwable $exception) {
    error_log('[Profile/ProsesGantiFoto] ' . $exception->getMessage());
    profileJsonResponse(
        'error',
        $exception instanceof ProfileAuthException ? $exception->getMessage() : 'Terjadi kesalahan saat menyimpan foto profil.',
        $exception instanceof ProfileAuthException ? 401 : 500
    );
}
