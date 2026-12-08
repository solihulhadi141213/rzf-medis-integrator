<?php
    // Header response API dan zona waktu database.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header("Cache-Control: no-store, no-cache, must-revalidate");
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    // Memuat koneksi, helper terpusat termasuk CORS, dan pembatas request.
    include "../../_Config/Connection.php";
    include "../../_Config/Helper.php";
    require "../../_Config/RateLimiter.php";

    // Membatasi jumlah request detail profile.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check("detail_profile");

    // Endpoint hanya menerima metode GET.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        http_response_code(405);
        echo json_encode([
            "response" => [
                "message" => "Request method is not allowed",
                "code" => 405
            ],
            "metadata" => []
        ]);
        exit;
    }

    // Membaca token aplikasi dan sesi akun dari header request.
    $apiToken = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');
    if (empty($apiToken) || empty($accountToken)) {
        http_response_code(401);
        echo json_encode([
            "response" => [
                "message" => empty($apiToken) ? "Application token is required" : "Account session token is required",
                "code" => 401
            ],
            "metadata" => []
        ]);
        exit;
    }

    try {
        // Memastikan token aplikasi terdaftar dan belum kedaluwarsa.
        $stmt = $Conn->prepare("SELECT t.datetime_expired
                                FROM api_token t
                                INNER JOIN api_key k ON k.id_api_key = t.id_api_key
                                WHERE t.token = :token
                                LIMIT 1");
        $stmt->execute([':token' => $apiToken]);
        $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$tokenData) {
            http_response_code(401);
            echo json_encode(["response" => ["message" => "Application token is invalid", "code" => 401], "metadata" => []]);
            exit;
        }

        $nowUtc = gmdate('Y-m-d H:i:s');
        if ($tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(["response" => ["message" => "Application token has expired", "code" => 401], "metadata" => []]);
            exit;
        }

        // Mengambil accountId hanya dari sesi akun yang masih aktif.
        $stmt = $Conn->prepare("SELECT accountId
                                FROM account_token
                                WHERE account_token = :account_token
                                AND datetime_expired >= :nowUtc
                                LIMIT 1");
        $stmt->execute([
            ':account_token' => $accountToken,
            ':nowUtc' => $nowUtc
        ]);
        $accountTokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$accountTokenData || (int) $accountTokenData['accountId'] <= 0) {
            http_response_code(401);
            echo json_encode(["response" => ["message" => "Account session token is invalid or expired", "code" => 401], "metadata" => []]);
            exit;
        }

        // Mengambil informasi profile akun pemilik sesi tanpa menyertakan password.
        $stmt = $Conn->prepare("SELECT accountId, id_account_level, photo, name, email, phone, status, createdDate, updatedDate
                                FROM account
                                WHERE accountId = :accountId
                                LIMIT 1");
        $stmt->execute([':accountId' => (int) $accountTokenData['accountId']]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$profile) {
            http_response_code(404);
            echo json_encode(["response" => ["message" => "User profile was not found", "code" => 404], "metadata" => []]);
            exit;
        }

        // Mengirimkan profile akun sesuai sesi yang telah divalidasi.
        http_response_code(200);
        echo json_encode([
            "response" => [
                "message" => "User profile retrieved successfully",
                "code" => 200
            ],
            "metadata" => $profile
        ]);
    } catch (Exception $e) {
        error_log('[DetailProfile] ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            "response" => [
                "message" => "Internal Server Error",
                "code" => 500
            ],
            "metadata" => []
        ]);
    }
