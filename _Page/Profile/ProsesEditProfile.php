<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
require_once __DIR__ . '/ProfileCommon.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    profileJsonResponse('error', 'Metode request tidak diizinkan.', 405);
}
if (!profileVerifyCsrfToken()) {
    profileJsonResponse('error', 'Sesi formulir tidak valid. Tutup lalu buka kembali modal.', 419);
}

try {
    $account = profileCurrentAccount($Conn);
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
    $emailLength = function_exists('mb_strlen') ? mb_strlen($email, 'UTF-8') : strlen($email);

    if ($name === '' || $nameLength > 255) {
        profileJsonResponse('error', 'Nama wajib diisi dan maksimal 255 karakter.', 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $emailLength > 255) {
        profileJsonResponse('error', 'Format email tidak valid.', 422);
    }
    if ($phone !== '' && preg_match('/^[0-9]{1,15}$/', $phone) !== 1) {
        profileJsonResponse('error', 'Nomor telepon harus berupa angka, maksimal 15 digit.', 422);
    }

    $accountId = (int) $account['accountId'];
    $stmt = $Conn->prepare('SELECT accountId FROM account WHERE email = :email AND accountId <> :accountId LIMIT 1');
    $stmt->execute([':email' => $email, ':accountId' => $accountId]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        profileJsonResponse('error', 'Email sudah digunakan oleh akun lain.', 409);
    }

    $stmt = $Conn->prepare(
        'UPDATE account
         SET name = :name, email = :email, phone = :phone,
             updatedBy = :updatedBy, updatedDate = :updatedDate
         WHERE accountId = :accountId'
    );
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':phone' => $phone === '' ? null : $phone,
        ':updatedBy' => $accountId,
        ':accountId' => $accountId,
        ':updatedDate' => gmdate('Y-m-d H:i:s'),
    ]);

    profileJsonResponse('success', 'Profil berhasil diperbarui.');
} catch (Throwable $exception) {
    error_log('[Profile/ProsesEditProfile] ' . $exception->getMessage());
    profileJsonResponse(
        'error',
        $exception instanceof ProfileAuthException ? $exception->getMessage() : 'Terjadi kesalahan pada server.',
        $exception instanceof ProfileAuthException ? 401 : 500
    );
}
