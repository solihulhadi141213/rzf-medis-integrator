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

    // Membatasi jumlah request update profile.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check("update_profile");

    // Endpoint hanya menerima metode PUT.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PUT') {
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

    // Membaca dan memvalidasi token aplikasi serta sesi akun.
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

    // Decode body JSON dan pastikan ketiga field profile tersedia.
    $raw = file_get_contents('php://input');
    $requestBody = decodeApiRequestBody($raw === false ? '' : $raw);
    if (!is_array($requestBody)) {
        http_response_code(400);
        echo json_encode(["response" => ["message" => "Invalid JSON request body", "code" => 400], "metadata" => []]);
        exit;
    }

    foreach (['name', 'phone', 'email'] as $field) {
        if (!array_key_exists($field, $requestBody) || !is_scalar($requestBody[$field])) {
            http_response_code(422);
            echo json_encode(["response" => ["message" => "The {$field} field is required", "code" => 422], "metadata" => []]);
            exit;
        }
    }

    // Validasi nama, email, dan nomor telepon sebelum query database.
    $name = trim((string) $requestBody['name']);
    $phone = trim((string) $requestBody['phone']);
    $email = trim((string) $requestBody['email']);

    if ($name === '' || mb_strlen($name) > 255) {
        http_response_code(422);
        echo json_encode(["response" => ["message" => "Name is required and must not exceed 255 characters", "code" => 422], "metadata" => []]);
        exit;
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 255) {
        http_response_code(422);
        echo json_encode(["response" => ["message" => "Email address is invalid", "code" => 422], "metadata" => []]);
        exit;
    }
    if ($phone !== '' && preg_match('/^[0-9]{1,15}$/', $phone) !== 1) {
        http_response_code(422);
        echo json_encode(["response" => ["message" => "Phone must contain no more than 15 digits", "code" => 422], "metadata" => []]);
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

        // Mengambil accountId dari account_token yang belum kedaluwarsa.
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

        // Pastikan email belum digunakan akun lain.
        $accountId = (int) $accountTokenData['accountId'];
        $stmt = $Conn->prepare("SELECT accountId FROM account WHERE email = :email AND accountId <> :accountId LIMIT 1");
        $stmt->execute([
            ':email' => $email,
            ':accountId' => $accountId
        ]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(["response" => ["message" => "Email address is already in use", "code" => 409], "metadata" => []]);
            exit;
        }

        // Perbarui hanya data profile milik account_token yang telah divalidasi.
        $datetimeNow = gmdate('Y-m-d H:i:s');
        $stmt = $Conn->prepare("UPDATE account
                                SET name = :name,
                                    phone = :phone,
                                    email = :email,
                                    updatedBy = :updatedBy,
                                    updatedDate = :updatedDate
                                WHERE accountId = :accountId");
        $stmt->execute([
            ':name' => $name,
            ':phone' => $phone === '' ? null : $phone,
            ':email' => $email,
            ':updatedBy' => $accountId,
            ':updatedDate' => $datetimeNow,
            ':accountId' => $accountId
        ]);

        if ($stmt->rowCount() === 0) {
            $stmt = $Conn->prepare("SELECT accountId FROM account WHERE accountId = :accountId LIMIT 1");
            $stmt->execute([':accountId' => $accountId]);
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(["response" => ["message" => "User profile was not found", "code" => 404], "metadata" => []]);
                exit;
            }
        }

        // Mengembalikan data profile terbaru tanpa data sensitif.
        http_response_code(200);
        echo json_encode([
            "response" => [
                "message" => "User profile updated successfully",
                "code" => 200
            ],
            "metadata" => [
                "accountId" => $accountId,
                "name" => $name,
                "phone" => $phone,
                "email" => $email,
                "updatedDate" => $datetimeNow
            ]
        ]);
    } catch (Throwable $e) {
        error_log('[UpdateProfile] ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(["response" => ["message" => "Internal Server Error", "code" => 500], "metadata" => []]);
    }
