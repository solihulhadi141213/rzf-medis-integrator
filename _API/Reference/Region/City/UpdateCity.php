<?php
    // Menetapkan header response API dan zona waktu.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    // Memuat koneksi, helper, dan pembatas request.
    include '../../../../_Config/Connection.php';
    include '../../../../_Config/Helper.php';
    require '../../../../_Config/RateLimiter.php';

    $Limiter = new RateLimiter($Conn);
    $Limiter->check('update_city');

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PUT') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }

    $cityId = filter_input(INPUT_GET, 'cityId', FILTER_VALIDATE_INT);
    if ($cityId === false || $cityId === null || $cityId <= 0) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'A valid cityId parameter is required', 'code' => 422], 'metadata' => []]);
        exit;
    }

    $apiToken = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');
    if ($apiToken === '' || $accountToken === '') {
        http_response_code(401);
        echo json_encode(['response' => ['message' => $apiToken === '' ? 'Application token is required' : 'Account session token is required', 'code' => 401], 'metadata' => []]);
        exit;
    }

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

    $name = trim($requestBody['name']);
    $bps = trim($requestBody['bps']);
    $oldCode = array_key_exists('oldCode', $requestBody) && is_string($requestBody['oldCode']) ? trim($requestBody['oldCode']) : null;
    if (mb_strlen($name) > 35 || mb_strlen($bps) > 8 || ($oldCode !== null && mb_strlen($oldCode) > 9)) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'One or more fields exceed the allowed length', 'code' => 422], 'metadata' => []]);
        exit;
    }

    try {
        $stmt = $Conn->prepare('SELECT datetime_expired FROM api_token WHERE token = :token LIMIT 1');
        $stmt->execute([':token' => $apiToken]);
        $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        $nowUtc = gmdate('Y-m-d H:i:s');
        if (!$tokenData || $tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Application token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }

        $stmt = $Conn->prepare('SELECT accountId FROM account_token WHERE account_token = :account_token AND datetime_expired >= :nowUtc LIMIT 1');
        $stmt->execute([':account_token' => $accountToken, ':nowUtc' => $nowUtc]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Account session token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }

        $stmt = $Conn->prepare('SELECT name, bps, oldCode, provinceId FROM region_city WHERE cityId = :cityId LIMIT 1');
        $stmt->execute([':cityId' => $cityId]);
        $city = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$city) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'City was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }
        if (!array_key_exists('oldCode', $requestBody)) {
            $oldCode = $city['oldCode'];
        }

        $stmt = $Conn->prepare('SELECT cityId FROM region_city WHERE name = :name AND provinceId = :provinceId AND cityId <> :cityId LIMIT 1');
        $stmt->execute([':name' => $name, ':provinceId' => $city['provinceId'], ':cityId' => $cityId]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'A city with this name already exists in the province', 'code' => 409], 'metadata' => []]);
            exit;
        }

        $stmt = $Conn->prepare('SELECT cityId FROM region_city WHERE bps = :bps AND cityId <> :cityId LIMIT 1');
        $stmt->execute([':bps' => $bps, ':cityId' => $cityId]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'A city with this bps code already exists', 'code' => 409], 'metadata' => []]);
            exit;
        }

        $stmt = $Conn->prepare('UPDATE region_city SET name = :name, oldCode = :oldCode, bps = :bps WHERE cityId = :cityId');
        $stmt->execute([':name' => $name, ':oldCode' => $oldCode, ':bps' => $bps, ':cityId' => $cityId]);

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'City updated successfully', 'code' => 200],
            'metadata' => ['cityId' => (int) $cityId, 'name' => $name, 'oldCode' => $oldCode, 'bps' => $bps, 'provinceId' => (int) $city['provinceId'], 'updated_at' => gmdate('Y-m-d H:i:s')]
        ]);
    } catch (Throwable $e) {
        error_log('[UpdateCity] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
