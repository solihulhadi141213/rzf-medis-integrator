<?php
// Menangani callback OIDC, memverifikasi identitas Google, lalu membuat sesi aplikasi.
require_once __DIR__ . '/Common.php';

// Mengembalikan pengguna ke login dengan kode error tetap yang tidak memuat rahasia.
function googleCallbackFail(string $code): void
{
    $baseUrl = rtrim((string) getProjectEnvironmentValue('APP_URL', ''), '/');
    $loginUrl = $baseUrl !== '' ? $baseUrl . '/Login.php' : '../../Login.php';
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Referrer-Policy: no-referrer');
    header('Location: ' . $loginUrl . '?google_error=' . rawurlencode($code), true, 302);
    exit;
}

// Mendecode base64url dengan pemeriksaan format.
function googleBase64UrlDecode(string $value): string|false
{
    $padding = (4 - strlen($value) % 4) % 4;
    return base64_decode(strtr($value . str_repeat('=', $padding), '-_', '+/'), true);
}

// Mengodekan panjang ASN.1 yang digunakan pada kunci publik RSA.
function googleDerLength(int $length): string
{
    if ($length < 128) return chr($length);
    $bytes = '';
    while ($length > 0) {
        $bytes = chr($length & 0xff) . $bytes;
        $length >>= 8;
    }
    return chr(0x80 | strlen($bytes)) . $bytes;
}

// Mengubah modulus atau eksponen RSA JWK menjadi INTEGER ASN.1.
function googleDerInteger(string $value): string|false
{
    $bytes = googleBase64UrlDecode($value);
    if ($bytes === false || $bytes === '') return false;
    $bytes = ltrim($bytes, "\0");
    if ($bytes === '') $bytes = "\0";
    if ((ord($bytes[0]) & 0x80) !== 0) $bytes = "\0" . $bytes;
    return "\x02" . googleDerLength(strlen($bytes)) . $bytes;
}

// Mengubah RSA JWK dari sertifikat Google ke format PEM.
function googleJwkToPem(array $jwk): string|false
{
    if (($jwk['kty'] ?? '') !== 'RSA' || !isset($jwk['n'], $jwk['e'])) return false;
    $modulus = googleDerInteger((string) $jwk['n']);
    $exponent = googleDerInteger((string) $jwk['e']);
    if ($modulus === false || $exponent === false) return false;
    $rsa = "\x30" . googleDerLength(strlen($modulus . $exponent)) . $modulus . $exponent;
    $algorithm = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
    $bits = "\x03" . googleDerLength(strlen($rsa) + 1) . "\0" . $rsa;
    $body = $algorithm . $bits;
    $der = "\x30" . googleDerLength(strlen($body)) . $body;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

// Meminta JSON Google melalui HTTPS dengan verifikasi sertifikat penuh.
function googleHttpsJson(string $url, ?array $postFields = null): array|false
{
    if (!function_exists('curl_init')) return false;
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    if ($postFields !== null) {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($postFields));
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded']);
    }
    $body = curl_exec($curl);
    $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_errno($curl) !== 0;
    curl_close($curl);
    if ($curlError || $httpCode < 200 || $httpCode >= 300 || !is_string($body)) return false;
    $payload = json_decode($body, true);
    return is_array($payload) ? $payload : false;
}

