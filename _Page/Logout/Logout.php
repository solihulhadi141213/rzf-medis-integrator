<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function clearLogoutState(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $sessionCookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $sessionCookie['path'] ?: '/',
            'domain' => $sessionCookie['domain'],
            'secure' => $sessionCookie['secure'],
            'httponly' => $sessionCookie['httponly'],
            'samesite' => $sessionCookie['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();

    $cookieOptions = [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    foreach (['accountId', 'account_token', 'id_akses', 'login_token'] as $cookieName) {
        setcookie($cookieName, '', $cookieOptions);
    }
}

function logoutResponse(string $status, string $message, int $httpStatus = 200): void
{
    http_response_code($httpStatus);
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    logoutResponse('error', 'Metode request tidak diizinkan.', 405);
}

$accountId = filter_var($_COOKIE['accountId'] ?? '', FILTER_VALIDATE_INT);
$accountToken = trim((string) ($_COOKIE['account_token'] ?? ''));

try {
    if ($accountId !== false && $accountId !== null && $accountId > 0 && $accountToken !== '') {
        require __DIR__ . '/../../_Config/Connection.php';
        require_once __DIR__ . '/../../_Config/Helper.php';

        $stmt = $Conn->prepare(
            'DELETE FROM account_token WHERE accountId = :accountId AND account_token = :account_token'
        );
        $stmt->execute([
            ':accountId' => $accountId,
            ':account_token' => $accountToken,
        ]);

        // ---------- Log aktivitas logout (hanya bila token valid dan terhapus) ----------
        if ($stmt->rowCount() > 0) {
            SaveActivityLog($Conn, (int) $accountId, 'Logout', 'Logout dari aplikasi');
        }
    }

    clearLogoutState();
    logoutResponse('success', 'Logout berhasil.');
} catch (Throwable $exception) {
    // Hapus autentikasi lokal meskipun penghapusan token di database gagal.
    clearLogoutState();
    error_log('Logout process failed: ' . $exception->getMessage());
    logoutResponse('error', 'Sesi lokal telah dihapus, tetapi token login gagal dihapus dari server.', 500);
}
