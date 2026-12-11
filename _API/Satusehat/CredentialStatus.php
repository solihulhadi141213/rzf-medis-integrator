<?php
    // Response Header
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header("Cache-Control: no-store, no-cache, must-revalidate");
    header('Pragma: no-cache');

    // Set Time Zone
    date_default_timezone_set('UTC');

    // Include-Require Resource
    include "../../_Config/Connection.php";
    include "../../_Config/Helper.php";
    require "../../_Config/RateLimiter.php";

    // Limiter
    $Limiter = new RateLimiter($Conn);
    $Limiter->check("Status Credential Satusehat");

    // Validate Method
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode([
            "response" => [
                "message" => "Metode request tidak diizinkan",
                "code" => 405
            ],
            "metadata" => []
        ]);
        exit;
    }

    // Menangkap data dari header (token dan account_token)
    $apiToken     = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');

    // Validasi token dan account_token
    if (empty($apiToken)) {
        http_response_code(401);
        echo json_encode(["response" => ["message" => "Token Kredensial Aplikasi Tidak Boleh Kosong", "code" => 401], "metadata" => []]);
        exit;
    }
    if (empty($accountToken)) {
        http_response_code(401);
        echo json_encode(["response" => ["message" => "Token Sesi Akses Tidak Boleh Kosong", "code" => 401], "metadata" => []]);
        exit;
    }

    $credentialId = filter_input(INPUT_GET, 'credentialId', FILTER_VALIDATE_INT);
    if ($credentialId === false || $credentialId === null || $credentialId <= 0) {
        http_response_code(422);
        echo json_encode(["response" => ["message" => "credentialId tidak valid", "code" => 422], "metadata" => []]);
        exit;
    }

    try {
        $stmt = $Conn->prepare("SELECT t.*, k.client_id, k.api_name, k.id_api_key FROM api_token t JOIN api_key k ON t.id_api_key = k.id_api_key WHERE t.token = :token LIMIT 1");
        $stmt->execute([':token' => $apiToken]);
        $tokenData = $stmt->fetch();
        if (!$tokenData) {
            http_response_code(401);
            echo json_encode(["response" => ["message" => "Token tidak valid", "code" => 401], "metadata" => []]);
            exit;
        }

        $nowUtc = gmdate('Y-m-d H:i:s');
        if ($tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(["response" => ["message" => "Token sudah kedaluwarsa", "code" => 401], "metadata" => []]);
            exit;
        }

        $stmt = $Conn->prepare("SELECT accountId FROM account_token WHERE account_token = :account_token AND datetime_expired >= :nowUtc LIMIT 1");
        $stmt->execute([':account_token' => $accountToken, ':nowUtc' => $nowUtc]);
        $accountTokenData = $stmt->fetch();
        if (!$accountTokenData) {
            http_response_code(401);
            echo json_encode(["response" => ["message" => "account_token tidak valid", "code" => 401], "metadata" => []]);
            exit;
        }

        $accountId = (int) $accountTokenData['accountId'];
        if ($accountId <= 0) {
            http_response_code(401);
            echo json_encode(["response" => ["message" => "account_token tidak valid", "code" => 401], "metadata" => []]);
            exit;
        }

        $stmt = $Conn->prepare("SELECT id_service_feature FROM service_feature WHERE feature_name = :feature_name LIMIT 1");
        $stmt->execute([':feature_name' => 'Status Credential Satusehat']);
        $feature = $stmt->fetch();
        if (!$feature) {
            http_response_code(403);
            echo json_encode(["response" => ["message" => "Fitur Status Credential Satusehat tidak ditemukan", "code" => 403], "metadata" => []]);
            exit;
        }

        $id_service_feature = $feature['id_service_feature'];
        if (!ValidatePermission($Conn, $accountId, $id_service_feature)) {
            http_response_code(403);
            echo json_encode(["response" => ["message" => "Tidak memiliki izin untuk melihat status SATUSEHAT", "code" => 403], "metadata" => []]);
            exit;
        }

        $credentialStmt = $Conn->prepare("SELECT credentialId FROM satusehat WHERE credentialId = :credentialId LIMIT 1");
        $credentialStmt->execute([':credentialId' => $credentialId]);
        if (!$credentialStmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(404);
            echo json_encode(["response" => ["message" => "Credential SATUSEHAT tidak ditemukan", "code" => 404], "metadata" => []]);
            exit;
        }

        $credentialStmt = $Conn->prepare("SELECT credentialId, credentialName, baseUrl, organizationId, status, tokenExpired, createdDate, updatedDate FROM satusehat WHERE credentialId = :credentialId LIMIT 1");
        $credentialStmt->execute([':credentialId' => $credentialId]);
        $credentialData = $credentialStmt->fetch(PDO::FETCH_ASSOC);

        $connectionResult = generateTokenSatusehat($Conn, (int) $credentialId);

        // Perbarui metadata credential setelah helper menyimpan token terbaru.
        $credentialStmt = $Conn->prepare("SELECT credentialId, credentialName, baseUrl, organizationId, status, tokenExpired, createdDate, updatedDate FROM satusehat WHERE credentialId = :credentialId LIMIT 1");
        $credentialStmt->execute([':credentialId' => $credentialId]);
        $credentialData = $credentialStmt->fetch(PDO::FETCH_ASSOC);

        // Jangan mengirim token akses atau rahasia credential pada response.
        unset($connectionResult['token']);

        if ($connectionResult['status'] === 'success') {
            http_response_code(200);
            echo json_encode([
                "response" => [
                    "message" => "Status koneksi SATUSEHAT berhasil diperoleh",
                    "code" => 200
                ],
                "metadata" => [
                    "credential" => $credentialData,
                    "connection" => $connectionResult
                ]
            ]);
        } else {
            http_response_code(502);
            echo json_encode([
                "response" => [
                    "message" => "Gagal menguji koneksi SATUSEHAT",
                    "code" => 502
                ],
                "metadata" => [
                    "credential" => $credentialData,
                    "connection" => $connectionResult
                ]
            ]);
        }
    } catch (Exception $e) {
        error_log('[CredentialStatus] ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(["response" => ["message" => "Internal Server Error", "code" => 500], "metadata" => []]);
    }
?>
