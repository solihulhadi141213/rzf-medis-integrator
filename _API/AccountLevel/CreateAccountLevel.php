<?php
    // Menetapkan header response API dan zona waktu database.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    // Memuat koneksi, helper terpusat termasuk CORS, dan pembatas request.
    include '../../_Config/Connection.php';
    include '../../_Config/Helper.php';
    require '../../_Config/RateLimiter.php';

    // Membatasi jumlah request pembuatan level akun.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check('create_account_level');

    // Endpoint ini hanya menerima metode POST.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }

    // Mengambil token aplikasi dan sesi akun dari header.
    $apiToken = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');
    if (empty($apiToken) || empty($accountToken)) {
        http_response_code(401);
        echo json_encode([
            'response' => [
                'message' => empty($apiToken) ? 'Application token is required' : 'Account session token is required',
                'code' => 401
            ],
            'metadata' => []
        ]);
        exit;
    }

    // Membaca dan memvalidasi body JSON.
    $raw = file_get_contents('php://input');
    $requestBody = decodeApiRequestBody($raw === false ? '' : $raw);
    if (!is_array($requestBody)) {
        http_response_code(400);
        echo json_encode(['response' => ['message' => 'Invalid JSON request body', 'code' => 400], 'metadata' => []]);
        exit;
    }

    foreach (['level_name', 'level_description'] as $field) {
        if (!isset($requestBody[$field]) || !is_string($requestBody[$field]) || trim($requestBody[$field]) === '') {
            http_response_code(422);
            echo json_encode(['response' => ['message' => "The {$field} field is required", 'code' => 422], 'metadata' => []]);
            exit;
        }
    }

    // Menyiapkan nilai level dan memastikan sesuai batas kolom database.
    $levelName = trim($requestBody['level_name']);
    $levelDescription = trim($requestBody['level_description']);
    if (mb_strlen($levelName) > 255) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'The level_name field must not exceed 255 characters', 'code' => 422], 'metadata' => []]);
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
            echo json_encode(['response' => ['message' => 'Application token is invalid', 'code' => 401], 'metadata' => []]);
            exit;
        }

        $nowUtc = gmdate('Y-m-d H:i:s');
        if ($tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Application token has expired', 'code' => 401], 'metadata' => []]);
            exit;
        }

        // Mengambil accountId dari sesi account_token yang masih berlaku.
        $stmt = $Conn->prepare("SELECT accountId
                                FROM account_token
                                WHERE account_token = :account_token
                                AND datetime_expired >= :nowUtc
                                LIMIT 1");
        $stmt->execute([':account_token' => $accountToken, ':nowUtc' => $nowUtc]);
        $accountTokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$accountTokenData || (int) $accountTokenData['accountId'] <= 0) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Account session token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }
        $accountId = (int) $accountTokenData['accountId'];

        // Memastikan akun memiliki izin fitur Create Account Level.
        $stmt = $Conn->prepare("SELECT id_service_feature
                                FROM service_feature
                                WHERE feature_name = :feature_name
                                LIMIT 1");
        $stmt->execute([':feature_name' => 'Create Account Level']);
        $feature = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$feature) {
            http_response_code(403);
            echo json_encode(['response' => ['message' => 'Create Account Level feature is not configured', 'code' => 403], 'metadata' => []]);
            exit;
        }
        if (!ValidatePermission($Conn, $accountId, (string) $feature['id_service_feature'])) {
            http_response_code(403);
            echo json_encode(['response' => ['message' => 'You do not have permission to create an account level', 'code' => 403], 'metadata' => []]);
            exit;
        }

        // Mencegah nama level yang sama agar daftar level tetap jelas.
        $stmt = $Conn->prepare('SELECT id_account_level FROM account_level WHERE level_name = :level_name LIMIT 1');
        $stmt->execute([':level_name' => $levelName]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'An account level with this name already exists', 'code' => 409], 'metadata' => []]);
            exit;
        }

        // Menyimpan level akun baru.
        $stmt = $Conn->prepare('INSERT INTO account_level (level_name, level_description) VALUES (:level_name, :level_description)');
        $stmt->execute([
            ':level_name' => $levelName,
            ':level_description' => $levelDescription
        ]);
        $accountLevelId = (int) $Conn->lastInsertId();

        http_response_code(201);
        echo json_encode([
            'response' => ['message' => 'Account level created successfully', 'code' => 201],
            'metadata' => [
                'id_account_level' => $accountLevelId,
                'level_name' => $levelName,
                'level_description' => $levelDescription,
                'created_at' => gmdate('Y-m-d H:i:s')
            ]
        ]);
    } catch (Throwable $e) {
        error_log('[CreateAccountLevel] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
