<?php
// Terapkan kebijakan CORS dari daftar origin pada environment.
function applyCorsHeaders(): void
{
    $configuredOrigins = getProjectEnvironmentValue('CORS_ALLOWED_ORIGINS', '');
    $allowedOrigins = array_values(array_filter(array_map('trim', explode(',', (string) $configuredOrigins))));
    $requestOrigin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
    header_remove('Access-Control-Allow-Origin');

    if (in_array('*', $allowedOrigins, true)) {
        header('Access-Control-Allow-Origin: *', true);
    } elseif ($requestOrigin !== '' && in_array($requestOrigin, $allowedOrigins, true)) {
        header('Access-Control-Allow-Origin: ' . $requestOrigin, true);
        header('Vary: Origin', false);
    }

    header('Access-Control-Allow-Credentials: false', true);

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS', true);
        header('Access-Control-Allow-Headers: X-Requested-With, Content-Type, Accept, Origin, token, x-token, account_token', true);
        header('Access-Control-Max-Age: 600', true);
        http_response_code(204);
        exit;
    }
}
