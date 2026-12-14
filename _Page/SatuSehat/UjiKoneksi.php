<?php
    // Menguji endpoint OAuth dengan verifikasi TLS dan tanpa menyimpan token.
    require_once __DIR__ . '/Common.php';

// Menghapus nilai sensitif dari response endpoint sebelum dikirim ke browser.
function satuSehatSanitizeOAuthResponse($value)
{
    if (!is_array($value)) {
        return $value;
    }

    $safe = [];
    foreach ($value as $key => $item) {
        if (preg_match('/token|secret|authorization|client.?id|client.?key/i', (string) $key)) {
            $safe[$key] = '[REDACTED]';
        } else {
            $safe[$key] = satuSehatSanitizeOAuthResponse($item);
        }
    }
    return $safe;
}

    satuSehatRequireAccess('Status Credential Satusehat');
    satuSehatRequireCsrf();
    $id = filter_var(satuSehatPostString('credentialId'), FILTER_VALIDATE_INT);
    if (!$id || $id < 1) satuSehatJson(['status' => 'error', 'message' => 'The credential ID is invalid.']);
    try {
        $record = satuSehatGetRecord((int) $id);
        if (!$record) satuSehatJson(['status' => 'error', 'message' => 'The credential was not found.']);
        $baseUrl = rtrim((string) $record['baseUrl'], '/');
        if (strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME)) !== 'https' || !function_exists('curl_init')) {
            satuSehatJson(['status' => 'error', 'message' => 'The secure connection could not be initialized.']);
        }
        $curl = curl_init($baseUrl . '/oauth2/v1/accesstoken?grant_type=client_credentials');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['client_id' => $record['clientKey'], 'client_secret' => $record['secretKey']]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
        ]);
        $body = curl_exec($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_errno($curl) !== 0;
        curl_close($curl);
        $payload = is_string($body) ? json_decode($body, true) : null;
        $safeResponse = is_array($payload)
            ? satuSehatSanitizeOAuthResponse($payload)
            : ['message' => 'The endpoint returned a non-JSON response.'];
        if (!$curlError && $httpCode >= 200 && $httpCode < 300 && is_array($payload) && !empty($payload['access_token'])) {
            satuSehatJson(['status' => 'success', 'message' => 'Connection succeeded.', 'http_status' => $httpCode, 'endpoint_response' => $safeResponse]);
        }
        satuSehatJson(['status' => 'error', 'message' => 'Connection failed. Check the endpoint and credentials.', 'http_status' => $httpCode ?: null, 'endpoint_response' => $safeResponse]);
    } catch (Throwable $exception) {
        error_log('[SATUSEHAT connection test] ' . $exception->getMessage());
        satuSehatJson(['status' => 'error', 'message' => 'The connection test could not be completed.']);
    }
?>
