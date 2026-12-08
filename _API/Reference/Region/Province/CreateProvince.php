<?php
    // Menetapkan header response API dan zona waktu database.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    // Memuat koneksi, helper CORS, dan pembatas request.
    include '../../../../_Config/Connection.php';
    include '../../../../_Config/Helper.php';
    require '../../../../_Config/RateLimiter.php';

    $Limiter = new RateLimiter($Conn);
    $Limiter->check('create_province');

    // Endpoint ini hanya menerima metode POST.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }

    // Membaca token aplikasi dan sesi akun.
    $apiToken = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');
    if ($apiToken === '' || $accountToken === '') {
        http_response_code(401);
        echo json_encode(['response' => ['message' => $apiToken === '' ? 'Application token is required' : 'Account session token is required', 'code' => 401], 'metadata' => []]);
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
    foreach (['name', 'bps'] as $field) {
        if (!isset($requestBody[$field]) || !is_string($requestBody[$field]) || trim($requestBody[$field]) === '') {
            http_response_code(422);
            echo json_encode(['response' => ['message' => "The {$field} field is required", 'code' => 422], 'metadata' => []]);
            exit;
        }
    }

    // Menyiapkan nilai dan memvalidasi panjang kolom.
    $name = trim($requestBody['name']);
    $bps = trim($requestBody['bps']);
    if (mb_strlen($name) > 50) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'The name field must not exceed 50 characters', 'code' => 422], 'metadata' => []]);
        exit;
    }
    if (mb_strlen($bps) > 11) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'The bps field must not exceed 11 characters', 'code' => 422], 'metadata' => []]);
        exit;
    }

    try {
        // Memastikan token aplikasi dan sesi akun masih berlaku.
        $stmt = $Conn->prepare("SELECT t.datetime_expired
                                FROM api_token t
                                INNER JOIN api_key k ON k.id_api_key = t.id_api_key
                                WHERE t.token = :token
                                LIMIT 1");
        $stmt->execute([':token' => $apiToken]);
        $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        $nowUtc = gmdate('Y-m-d H:i:s');
        if (!$tokenData || $tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Application token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }

        $stmt = $Conn->prepare("SELECT accountId
                                FROM account_token
                                WHERE account_token = :account_token
                                AND datetime_expired >= :nowUtc
                                LIMIT 1");
        $stmt->execute([':account_token' => $accountToken, ':nowUtc' => $nowUtc]);
        $sessionData = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sessionData) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Account session token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }
        // Menolak nama provinsi atau kode BPS yang sudah terdaftar.
        $stmt = $Conn->prepare('SELECT provinceId FROM region_province WHERE name = :name LIMIT 1');
        $stmt->execute([':name' => $name]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'A province with this name already exists', 'code' => 409], 'metadata' => []]);
            exit;
        }
        $stmt = $Conn->prepare('SELECT provinceId FROM region_province WHERE bps = :bps LIMIT 1');
        $stmt->execute([':bps' => $bps]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'A province with this bps code already exists', 'code' => 409], 'metadata' => []]);
            exit;
        }

        // Menyimpan data provinsi baru.
        $stmt = $Conn->prepare('INSERT INTO region_province (name, bps) VALUES (:name, :bps)');
        $stmt->execute([':name' => $name, ':bps' => $bps]);
        $provinceId = (int) $Conn->lastInsertId();

        http_response_code(201);
        echo json_encode([
            'response' => ['message' => 'Province created successfully', 'code' => 201],
            'metadata' => ['provinceId' => $provinceId, 'name' => $name, 'bps' => $bps, 'created_at' => gmdate('Y-m-d H:i:s')]
        ]);
    } catch (Throwable $e) {
        error_log('[CreateProvince] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
