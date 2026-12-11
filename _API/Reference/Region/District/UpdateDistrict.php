<?php
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    include '../../../../_Config/Connection.php';
    include '../../../../_Config/Helper.php';
    require '../../../../_Config/RateLimiter.php';

    $Limiter = new RateLimiter($Conn);
    $Limiter->check('update_district');

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PUT') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }

    $districtId = filter_input(INPUT_GET, 'districtId', FILTER_VALIDATE_INT);
    if ($districtId === false || $districtId === null || $districtId <= 0) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'A valid districtId parameter is required', 'code' => 422], 'metadata' => []]);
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
    if (mb_strlen($name) > 31 || mb_strlen($bps) > 7) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'The name or bps field exceeds the allowed length', 'code' => 422], 'metadata' => []]);
        exit;
    }
    $hasOldCode = array_key_exists('oldCode', $requestBody);
    $oldCode = null;
    if ($hasOldCode && $requestBody['oldCode'] !== null && $requestBody['oldCode'] !== '') {
        $oldCode = filter_var($requestBody['oldCode'], FILTER_VALIDATE_INT);
        if ($oldCode === false) {
            http_response_code(422);
            echo json_encode(['response' => ['message' => 'oldCode must be an integer', 'code' => 422], 'metadata' => []]);
            exit;
        }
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

        $stmt = $Conn->prepare('SELECT name, bps, oldCode, cityId FROM region_district WHERE districtId = :districtId LIMIT 1');
        $stmt->execute([':districtId' => $districtId]);
        $district = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$district) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'District was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }
        if (!$hasOldCode) {
            $oldCode = $district['oldCode'];
        }

        $stmt = $Conn->prepare('SELECT districtId FROM region_district WHERE name = :name AND cityId = :cityId AND districtId <> :districtId LIMIT 1');
        $stmt->execute([':name' => $name, ':cityId' => $district['cityId'], ':districtId' => $districtId]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'A district with this name already exists in the city', 'code' => 409], 'metadata' => []]);
            exit;
        }
        $stmt = $Conn->prepare('SELECT districtId FROM region_district WHERE bps = :bps AND districtId <> :districtId LIMIT 1');
        $stmt->execute([':bps' => $bps, ':districtId' => $districtId]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'A district with this bps code already exists', 'code' => 409], 'metadata' => []]);
            exit;
        }

        $stmt = $Conn->prepare('UPDATE region_district SET name = :name, oldCode = :oldCode, bps = :bps WHERE districtId = :districtId');
        $stmt->execute([':name' => $name, ':oldCode' => $oldCode, ':bps' => $bps, ':districtId' => $districtId]);

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'District updated successfully', 'code' => 200],
            'metadata' => ['districtId' => (int) $districtId, 'name' => $name, 'oldCode' => $oldCode, 'bps' => $bps, 'cityId' => (int) $district['cityId'], 'updated_at' => gmdate('Y-m-d H:i:s')]
        ]);
    } catch (Throwable $e) {
        error_log('[UpdateDistrict] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }