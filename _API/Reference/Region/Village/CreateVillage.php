<?php
    // Menyiapkan header JSON, kebijakan cache, dan zona waktu UTC.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    // Memuat koneksi database, helper request, dan pembatas request.
    include '../../../../_Config/Connection.php';
    include '../../../../_Config/Helper.php';
    require '../../../../_Config/RateLimiter.php';

    // Menerapkan batas jumlah request untuk endpoint create village.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check('create_village');

    // Memastikan endpoint dipanggil dengan metode POST.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }
    // Mengambil token aplikasi dan sesi akun dari header.
    $apiToken = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');
    if ($apiToken === '' || $accountToken === '') {
        http_response_code(401);
        echo json_encode(['response' => ['message' => $apiToken === '' ? 'Application token is required' : 'Account session token is required', 'code' => 401], 'metadata' => []]);
        exit;
    }

    // Mengambil districtId dari query parameter dan memastikan formatnya valid.
    $districtId = filter_input(INPUT_GET, 'districtId', FILTER_VALIDATE_INT);
    if ($districtId === false || $districtId === null || $districtId <= 0) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'A valid districtId parameter is required', 'code' => 422], 'metadata' => []]);
        exit;
    }
    // Membaca dan mendekode body JSON request.
    $raw = file_get_contents('php://input');
    $requestBody = decodeApiRequestBody($raw === false ? '' : $raw);
    if (!is_array($requestBody)) {
        http_response_code(400);
        echo json_encode(['response' => ['message' => 'Invalid JSON request body', 'code' => 400], 'metadata' => []]);
        exit;
    }
    // Memastikan nama village dan kode BPS tersedia di body.
    foreach (['name', 'bps'] as $field) {
        if (!array_key_exists($field, $requestBody) || $requestBody[$field] === '' || $requestBody[$field] === null) {
            http_response_code(422);
            echo json_encode(['response' => ['message' => "The {$field} field is required", 'code' => 422], 'metadata' => []]);
            exit;
        }
    }

    // Menormalisasi kolom dan memvalidasi oldCode opsional.
    $name = is_string($requestBody['name']) ? trim($requestBody['name']) : '';
    $bps = is_string($requestBody['bps']) ? trim($requestBody['bps']) : '';
    $oldCode = null;
    if (isset($requestBody['oldCode']) && $requestBody['oldCode'] !== '') {
        if (!is_string($requestBody['oldCode']) && !is_numeric($requestBody['oldCode'])) {
            http_response_code(422);
            echo json_encode(['response' => ['message' => 'oldCode must be a string or integer', 'code' => 422], 'metadata' => []]);
            exit;
        }
        $oldCode = trim((string) $requestBody['oldCode']);
    }
    // Menolak nama atau kode BPS kosong dan nilai yang melebihi kapasitas kolom.
    if ($name === '' || $bps === '') {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'The name and bps fields must be non-empty strings', 'code' => 422], 'metadata' => []]);
        exit;
    }
    if (mb_strlen($name) > 225 || mb_strlen($bps) > 20 || ($oldCode !== null && mb_strlen($oldCode) > 20)) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'One or more fields exceed the allowed length', 'code' => 422], 'metadata' => []]);
        exit;
    }

    try {
        // Memvalidasi token aplikasi dan memastikan masa berlakunya belum habis.
        $stmt = $Conn->prepare('SELECT datetime_expired FROM api_token WHERE token = :token LIMIT 1');
        $stmt->execute([':token' => $apiToken]);
        $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        $nowUtc = gmdate('Y-m-d H:i:s');
        if (!$tokenData || $tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Application token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }
        // Memvalidasi sesi akun berdasarkan account_token yang belum kedaluwarsa.
        $stmt = $Conn->prepare('SELECT accountId FROM account_token WHERE account_token = :account_token AND datetime_expired >= :nowUtc LIMIT 1');
        $stmt->execute([':account_token' => $accountToken, ':nowUtc' => $nowUtc]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Account session token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }

        // Memastikan district induk tersedia sebelum village ditambahkan.
        $stmt = $Conn->prepare('SELECT districtId FROM region_district WHERE districtId = :districtId LIMIT 1');
        $stmt->execute([':districtId' => $districtId]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'District was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }
        // Menolak nama dalam district atau kode BPS yang sudah terdaftar.
        $stmt = $Conn->prepare('SELECT villageId FROM region_village WHERE name = :name AND districtId = :districtId LIMIT 1');
        $stmt->execute([':name' => $name, ':districtId' => $districtId]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'A village with this name already exists in the district', 'code' => 409], 'metadata' => []]);
            exit;
        }
        $stmt = $Conn->prepare('SELECT villageId FROM region_village WHERE bps = :bps LIMIT 1');
        $stmt->execute([':bps' => $bps]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'A village with this bps code already exists', 'code' => 409], 'metadata' => []]);
            exit;
        }

        // Menyimpan data village; database membuat villageId secara otomatis.
        $stmt = $Conn->prepare('INSERT INTO region_village (name, oldCode, bps, districtId) VALUES (:name, :oldCode, :bps, :districtId)');
        $stmt->execute([':name' => $name, ':oldCode' => $oldCode, ':bps' => $bps, ':districtId' => $districtId]);
        $villageId = $Conn->lastInsertId();
        // Mengembalikan data village yang baru dibuat.
        http_response_code(201);
        echo json_encode([
            'response' => ['message' => 'Village created successfully', 'code' => 201],
            'metadata' => ['villageId' => $villageId, 'name' => $name, 'oldCode' => $oldCode, 'bps' => $bps, 'districtId' => (int) $districtId, 'created_at' => gmdate('Y-m-d H:i:s')]
        ]);
    } catch (Throwable $e) {
        // Mencatat error untuk pemeliharaan dan menyembunyikan detail internal dari client.
        error_log('[CreateVillage] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
