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

    // Menerapkan batas jumlah request untuk endpoint update village.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check('update_village');

    // Memastikan endpoint dipanggil dengan metode PUT.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PUT') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }
    // Membaca villageId dari query parameter dan memvalidasi rentang BIGINT UNSIGNED.
    $villageId = isset($_GET['villageId']) ? trim((string) $_GET['villageId']) : '';
    if (!preg_match('/^[1-9][0-9]{0,19}$/', $villageId)
        || (strlen($villageId) === 20 && strcmp($villageId, '18446744073709551615') > 0)) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'A valid villageId parameter is required', 'code' => 422], 'metadata' => []]);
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

    // Membaca body JSON yang berisi nilai village yang akan diperbarui.
    $raw = file_get_contents('php://input');
    $requestBody = decodeApiRequestBody($raw === false ? '' : $raw);
    if (!is_array($requestBody)) {
        http_response_code(400);
        echo json_encode(['response' => ['message' => 'Invalid JSON request body', 'code' => 400], 'metadata' => []]);
        exit;
    }
    // Memastikan nama dan kode BPS wajib tersedia.
    foreach (['name', 'bps'] as $field) {
        if (!isset($requestBody[$field]) || !is_string($requestBody[$field]) || trim($requestBody[$field]) === '') {
            http_response_code(422);
            echo json_encode(['response' => ['message' => "The {$field} field is required", 'code' => 422], 'metadata' => []]);
            exit;
        }
    }
    // Menormalisasi nilai input dan memeriksa panjang kolom.
    $name = trim($requestBody['name']);
    $bps = trim($requestBody['bps']);
    if (mb_strlen($name) > 225 || mb_strlen($bps) > 20) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'The name or bps field exceeds the allowed length', 'code' => 422], 'metadata' => []]);
        exit;
    }
    // Jika oldCode dikirim, validasi nilainya; jika tidak, nilai lama akan dipertahankan.
    $hasOldCode = array_key_exists('oldCode', $requestBody);
    $oldCode = null;
    if ($hasOldCode && $requestBody['oldCode'] !== null && $requestBody['oldCode'] !== '') {
        if (!is_string($requestBody['oldCode']) && !is_numeric($requestBody['oldCode'])) {
            http_response_code(422);
            echo json_encode(['response' => ['message' => 'oldCode must be a string or null', 'code' => 422], 'metadata' => []]);
            exit;
        }
        $oldCode = trim((string) $requestBody['oldCode']);
        if (mb_strlen($oldCode) > 20) {
            http_response_code(422);
            echo json_encode(['response' => ['message' => 'The oldCode field must not exceed 20 characters', 'code' => 422], 'metadata' => []]);
            exit;
        }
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

        // Memastikan village ada dan mengambil district untuk cakupan pemeriksaan duplikasi.
        $stmt = $Conn->prepare('SELECT name, oldCode, bps, districtId FROM region_village WHERE villageId = :villageId LIMIT 1');
        $stmt->execute([':villageId' => $villageId]);
        $village = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$village) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'Village was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }
        if (!$hasOldCode) {
            $oldCode = $village['oldCode'];
        }

        // Menolak nama village atau kode BPS yang sudah dipakai record lain.
        $stmt = $Conn->prepare('SELECT villageId FROM region_village WHERE name = :name AND districtId = :districtId AND villageId <> :villageId LIMIT 1');
        $stmt->execute([':name' => $name, ':districtId' => $village['districtId'], ':villageId' => $villageId]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'A village with this name already exists in the district', 'code' => 409], 'metadata' => []]);
            exit;
        }
        $stmt = $Conn->prepare('SELECT villageId FROM region_village WHERE bps = :bps AND villageId <> :villageId LIMIT 1');
        $stmt->execute([':bps' => $bps, ':villageId' => $villageId]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'A village with this bps code already exists', 'code' => 409], 'metadata' => []]);
            exit;
        }

        // Memperbarui nama, kode lama, dan kode BPS tanpa mengubah district induk.
        $stmt = $Conn->prepare('UPDATE region_village SET name = :name, oldCode = :oldCode, bps = :bps WHERE villageId = :villageId');
        $stmt->execute([':name' => $name, ':oldCode' => $oldCode, ':bps' => $bps, ':villageId' => $villageId]);
        // Mengembalikan data village setelah perubahan berhasil disimpan.
        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Village updated successfully', 'code' => 200],
            'metadata' => ['villageId' => $villageId, 'name' => $name, 'oldCode' => $oldCode, 'bps' => $bps, 'districtId' => $village['districtId'] !== null ? (int) $village['districtId'] : null, 'updated_at' => gmdate('Y-m-d H:i:s')]
        ]);
    } catch (Throwable $e) {
        // Mencatat error untuk pemeliharaan dan menyembunyikan detail internal dari client.
        error_log('[UpdateVillage] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
