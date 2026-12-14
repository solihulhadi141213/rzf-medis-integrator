<?php
// Memulai login Google memakai Authorization Code Flow, state, nonce, dan PKCE.
require_once __DIR__ . '/Common.php';

// Mengembalikan pengguna ke login dengan kode error tetap yang tidak memuat rahasia.
function googleLoginRedirectError(string $code): void
{
    $baseUrl = rtrim((string) getProjectEnvironmentValue('APP_URL', ''), '/');
    $loginUrl = $baseUrl !== '' ? $baseUrl . '/Login.php' : '../../Login.php';
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Location: ' . $loginUrl . '?google_error=' . rawurlencode($code), true, 302);
    exit;
}

// Memvalidasi alamat dasar aplikasi agar callback URI dapat dibuat konsisten.
$applicationUrl = rtrim((string) getProjectEnvironmentValue('APP_URL', ''), '/');
$applicationParts = $applicationUrl !== '' ? parse_url($applicationUrl) : false;
if (!is_array($applicationParts)
    || empty($applicationParts['scheme'])
    || empty($applicationParts['host'])
    || !in_array(strtolower($applicationParts['scheme']), ['http', 'https'], true)
    || isset($applicationParts['query'])
    || isset($applicationParts['fragment'])
    || (strtolower($applicationParts['scheme']) === 'http'
        && !in_array(strtolower($applicationParts['host']), ['localhost', '127.0.0.1', '::1'], true))) {
    googleLoginRedirectError('configuration');
}
$redirectUri = $applicationUrl . '/_Page/GoogleApi/GoogleLoginCallback.php';

// Mengambil satu konfigurasi aktif yang tersimpan.
try {
    $credential = googleApiGetActiveCredential();
} catch (Throwable $exception) {
    error_log('[Google login start] ' . $exception->getMessage());
    googleLoginRedirectError('unavailable');
}
if (!$credential || (string) $credential['client_id'] === '' || (string) $credential['client_secret'] === '') {
    googleLoginRedirectError('unavailable');
}

// Menyimpan state singkat di sesi dan membentuk PKCE challenge.
$state = bin2hex(random_bytes(32));
$nonce = bin2hex(random_bytes(32));
$verifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
$_SESSION['google_oauth_state'] = $state;
$_SESSION['google_oauth_nonce'] = $nonce;
$_SESSION['google_oauth_verifier'] = $verifier;
$_SESSION['google_oauth_credential_id'] = (int) $credential['id_setting_google'];
$_SESSION['google_oauth_started_at'] = time();
$challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
$query = http_build_query([
    'client_id' => $credential['client_id'],
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'scope' => 'openid email',
    'state' => $state,
    'nonce' => $nonce,
    'code_challenge' => $challenge,
    'code_challenge_method' => 'S256',
    'prompt' => 'select_account',
]);
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Referrer-Policy: no-referrer');
header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $query, true, 302);
exit;
?>