// Memverifikasi signature RS256 beserta audience, issuer, waktu, email, dan nonce ID token.
function googleVerifyIdToken(string $idToken, string $clientId, string $expectedNonce): array|false
{
    $parts = explode('.', $idToken);
    if (count($parts) !== 3) return false;
    $headerJson = googleBase64UrlDecode($parts[0]);
    $claimsJson = googleBase64UrlDecode($parts[1]);
    $signature = googleBase64UrlDecode($parts[2]);
    $header = $headerJson === false ? null : json_decode($headerJson, true);
    $claims = $claimsJson === false ? null : json_decode($claimsJson, true);
    if (!is_array($header) || !is_array($claims) || $signature === false || ($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) return false;

    $keySet = googleHttpsJson('https://www.googleapis.com/oauth2/v3/certs');
    if (!is_array($keySet) || !is_array($keySet['keys'] ?? null)) return false;
    $publicKey = false;
    foreach ($keySet['keys'] as $jwk) {
        if (($jwk['kid'] ?? '') === $header['kid']
            && (!isset($jwk['alg']) || $jwk['alg'] === 'RS256')
            && (!isset($jwk['use']) || $jwk['use'] === 'sig')) {
            $publicKey = googleJwkToPem($jwk);
            break;
        }
    }
    if ($publicKey === false || openssl_verify($parts[0] . '.' . $parts[1], $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) return false;

    $audiences = is_array($claims['aud'] ?? null) ? $claims['aud'] : [$claims['aud'] ?? ''];
    $issuerValid = in_array((string) ($claims['iss'] ?? ''), ['accounts.google.com', 'https://accounts.google.com'], true);
    $emailVerified = ($claims['email_verified'] ?? false) === true || ($claims['email_verified'] ?? '') === 'true';
    if (!$issuerValid || !in_array($clientId, $audiences, true)
        || !hash_equals($expectedNonce, (string) ($claims['nonce'] ?? ''))
        || (int) ($claims['exp'] ?? 0) <= time() || (int) ($claims['iat'] ?? 0) > time() + 60
        || empty($claims['sub']) || !filter_var((string) ($claims['email'] ?? ''), FILTER_VALIDATE_EMAIL)
        || !$emailVerified || (isset($claims['azp']) && $claims['azp'] !== $clientId)
        || (count($audiences) > 1 && ($claims['azp'] ?? '') !== $clientId)) {
        return false;
    }
    return $claims;
}

// Mengambil nilai state sesi sekali pakai dan menolak callback palsu atau kedaluwarsa.
$stateValue = $_GET['state'] ?? '';
$state = is_string($stateValue) ? $stateValue : '';
$expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
$nonce = (string) ($_SESSION['google_oauth_nonce'] ?? '');
$verifier = (string) ($_SESSION['google_oauth_verifier'] ?? '');
$credentialId = (int) ($_SESSION['google_oauth_credential_id'] ?? 0);
$startedAt = (int) ($_SESSION['google_oauth_started_at'] ?? 0);
unset(
    $_SESSION['google_oauth_state'],
    $_SESSION['google_oauth_nonce'],
    $_SESSION['google_oauth_verifier'],
    $_SESSION['google_oauth_credential_id'],
    $_SESSION['google_oauth_started_at']
);
if ($state === '' || $expectedState === '' || !hash_equals($expectedState, $state)
    || $startedAt < time() - 600 || $nonce === '' || $verifier === '') {
    googleCallbackFail('invalid_state');
}
if (isset($_GET['error'])) googleCallbackFail('cancelled');
$codeValue = $_GET['code'] ?? '';
$code = is_string($codeValue) ? $codeValue : '';
if ($code === '' || strlen($code) > 4096) googleCallbackFail('invalid_response');

try {
    // Memastikan konfigurasi aktif tidak berubah setelah login dimulai.
    $credential = googleApiGetActiveCredential();
    if (!$credential || (int) $credential['id_setting_google'] !== $credentialId) googleCallbackFail('unavailable');
    $applicationUrl = rtrim((string) getProjectEnvironmentValue('APP_URL', ''), '/');
    $redirectUri = $applicationUrl . '/_Page/GoogleApi/GoogleLoginCallback.php';

    // Menukar authorization code dan memverifikasi token yang diterbitkan Google.
    $tokens = googleHttpsJson('https://oauth2.googleapis.com/token', [
        'code' => $code,
        'client_id' => $credential['client_id'],
        'client_secret' => $credential['client_secret'],
        'redirect_uri' => $redirectUri,
        'grant_type' => 'authorization_code',
        'code_verifier' => $verifier,
    ]);
    if (!is_array($tokens) || empty($tokens['id_token'])) googleCallbackFail('verification_failed');
    $identity = googleVerifyIdToken((string) $tokens['id_token'], (string) $credential['client_id'], $nonce);
    if (!$identity) googleCallbackFail('verification_failed');

    // Hanya akun lokal yang sudah terdaftar dan aktif yang dapat login dengan Google.
    $accountStmt = $Conn->prepare('SELECT accountId, status FROM account WHERE email = :email ORDER BY accountId LIMIT 2');
    $accountStmt->execute([':email' => strtolower((string) $identity['email'])]);
    $matchingAccounts = $accountStmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($matchingAccounts) !== 1 || (string) $matchingAccounts[0]['status'] !== '1') googleCallbackFail('account_not_allowed');
    $account = $matchingAccounts[0];

    // Membuat token dan cookie sesi dengan format yang sama dengan login lokal.
    $accountId = (int) $account['accountId'];
    $accountToken = bin2hex(random_bytes(32));
    $created = gmdate('Y-m-d H:i:s');
    $expired = gmdate('Y-m-d H:i:s', time() + 3600);
    $Conn->beginTransaction();
    $delete = $Conn->prepare('DELETE FROM account_token WHERE accountId = :account_id');
    $delete->execute([':account_id' => $accountId]);
    $insert = $Conn->prepare('INSERT INTO account_token (accountId, account_token, local_timezone_user, datetime_create, datetime_expired) VALUES (:account_id, :token, :timezone, :created, :expired)');
    $insert->execute([':account_id' => $accountId, ':token' => $accountToken, ':timezone' => 'UTC', ':created' => $created, ':expired' => $expired]);
    $Conn->commit();
    // ---------- Log aktivitas login ----------
    SaveActivityLog($Conn, $accountId, 'Login', 'Login ke aplikasi menggunakan akun Google');
    session_regenerate_id(true);
    $cookieOptions = ['expires' => time() + 3600, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax'];
    setcookie('accountId', (string) $accountId, $cookieOptions);
    setcookie('account_token', $accountToken, $cookieOptions);
    $_SESSION['NotifikasiSwal'] = 'Login Berhasil';
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Referrer-Policy: no-referrer');
    header('Location: ' . $applicationUrl . '/index.php', true, 302);
    exit;
} catch (Throwable $exception) {
    if (isset($Conn) && $Conn instanceof PDO && $Conn->inTransaction()) $Conn->rollBack();
    error_log('[Google login callback] ' . $exception->getMessage());
    googleCallbackFail('login_failed');
}
?>
