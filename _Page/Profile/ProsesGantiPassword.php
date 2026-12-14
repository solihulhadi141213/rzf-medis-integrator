<?php
/**
 * ProsesGantiPassword.php
 * Memproses pembaruan password akun.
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

// ---------- Proses Ubah Password ----------
try {
    // Ambil data akun dari sesi
    $account = profileCurrentAccount($Conn);

    // Ambil input
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $password1 = (string) ($_POST['password_1'] ?? '');
    $password2 = (string) ($_POST['password_2'] ?? '');

    // ---------- Validasi Input ----------
    if ($currentPassword === '' || $password1 === '' || $password2 === '') {
        profileJsonResponse('error', 'Isi password saat ini dan kedua password baru.', 422);
    }

    if (!password_verify($currentPassword, (string) $account['password'])) {
        profileJsonResponse('error', 'Password saat ini tidak sesuai.', 422);
    }

    if ($password1 !== $password2) {
        profileJsonResponse('error', 'Konfirmasi password baru tidak sama.', 422);
    }

    if (strlen($password1) < 5 || strlen($password1) > 20 || preg_match('/^[A-Za-z0-9]+$/', $password1) !== 1) {
        profileJsonResponse('error', 'Password baru harus terdiri dari 5–20 huruf dan angka.', 422);
    }

    if (password_verify($password1, (string) $account['password'])) {
        profileJsonResponse('error', 'Password baru harus berbeda dari password saat ini.', 422);
    }

    // ---------- Simpan Password Baru ----------
    $accountId = (int) $account['accountId'];
    $stmt = $Conn->prepare(
        'UPDATE account
         SET password = :password, updatedBy = :updatedBy, updatedDate = :updatedDate
         WHERE accountId = :accountId'
    );
    $stmt->execute([
        ':password' => password_hash($password1, PASSWORD_DEFAULT),
        ':updatedBy' => $accountId,
        ':accountId' => $accountId,
        ':updatedDate' => gmdate('Y-m-d H:i:s'),
    ]);

    profileJsonResponse('success', 'Password berhasil diubah.');
} catch (Throwable $exception) {
    error_log('[Profile/ProsesGantiPassword] ' . $exception->getMessage());
    profileJsonResponse(
        'error',
        $exception instanceof ProfileAuthException ? $exception->getMessage() : 'Terjadi kesalahan pada server.',
        $exception instanceof ProfileAuthException ? 401 : 500
    );
}
