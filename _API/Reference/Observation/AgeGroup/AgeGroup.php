<?php
    // Menetapkan header response API dan zona waktu database.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    // Memuat koneksi, helper terpusat termasuk CORS, dan pembatas request.
    include '../../../../_Config/Connection.php';
    include '../../../../_Config/Helper.php';
    require '../../../../_Config/RateLimiter.php';

    // Membatasi jumlah request daftar age group.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check('list_age_group_reference');

    // Endpoint ini hanya menerima metode GET.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }

    // Memvalidasi parameter observationReferenceId.
    $observationReferenceId = filter_input(INPUT_GET, 'observationReferenceId', FILTER_VALIDATE_INT);
    if ($observationReferenceId === false || $observationReferenceId === null || $observationReferenceId <= 0) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'A valid observationReferenceId parameter is required', 'code' => 422], 'metadata' => []]);
        exit;
    }

    // Membaca token aplikasi dan sesi akun dari header.
    $apiToken = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');
    if ($apiToken === '' || $accountToken === '') {
        http_response_code(401);
        echo json_encode([
            'response' => [
                'message' => $apiToken === '' ? 'Application token is required' : 'Account session token is required',
                'code' => 401
            ],
            'metadata' => []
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
        $nowUtc = gmdate('Y-m-d H:i:s');
        if (!$tokenData || $tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Application token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }

        // Memastikan account_token merupakan sesi akun yang masih berlaku.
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

        // Mengambil data age group sesuai observationReferenceId.
        $stmt = $Conn->prepare("SELECT observationReferenceAgeId,
                                       observationReferenceId,
                                       ageCategory,
                                       ageMin,
                                       ageMax,
                                       ageUnit
                                FROM observation_reference_age
                                WHERE observationReferenceId = :observationReferenceId
                                ORDER BY observationReferenceAgeId ASC");
        $stmt->execute([':observationReferenceId' => $observationReferenceId]);
        $ageGroups = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Mengembalikan kolom numerik sebagai integer.
        foreach ($ageGroups as &$ageGroup) {
            $ageGroup['observationReferenceAgeId'] = (int) $ageGroup['observationReferenceAgeId'];
            $ageGroup['observationReferenceId'] = (int) $ageGroup['observationReferenceId'];
            $ageGroup['ageMin'] = $ageGroup['ageMin'] !== null ? (int) $ageGroup['ageMin'] : null;
            $ageGroup['ageMax'] = $ageGroup['ageMax'] !== null ? (int) $ageGroup['ageMax'] : null;
        }
        unset($ageGroup);

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Age group references retrieved successfully', 'code' => 200],
            'metadata' => [
                'observationReferenceId' => (int) $observationReferenceId,
                'total' => count($ageGroups),
                'retrieved_at' => $nowUtc
            ],
            'data' => $ageGroups
        ]);
    } catch (Throwable $e) {
        error_log('[AgeGroup] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
