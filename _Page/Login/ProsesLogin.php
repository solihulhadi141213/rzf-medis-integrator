<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
date_default_timezone_set('UTC');

function loginResponse(string $status, string $message): void
{
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    loginResponse('error', 'Metode request tidak diizinkan.');
}

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$timezoneUser = trim((string) ($_POST['timezone_user'] ?? 'UTC'));

if ($email === '') {
    loginResponse('error', 'Email tidak boleh kosong.');
}
if ($password === '') {
    loginResponse('error', 'Password tidak boleh kosong.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    loginResponse('error', 'Format email tidak valid.');
}
if ($timezoneUser === '' || strlen($timezoneUser) > 255) {
    $timezoneUser = 'UTC';
}

try {
    require __DIR__ . '/../../_Config/Connection.php';
    require_once __DIR__ . '/../../_Config/Helper.php';

    $stmt = $Conn->prepare('SELECT accountId, id_account_level, name, email, password, status FROM account WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account || !password_verify($password, $account['password'])) {
        loginResponse('error', 'Email atau password tidak valid.');
    }
    if ((string) $account['status'] !== '1') {
        loginResponse('error', 'Akun tidak aktif atau tidak memiliki izin login.');
    }

    $accountToken = bin2hex(random_bytes(32));
    $datetimeCreate = gmdate('Y-m-d H:i:s');
    $datetimeExpired = gmdate('Y-m-d H:i:s', time() + 3600);

    $Conn->beginTransaction();
    $deleteStmt = $Conn->prepare('DELETE FROM account_token WHERE accountId = :accountId');
    $deleteStmt->execute([':accountId' => $account['accountId']]);

    $insertStmt = $Conn->prepare(
        'INSERT INTO account_token (accountId, account_token, local_timezone_user, datetime_create, datetime_expired)
         VALUES (:accountId, :account_token, :timezone, :created, :expired)'
    );
    $insertStmt->execute([
        ':accountId' => $account['accountId'],
        ':account_token' => $accountToken,
        ':timezone' => $timezoneUser,
        ':created' => $datetimeCreate,
        ':expired' => $datetimeExpired,
    ]);
    $Conn->commit();

    $cookieOptions = [
        'expires' => time() + 3600,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    setcookie('accountId', (string) $account['accountId'], $cookieOptions);
    setcookie('account_token', $accountToken, $cookieOptions);

    // ---------- Log aktivitas login ----------
    SaveActivityLog($Conn, (int) $account['accountId'], 'Login', 'Login ke aplikasi menggunakan email dan password');

    $_SESSION['NotifikasiSwal'] = 'Login Berhasil';
    loginResponse('success', 'Login berhasil.');
} catch (Throwable $exception) {
    if (isset($Conn) && $Conn instanceof PDO && $Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('Login process failed: ' . $exception->getMessage());
    http_response_code(500);
    loginResponse('error', 'Terjadi kesalahan pada server saat memproses login.');
}
