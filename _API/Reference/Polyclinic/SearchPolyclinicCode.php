
<?php
/**
 * Search Polyclinic - SATUSEHAT Location
 *
 * Endpoint:
 * GET /_API/Reference/Polyclinic/SearchPolyclinicCode.php
 *
 * Header:
 * token
 *
 * Query Parameters:
 *
 * 1. Berdasarkan ID Location SATUSEHAT:
 *    ?searchBy=satuSehatCode&satuSehatCode={location_id}
 *
 * 2. Berdasarkan kode poliklinik:
 *    ?searchBy=polyclinicCode&polyclinicCode=INT
 *
 * 3. Berdasarkan nama Location:
 *    ?searchBy=name&name=Poliklinik%20Penyakit%20Dalam
 *
 * 4. Seluruh Location:
 *    ?searchBy=all
 *
 * Default searchBy: all
 */

// --------------------------------------------------
// 1. Response Header
// --------------------------------------------------

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

date_default_timezone_set('UTC');

// --------------------------------------------------
// 2. Include Dependencies
// --------------------------------------------------

include "../../../_Config/Connection.php";
include "../../../_Config/Helper.php";
require "../../../_Config/RateLimiter.php";

// --------------------------------------------------
// 3. Response Helper
// --------------------------------------------------

function sendResponse(
    int $httpCode,
    string $message,
    array $metadata = []
): void {

    http_response_code($httpCode);

    echo json_encode([
        "response" => [
            "message" => $message,
            "code" => $httpCode
        ],
        "metadata" => $metadata
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    exit;
}

// --------------------------------------------------
// 4. Rate Limiter
// --------------------------------------------------

$Limiter = new RateLimiter($Conn);
$Limiter->check("Search Polyclinic");

// --------------------------------------------------
// 5. Validasi Method
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(405, "Metode request tidak diizinkan");
}

// --------------------------------------------------
// 6. Validasi API Token SIMRS
// --------------------------------------------------

$apiToken = getRequestHeader('token');

if ($apiToken === '') {
    sendResponse(401, "Token Kredensial Aplikasi Tidak Boleh Kosong");
}

$nowUtc = gmdate('Y-m-d H:i:s');

try {

    $stmt = $Conn->prepare("
        SELECT
            t.*,
            k.client_id,
            k.api_name,
            k.id_api_key
        FROM api_token t
        JOIN api_key k ON t.id_api_key = k.id_api_key
        WHERE t.token = :token
        LIMIT 1
    ");

    $stmt->execute([
        ':token' => $apiToken
    ]);

    $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tokenData) {
        sendResponse(401, "Token tidak valid");
    }

    if ($tokenData['datetime_expired'] < $nowUtc) {
        sendResponse(401, "Token sudah kedaluwarsa");
    }

} catch (PDOException $e) {

    error_log('[SearchPolyclinic] API Token Error: ' . $e->getMessage());

    sendResponse(500, "Internal Server Error");
}

// --------------------------------------------------
// 7. Validasi Parameter Pencarian
// --------------------------------------------------

$searchBy = strtolower(trim($_GET['searchBy'] ?? 'all'));

$satuSehatCode = trim($_GET['satuSehatCode'] ?? '');
$polyclinicCode = trim($_GET['polyclinicCode'] ?? '');
$name = trim($_GET['name'] ?? '');

$allowedSearch = [
    'satusehatcode',
    'polycliniccode',
    'name',
    'all'
];

if (!in_array($searchBy, $allowedSearch, true)) {
    sendResponse(422, "searchBy hanya boleh satuSehatCode, polyclinicCode, name, atau all");
}

// Validasi parameter wajib

if ($searchBy === 'satusehatcode' && $satuSehatCode === '') {
    sendResponse(422, "Parameter satuSehatCode wajib diisi");
}

if ($searchBy === 'polycliniccode' && $polyclinicCode === '') {
    sendResponse(422, "Parameter polyclinicCode wajib diisi");
}

if ($searchBy === 'name' && $name === '') {
    sendResponse(422, "Parameter name wajib diisi");
}

// Validasi panjang parameter

if (strlen($satuSehatCode) > 100) {
    sendResponse(422, "satuSehatCode maksimal 100 karakter");
}

if (strlen($polyclinicCode) > 20) {
    sendResponse(422, "polyclinicCode maksimal 20 karakter");
}

if (strlen($name) > 200) {
    sendResponse(422, "name maksimal 200 karakter");
}

// --------------------------------------------------
// 8. Generate Token SATUSEHAT
// --------------------------------------------------

$tokenResult = generateTokenSatusehat($Conn);

if (($tokenResult['status'] ?? '') !== 'success') {

    sendResponse(
        500,
        "Gagal mendapatkan token SATUSEHAT: " .
        ($tokenResult['message'] ?? 'Unknown error')
    );
}

$accessToken = $tokenResult['token'];
$credentialId = (int) $tokenResult['credentialId'];

// --------------------------------------------------
// 9. Ambil Konfigurasi Credential yang Sama
// --------------------------------------------------

try {

    $stmt = $Conn->prepare("
        SELECT
            credentialId,
            credentialName,
            baseUrl,
            organizationId
        FROM satusehat
        WHERE credentialId = :credentialId
        LIMIT 1
    ");

    $stmt->execute([
        ':credentialId' => $credentialId
    ]);

    $credential = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$credential) {
        sendResponse(500, "Credential SATUSEHAT tidak ditemukan");
    }

} catch (PDOException $e) {

    error_log('[SearchPolyclinic] Credential Error: ' . $e->getMessage());

    sendResponse(500, "Internal Server Error");
}

$baseUrl = rtrim(trim($credential['baseUrl']), '/');
$organizationId = trim((string) $credential['organizationId']);

if ($baseUrl === '' || $organizationId === '') {
    sendResponse(500, "Konfigurasi SATUSEHAT tidak lengkap");
}

// --------------------------------------------------
// 10. Fungsi Request FHIR Location
// --------------------------------------------------

function requestLocation(
    string $url,
    string $accessToken
): array {

    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/fhir+json',
            'Authorization: Bearer ' . $accessToken
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    unset($ch);

    if ($response === false) {

        return [
            'status' => 'error',
            'httpCode' => 0,
            'message' => $curlError,
            'data' => null
        ];
    }

    $result = json_decode($response, true);

    if (json_last_error() !== JSON_ERROR_NONE) {

        return [
            'status' => 'error',
            'httpCode' => $httpCode,
            'message' => 'JSON Error: ' . json_last_error_msg(),
            'data' => null
        ];
    }

    if ($httpCode < 200 || $httpCode >= 300) {

        return [
            'status' => 'error',
            'httpCode' => $httpCode,
            'message' => $response,
            'data' => $result
        ];
    }

    return [
        'status' => 'success',
        'httpCode' => $httpCode,
        'message' => 'OK',
        'data' => $result
    ];
}

// --------------------------------------------------
// 11. Susun Endpoint dan Parameter FHIR
// --------------------------------------------------

$endpoint = $baseUrl . '/fhir-r4/v1/Location';

$fhirParams = [
    '_count' => 100
];

switch ($searchBy) {

    // ----------------------------------------------
    // A. Berdasarkan ID Location SATUSEHAT
    // ----------------------------------------------

    case 'satusehatcode':

        // GET /Location/{id}
        $requestUrl = $endpoint . '/' . rawurlencode($satuSehatCode);

        break;

    // ----------------------------------------------
    // B. Berdasarkan Identifier / Kode Poliklinik
    // ----------------------------------------------

    case 'polycliniccode':

        $fhirParams['identifier'] =
            "http://sys-ids.kemkes.go.id/location/" .
            $organizationId . "|" . $polyclinicCode;

        $requestUrl = $endpoint . '?' .
            http_build_query($fhirParams, '', '&', PHP_QUERY_RFC3986);

        break;

    // ----------------------------------------------
    // C. Berdasarkan Nama Location
    // ----------------------------------------------

    case 'name':

        $fhirParams['name'] = $name;

        $requestUrl = $endpoint . '?' .
            http_build_query($fhirParams, '', '&', PHP_QUERY_RFC3986);

        break;

    // ----------------------------------------------
    // D. Seluruh Location
    // ----------------------------------------------

    case 'all':

        $requestUrl = $endpoint . '?' .
            http_build_query($fhirParams, '', '&', PHP_QUERY_RFC3986);

        break;
}

// --------------------------------------------------
// 12. Request Pertama
// --------------------------------------------------

$result = requestLocation($requestUrl, $accessToken);

if ($result['status'] !== 'success') {

    // ID Location tidak ditemukan
    if (
        $searchBy === 'satusehatcode' &&
        $result['httpCode'] === 404
    ) {

        sendResponse(200, "Location tidak ditemukan di SATUSEHAT", [
            'searchBy' => $searchBy,
            'credentialName' => $credential['credentialName'],
            'organizationId' => $organizationId,
            'satuSehatCode' => $satuSehatCode,
            'total' => 0,
            'returned' => 0,
            'data' => []
        ]);
    }

    error_log(
        '[SearchPolyclinic] SATUSEHAT Error: ' .
        $result['message']
    );

    sendResponse(502, "Gagal melakukan pencarian Location SATUSEHAT", [
        'satusehatCode' => $result['httpCode'],
        'detail' => $result['data'] ?? $result['message'],
        'searchBy' => $searchBy
    ]);
}

// --------------------------------------------------
// 13. Proses Response FHIR
// --------------------------------------------------

$firstResponse = $result['data'];

$locations = [];
$pageCount = 1;
$maxPages = 10;
$nextUrl = null;
$total = 0;

// ----------------------------------------------
// A. Response berupa Resource Location langsung
// ----------------------------------------------

if ($searchBy === 'satusehatcode') {

    if (($firstResponse['resourceType'] ?? '') === 'Location') {

        $locations[] = $firstResponse;
        $total = 1;

    } elseif (($firstResponse['resourceType'] ?? '') === 'OperationOutcome') {

        // SATUSEHAT dapat mengembalikan OperationOutcome.
        sendResponse(502, "SATUSEHAT mengembalikan OperationOutcome", [
            'searchBy' => $searchBy,
            'detail' => $firstResponse
        ]);

    } else {

        sendResponse(502, "Response SATUSEHAT bukan Resource Location", [
            'data' => $firstResponse
        ]);
    }

// ----------------------------------------------
// B. Response berupa Bundle
// ----------------------------------------------

} else {

    if (($firstResponse['resourceType'] ?? '') !== 'Bundle') {

        sendResponse(502, "Response SATUSEHAT bukan FHIR Bundle", [
            'data' => $firstResponse
        ]);
    }

    $bundle = $firstResponse;

    $total = isset($bundle['total'])
        ? (int) $bundle['total']
        : 0;

    do {

        if (!empty($bundle['entry']) && is_array($bundle['entry'])) {

            foreach ($bundle['entry'] as $entry) {

                if (
                    isset($entry['resource']) &&
                    ($entry['resource']['resourceType'] ?? '') === 'Location'
                ) {

                    $locations[] = $entry['resource'];
                }
            }
        }

        // Cari URL halaman berikutnya

        $nextUrl = null;

        if (!empty($bundle['link']) && is_array($bundle['link'])) {

            foreach ($bundle['link'] as $link) {

                if (($link['relation'] ?? '') === 'next') {

                    $nextUrl = $link['url'] ?? null;
                    break;
                }
            }
        }

        if (!$nextUrl || $pageCount >= $maxPages) {
            break;
        }

        // Validasi host dan path pagination

        $nextHost = parse_url($nextUrl, PHP_URL_HOST);
        $baseHost = parse_url($endpoint, PHP_URL_HOST);

        $nextPath = parse_url($nextUrl, PHP_URL_PATH);
        $basePath = parse_url($endpoint, PHP_URL_PATH);

        if (
            !$nextHost ||
            !$baseHost ||
            strtolower($nextHost) !== strtolower($baseHost) ||
            $nextPath !== $basePath
        ) {

            error_log('[SearchPolyclinic] Invalid pagination URL');

            $nextUrl = null;
            break;
        }

        $nextResult = requestLocation($nextUrl, $accessToken);

        if ($nextResult['status'] !== 'success') {

            error_log(
                '[SearchPolyclinic] Pagination Error: ' .
                $nextResult['message']
            );

            $nextUrl = null;
            break;
        }

        $bundle = $nextResult['data'];

        if (($bundle['resourceType'] ?? '') !== 'Bundle') {

            error_log('[SearchPolyclinic] Pagination response is not Bundle');

            $nextUrl = null;
            break;
        }

        $pageCount++;

    } while ($nextUrl);
}

// --------------------------------------------------
// 14. Response Metadata
// --------------------------------------------------

$paginationLimited = (
    $searchBy !== 'satusehatcode' &&
    $pageCount >= $maxPages &&
    !empty($nextUrl)
);

$message = count($locations) > 0
    ? "Data Location berhasil ditemukan"
    : "Location tidak ditemukan di SATUSEHAT";

sendResponse(200, $message, [
    'searchBy' => $searchBy,
    'credentialName' => $credential['credentialName'],
    'organizationId' => $organizationId,

    'satuSehatCode' => $searchBy === 'satusehatcode'
        ? $satuSehatCode
        : null,

    'polyclinicCode' => $searchBy === 'polycliniccode'
        ? $polyclinicCode
        : null,

    'name' => $searchBy === 'name'
        ? $name
        : null,

    'total' => $total,
    'returned' => count($locations),
    'pagesRead' => $pageCount,
    'paginationLimited' => $paginationLimited,
    'data' => $locations
]);
