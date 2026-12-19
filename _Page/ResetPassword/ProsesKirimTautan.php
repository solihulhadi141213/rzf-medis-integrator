<?php
/**
 * ProsesKirimTautan.php
 * Memproses permintaan lupa password dari halaman login:
 * validasi captcha dan email, membuat token reset (16 karakter, berlaku 24 jam),
 * lalu mengirimkan tautan reset password ke email pengguna.
 */

// ---------- Header Response ----------
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
date_default_timezone_set('UTC');

// ---------- Dependensi ----------
// AccountRequest/Common.php memuat koneksi, sesi, helper, dan fungsi pengiriman email gateway.
require_once __DIR__ . '/../AccountRequest/Common.php';

function kirimTautanResponse(string $status, string $message, int $httpCode = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => $status, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- Validasi Method ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    kirimTautanResponse('error', 'Metode request tidak diizinkan.', 405);
}

// ---------- Validasi Captcha (sesi dari _Page/Login/GenerateCaptcha.php) ----------
$captchaToken  = trim((string) ($_POST['captcha_token'] ?? ''));
$captchaAnswer = trim((string) ($_POST['captcha'] ?? ''));
$sessionToken  = (string) ($_SESSION['captcha_token'] ?? '');
$sessionAnswer = $_SESSION['captcha_answer'] ?? null;
$sessionTime   = (int) ($_SESSION['captcha_time'] ?? 0);

if ($captchaToken === '' || $captchaAnswer === '') {
    kirimTautanResponse('error', 'Captcha wajib diisi.');
}
if ($sessionToken === '' || !hash_equals($sessionToken, $captchaToken)) {
    kirimTautanResponse('error', 'Token captcha tidak valid. Silakan muat ulang captcha.');
}
if (time() - $sessionTime > 300) {
    kirimTautanResponse('error', 'Captcha telah kedaluwarsa. Silakan muat ulang captcha.');
}
if (!ctype_digit($captchaAnswer) || (int) $captchaAnswer !== (int) $sessionAnswer) {
    kirimTautanResponse('error', 'Jawaban captcha tidak sesuai.');
}

// ---------- Sanitasi dan Validasi Email ----------
$email = trim((string) ($_POST['email'] ?? ''));
if ($email === '' || mb_strlen($email, 'UTF-8') > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    kirimTautanResponse('error', 'Format email tidak valid.');
}

try {
    // ---------- Validasi Email Terdaftar ----------
    $accountStmt = $Conn->prepare('SELECT accountId, name, email FROM account WHERE LOWER(email) = LOWER(:email) LIMIT 1');
    $accountStmt->execute([':email' => $email]);
    $account = $accountStmt->fetch(PDO::FETCH_ASSOC);
    if (!$account) {
        kirimTautanResponse('error', 'Email tidak terdaftar.');
    }
    $accountId = (int) $account['accountId'];
    $nowUtc    = gmdate('Y-m-d H:i:s');

    // ---------- Validasi Permintaan Reset yang Masih Berlaku ----------
    $activeStmt = $Conn->prepare(
        'SELECT 1 FROM account_reset_password
         WHERE accountId = :accountId AND usedAt IS NULL AND expiredAt > :nowUtc
         LIMIT 1'
    );
    $activeStmt->execute([':accountId' => $accountId, ':nowUtc' => $nowUtc]);
    if ($activeStmt->fetchColumn()) {
        kirimTautanResponse('error', 'Tautan reset password sudah dikirim dan masih berlaku. Silakan periksa email Anda.');
    }

    // ---------- Buat Token Reset (16 karakter acak) ----------
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $resetToken = '';
    for ($i = 0; $i < 16; $i++) {
        $resetToken .= $characters[random_int(0, strlen($characters) - 1)];
    }
    $expiredAt = gmdate('Y-m-d H:i:s', time() + 86400); // 24 jam

    $insertStmt = $Conn->prepare(
        'INSERT INTO account_reset_password (accountId, resetToken, expiredAt, usedAt)
         VALUES (:accountId, :resetToken, :expiredAt, NULL)'
    );
    $insertStmt->execute([
        ':accountId'  => $accountId,
        ':resetToken' => $resetToken,
        ':expiredAt'  => $expiredAt,
    ]);
    $resetId = (int) $Conn->lastInsertId();

    // ---------- Susun Tautan Reset ----------
    // base_url diambil dari pengaturan aplikasi aktif; jika kosong, dibentuk dari request saat ini.
    $settingStmt = $Conn->prepare('SELECT base_url FROM setting WHERE status = :status ORDER BY id_setting DESC LIMIT 1');
    $settingStmt->execute([':status' => 1]);
    $baseUrl = rtrim(trim((string) $settingStmt->fetchColumn()), '/');
    if ($baseUrl === '') {
        $scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $appPath = rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/')))), '/');
        $baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $appPath;
    }
    $resetLink = $baseUrl . '/ResetPassword.php?token=' . rawurlencode($resetToken);

    // ---------- Kirim Email ----------
    $emailBody = '<p>Kepada YTH : ' . accountRequestEscape($account['name']) . '</p>'
        . '<p>Anda telah meminta melakukan reset password. Abaikan pesan ini jika anda tidak merasa memintanya.</p>'
        . '<p>Berikut ini adalah tautan untuk melakukan reset password : '
        . '<a href="' . accountRequestEscape($resetLink) . '">' . accountRequestEscape($resetLink) . '</a></p>';

    $mailResult = accountRequestSendEmail('Reset Password', (string) $account['email'], (string) $account['name'], $emailBody);
    if (!$mailResult['success']) {
        // Hapus token agar pengguna dapat mencoba lagi tanpa terhalang validasi permintaan aktif.
        $Conn->prepare('DELETE FROM account_reset_password WHERE resetId = :resetId')->execute([':resetId' => $resetId]);
        error_log('[ResetPassword send link] ' . $mailResult['message']);
        kirimTautanResponse('error', 'Tautan reset password gagal dikirim ke email. Silakan coba kembali.');
    }

    // Captcha hanya berlaku untuk satu kali pengiriman yang berhasil.
    unset($_SESSION['captcha_answer'], $_SESSION['captcha_token'], $_SESSION['captcha_time']);

    kirimTautanResponse('success', 'Tautan untuk reset password telah dikirim ke email Anda.');
} catch (Throwable $exception) {
    error_log('[ResetPassword send link] ' . $exception->getMessage());
    kirimTautanResponse('error', 'Terjadi kesalahan pada server saat memproses permintaan.', 500);
}
