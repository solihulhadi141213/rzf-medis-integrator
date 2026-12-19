<?php
/**
 * ProsesResetPassword.php
 * Memproses penggantian password menggunakan token reset:
 * validasi token (ada, belum kedaluwarsa, belum digunakan), validasi password 6-20 karakter,
 * lalu menyimpan hash password baru dan menandai token sebagai sudah digunakan.
 */

// ---------- Header Response ----------
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
date_default_timezone_set('UTC');

function resetPasswordResponse(string $status, string $message, int $httpCode = 200, array $extra = []): void
{
    http_response_code($httpCode);
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- Validasi Method ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    resetPasswordResponse('error', 'Metode request tidak diizinkan.', 405);
}

// ---------- Sanitasi Input ----------
$token           = trim((string) ($_POST['token'] ?? ''));
$password        = (string) ($_POST['password'] ?? '');
$passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

// Token selalu 16 karakter alfanumerik (dibuat oleh ProsesKirimTautan.php)
if (!preg_match('/^[A-Za-z0-9]{16}$/', $token)) {
    resetPasswordResponse('error', 'Token reset password tidak valid.');
}

try {
    require_once __DIR__ . '/../../_Config/Connection.php';

    // ---------- Validasi Token ----------
    $tokenStmt = $Conn->prepare(
        'SELECT resetId, accountId, expiredAt, usedAt
         FROM account_reset_password
         WHERE resetToken = :token
         LIMIT 1'
    );
    $tokenStmt->execute([':token' => $token]);
    $reset = $tokenStmt->fetch(PDO::FETCH_ASSOC);

    if (!$reset) {
        resetPasswordResponse('error', 'Token reset password tidak ditemukan.');
    }
    $nowUtc = gmdate('Y-m-d H:i:s');
    if ((string) $reset['expiredAt'] <= $nowUtc) {
        resetPasswordResponse('error', 'Token reset password sudah tidak berlaku. Silakan ajukan reset password kembali.');
    }
    if (!empty($reset['usedAt'])) {
        resetPasswordResponse('error', 'Token reset password sudah digunakan.');
    }

    // ---------- Validasi Password ----------
    $passwordLength = mb_strlen($password, 'UTF-8');
    if ($passwordLength < 6 || $passwordLength > 20) {
        resetPasswordResponse('error', 'Password harus terdiri dari 6 sampai 20 karakter.');
    }
    if (!hash_equals($password, $passwordConfirm)) {
        resetPasswordResponse('error', 'Konfirmasi password tidak sama.');
    }

    // ---------- Simpan Password Baru ----------
    $Conn->beginTransaction();

    // Tandai token terpakai lebih dulu; kondisi usedAt IS NULL mencegah token dipakai dua kali secara bersamaan.
    $useStmt = $Conn->prepare('UPDATE account_reset_password SET usedAt = :nowUtc WHERE resetId = :resetId AND usedAt IS NULL');
    $useStmt->execute([':nowUtc' => $nowUtc, ':resetId' => (int) $reset['resetId']]);
    if ($useStmt->rowCount() < 1) {
        $Conn->rollBack();
        resetPasswordResponse('error', 'Token reset password sudah digunakan.');
    }

    $accountStmt = $Conn->prepare('UPDATE account SET password = :password, updatedDate = :nowUtc WHERE accountId = :accountId');
    $accountStmt->execute([
        ':password'  => password_hash($password, PASSWORD_DEFAULT),
        ':nowUtc'    => $nowUtc,
        ':accountId' => (int) $reset['accountId'],
    ]);

    $Conn->commit();

    resetPasswordResponse('success', 'Password berhasil diubah. Silakan login menggunakan password baru.', 200, ['redirect' => 'Login.php']);
} catch (Throwable $exception) {
    if (isset($Conn) && $Conn instanceof PDO && $Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[ResetPassword process] ' . $exception->getMessage());
    resetPasswordResponse('error', 'Terjadi kesalahan pada server saat mengubah password.', 500);
}
