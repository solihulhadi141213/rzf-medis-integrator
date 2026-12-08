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

    // Membatasi jumlah request perubahan password profile.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check("update_profile_password");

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

    // Decode JSON body dan pastikan kedua password tersedia.
    $raw = file_get_contents('php://input');
    $requestBody = decodeApiRequestBody($raw === false ? '' : $raw);
    if (!is_array($requestBody)) {
        http_response_code(400);
        echo json_encode(["response" => ["message" => "Invalid JSON request body", "code" => 400], "metadata" => []]);
        exit;
    }

    foreach (['password_1', 'password_2'] as $field) {
        if (!isset($requestBody[$field]) || !is_scalar($requestBody[$field]) || trim((string) $requestBody[$field]) === '') {
            http_response_code(422);
            echo json_encode(["response" => ["message" => "The {$field} field is required", "code" => 422], "metadata" => []]);
            exit;
        }
    }

    // Validasi kesamaan dan format password sesuai aturan update password akun.
    $password1 = trim((string) $requestBody['password_1']);
    $password2 = trim((string) $requestBody['password_2']);
    if ($password1 !== $password2) {
        http_response_code(422);
        echo json_encode(["response" => ["message" => "password_1 and password_2 must match", "code" => 422], "metadata" => []]);
        exit;
    }
    if (strlen($password1) < 5 || strlen($password1) > 20 || preg_match('/^[A-Za-z0-9]+$/', $password1) !== 1) {
        http_response_code(422);
        echo json_encode(["response" => ["message" => "Password must contain 5 to 20 letters or numbers", "code" => 422], "metadata" => []]);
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

        // Mengambil accountId dari sesi akun yang belum kedaluwarsa.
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

        // Mengambil identitas akun dari sesi yang telah divalidasi.
        $accountId = (int) $accountTokenData['accountId'];
        // Pastikan akun pemilik sesi masih tersedia sebelum mengubah password.
        $stmt = $Conn->prepare("SELECT accountId FROM account WHERE accountId = :accountId LIMIT 1");
        $stmt->execute([':accountId' => $accountId]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(404);
            echo json_encode(["response" => ["message" => "User account was not found", "code" => 404], "metadata" => []]);
            exit;
        }

        // Simpan hash password baru hanya untuk akun dari sesi tervalidasi.
        $datetimeNow = gmdate('Y-m-d H:i:s');
        $passwordHash = password_hash($password1, PASSWORD_DEFAULT);
        $stmt = $Conn->prepare("UPDATE account
                                SET password = :password,
                                    updatedBy = :updatedBy,
                                    updatedDate = :updatedDate
                                WHERE accountId = :accountId");
        $stmt->execute([
            ':password' => $passwordHash,
            ':updatedBy' => $accountId,
            ':updatedDate' => $datetimeNow,
            ':accountId' => $accountId
        ]);

        // Mengirim konfirmasi tanpa menyertakan password atau hash.
        http_response_code(200);
        echo json_encode([
            "response" => [
                "message" => "Password updated successfully",
                "code" => 200
            ],
            "metadata" => [
                "accountId" => $accountId,
                "updatedDate" => $datetimeNow
            ]
        ]);
    } catch (Throwable $e) {
        error_log('[UpdateProfilePassword] ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(["response" => ["message" => "Internal Server Error", "code" => 500], "metadata" => []]);
    }
