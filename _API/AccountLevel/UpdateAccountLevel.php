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

    // Membatasi jumlah request pembaruan level akun.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check('update_account_level');

    // Endpoint ini hanya menerima metode PUT.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PUT') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }

    // Membaca id_account_level dari query string.
    $accountLevelId = filter_input(INPUT_GET, 'id_account_level', FILTER_VALIDATE_INT);
    if ($accountLevelId === false || $accountLevelId === null || $accountLevelId <= 0) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'A valid id_account_level parameter is required', 'code' => 422], 'metadata' => []]);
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

    // Menyiapkan nilai level dan memastikan nama sesuai batas kolom database.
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

        // Memeriksa izin fitur Update Account Level pada kategori Account Level.
        $stmt = $Conn->prepare("SELECT id_service_feature
                                FROM service_feature
                                WHERE feature_name = :feature_name
                                AND feature_category = :feature_category
                                LIMIT 1");
        $stmt->execute([
            ':feature_name' => 'Update Account Level',
            ':feature_category' => 'Account Level'
        ]);
        $feature = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$feature) {
            http_response_code(403);
            echo json_encode(['response' => ['message' => 'Update Account Level feature is not configured', 'code' => 403], 'metadata' => []]);
            exit;
        }
        if (!ValidatePermission($Conn, $accountId, (string) $feature['id_service_feature'])) {
            http_response_code(403);
            echo json_encode(['response' => ['message' => 'You do not have permission to update an account level', 'code' => 403], 'metadata' => []]);
            exit;
        }

        // Memastikan level tujuan tersedia sebelum melakukan pembaruan.
        $stmt = $Conn->prepare('SELECT id_account_level FROM account_level WHERE id_account_level = :id_account_level LIMIT 1');
        $stmt->execute([':id_account_level' => $accountLevelId]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'Account level was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }

        // Menolak nama level yang sudah digunakan oleh level lain.
        $stmt = $Conn->prepare("SELECT id_account_level
                                FROM account_level
                                WHERE level_name = :level_name
                                AND id_account_level <> :id_account_level
                                LIMIT 1");
        $stmt->execute([
            ':level_name' => $levelName,
            ':id_account_level' => $accountLevelId
        ]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'An account level with this name already exists', 'code' => 409], 'metadata' => []]);
            exit;
        }

        // Memperbarui nama dan deskripsi level akun.
        $stmt = $Conn->prepare("UPDATE account_level
                                SET level_name = :level_name,
                                    level_description = :level_description
                                WHERE id_account_level = :id_account_level");
        $stmt->execute([
            ':level_name' => $levelName,
            ':level_description' => $levelDescription,
            ':id_account_level' => $accountLevelId
        ]);

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Account level updated successfully', 'code' => 200],
            'metadata' => [
                'id_account_level' => $accountLevelId,
                'level_name' => $levelName,
                'level_description' => $levelDescription,
                'updated_at' => gmdate('Y-m-d H:i:s')
            ]
        ]);
    } catch (Throwable $e) {
        error_log('[UpdateAccountLevel] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
