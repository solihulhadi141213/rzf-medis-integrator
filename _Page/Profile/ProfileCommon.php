<?php
/**
 * ProfileCommon.php
 * Fungsi dan kelas bersama untuk modul Profil.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';

class ProfileAuthException extends RuntimeException
{
}

/**
 * Mengambil data akun saat ini dari sesi login.
 *
 * @param PDO $connection Koneksi database
 * @return array Data akun
 * @throws ProfileAuthException Jika sesi tidak valid atau sudah berakhir
 */
function profileCurrentAccount(PDO $connection): array
{
    $accountId = filter_var($_COOKIE['accountId'] ?? '', FILTER_VALIDATE_INT);
    $accountToken = trim((string) ($_COOKIE['account_token'] ?? ''));

    if ($accountId === false || $accountId === null || $accountId < 1 || $accountToken === '') {
        throw new ProfileAuthException('Sesi login tidak valid. Silakan login kembali.');
    }

    $stmt = $connection->prepare(
        'SELECT a.accountId, a.name, a.email, a.phone, a.password, a.photo
         FROM account_token AS t
         INNER JOIN account AS a ON a.accountId = t.accountId
         WHERE t.accountId = :accountId
           AND t.account_token = :accountToken
           AND t.datetime_expired >= :nowUtc
         LIMIT 1'
    );
    $stmt->execute([
        ':accountId' => $accountId,
        ':accountToken' => $accountToken,
        ':nowUtc' => gmdate('Y-m-d H:i:s'),
    ]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account) {
        throw new ProfileAuthException('Sesi login sudah berakhir. Silakan login kembali.');
    }

    return $account;
}

/**
 * Menghasilkan token CSRF untuk formulir profil.
 *
 * @return string Token CSRF
 */
function profileCsrfToken(): string
{
    if (empty($_SESSION['profile_csrf_token'])) {
        $_SESSION['profile_csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['profile_csrf_token'];
}

/**
 * Memverifikasi token CSRF yang dikirim.
 *
 * @return bool true jika token valid, false jika tidak
 */
function profileVerifyCsrfToken(): bool
{
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    $sessionToken = (string) ($_SESSION['profile_csrf_token'] ?? '');

    return $submittedToken !== '' && $sessionToken !== '' && hash_equals($sessionToken, $submittedToken);
}

/**
 * Mengirimkan respons JSON dan menghentikan eksekusi.
 *
 * @param string $status Status respons (success/error)
 * @param string $message Pesan respons
 * @param int $httpCode Kode status HTTP
 * @return void
 */
function profileJsonResponse(string $status, string $message, int $httpCode = 200): void
{
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}

/**
 * Mengirimkan respons error dalam bentuk HTML alert dan menghentikan eksekusi.
 *
 * @param string $message Pesan error
 * @param int $httpCode Kode status HTTP
 * @return void
 */
function profileFormError(string $message, int $httpCode = 401): void
{
    http_response_code($httpCode);
    header('Content-Type: text/html; charset=utf-8');
    echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>';
    exit;
}

/**
 * Melakukan escape string untuk output HTML.
 *
 * @param string $value Nilai string
 * @return string String yang telah di-escape
 */
function profileHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
